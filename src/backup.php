<?php
/*
 * Backup and restore
 * ------------------
 *  - Database backup: a single .sqlite file (consistent copy via
 *    "VACUUM INTO", works while the application is in use).
 *  - Full backup: ZIP with program code and a copy of the database.
 *  - Restore the database from .sqlite or from a full ZIP. The current
 *    state is saved automatically first.
 *
 * File names start with the type of backup:
 *   db_ (manual), auto_ (daily), komplett_ (full), vor-wiederherstellung_ (before restore)
 */
declare(strict_types=1);

/* Backup folder, created if missing */
function backup_ordner(): string
{
    $o = cfg('backup_ordner');
    if (!is_dir($o)) mkdir($o, 0775, true);
    return $o;
}

/* Time stamp for backup file names */
function zeitstempel(): string
{
    return date('Y-m-d_His');
}

/* File name that does not exist yet (even with several backups per second) */
function eindeutiger_name(string $art, string $endung): string
{
    $basis = backup_ordner() . "/{$art}_" . zeitstempel();
    $datei = "$basis.$endung";
    for ($i = 2; file_exists($datei); $i++) {
        $datei = "{$basis}-{$i}.$endung";
    }
    return $datei;
}

/* Create a consistent copy of the database */
function db_kopie_erstellen(string $ziel): void
{
    if (file_exists($ziel)) unlink($ziel);
    $st = db()->prepare('VACUUM INTO ?');
    $st->execute([$ziel]);
}

/* Back up the database. $art: 'db', 'auto' or 'vor-wiederherstellung' */
function backup_db(string $art = 'db'): string
{
    $datei = eindeutiger_name($art, 'sqlite');
    db_kopie_erstellen($datei);
    alte_backups_aufraeumen();
    return $datei;
}

/* Back up program and database as ZIP */
function backup_komplett(): string
{
    if (!class_exists('ZipArchive')) {
        throw new RuntimeException('PHP-Erweiterung "zip" fehlt (sudo apt install php-zip).');
    }
    $ziel = eindeutiger_name('komplett', 'zip');
    $tmpDb = sys_get_temp_dir() . '/anf_' . bin2hex(random_bytes(4)) . '.sqlite';
    db_kopie_erstellen($tmpDb);

    $zip = new ZipArchive();
    if ($zip->open($ziel, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
        throw new RuntimeException('ZIP-Datei konnte nicht angelegt werden.');
    }
    $basis = 'anforderungen/';
    $root = realpath(APP_ROOT);
    $backupRoot = realpath(backup_ordner());
    $dbReal = realpath(cfg('db_datei'));
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) {
        $pfad = $f->getRealPath();
        if ($backupRoot && str_starts_with($pfad, $backupRoot . DIRECTORY_SEPARATOR)) continue;
        if ($dbReal && str_starts_with($pfad, $dbReal)) continue;          // live database incl. -wal/-shm
        $rel = substr($pfad, strlen($root) + 1);
        $zip->addFile($pfad, $basis . str_replace(DIRECTORY_SEPARATOR, '/', $rel));
    }
    $dbRel = substr((string)cfg('db_datei'), strlen($root) + 1);
    $zip->addFile($tmpDb, $basis . ($dbRel ?: 'data/anforderungen.sqlite'));
    $zip->setArchiveComment('Anforderungsliste ' . APP_VERSION . ' - Sicherung vom ' . date('d.m.Y H:i'));
    $zip->close();
    @unlink($tmpDb);
    return $ziel;
}

/* Automatic backup once a day before the first change */
function tagessicherung_wenn_noetig(): void
{
    $heute = date('Y-m-d');
    if (!glob(backup_ordner() . "/auto_{$heute}_*.sqlite")) {
        backup_db('auto');
    }
}

/* All backups, newest first */
function backups_liste(): array
{
    $liste = [];
    foreach (glob(backup_ordner() . '/*.{sqlite,zip}', GLOB_BRACE) as $f) {
        $liste[] = [
            'name'  => basename($f),
            'groesse' => filesize($f),
            'zeit'  => filemtime($f),
            'art'   => explode('_', basename($f))[0],
        ];
    }
    usort($liste, fn($a, $b) => $b['zeit'] <=> $a['zeit']);
    return $liste;
}

/* Path of a backup. Accepts only file names inside the backup folder (no ../ etc.) */
function backup_pfad(string $name): ?string
{
    if (!preg_match('/^[a-z\-]+_[0-9_\-]+\.(sqlite|zip)$/', $name)) return null;
    $p = backup_ordner() . '/' . $name;
    return is_file($p) ? $p : null;
}

/* Keep only the newest backups of each type (config.php: backups_behalten) */
function alte_backups_aufraeumen(): void
{
    $max = (int)cfg('backups_behalten', 30);
    if ($max <= 0) return;
    foreach (['auto', 'db', 'vor-wiederherstellung', 'komplett'] as $art) {
        $dateien = array_values(array_filter(backups_liste(), fn($b) => $b['art'] === $art));
        foreach (array_slice($dateien, $max) as $alt) {
            @unlink(backup_ordner() . '/' . $alt['name']);
        }
    }
}

/* Throws an error if the file is not a valid database of this application */
function db_datei_pruefen(string $datei): void
{
    $kopf = file_get_contents($datei, false, null, 0, 16);
    if ($kopf !== "SQLite format 3\0") {
        throw new RuntimeException('Die Datei ist keine SQLite-Datenbank.');
    }
    $t = new PDO('sqlite:' . $datei, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    if ($t->query('PRAGMA integrity_check')->fetchColumn() !== 'ok') {
        throw new RuntimeException('Die Datenbank ist beschädigt (integrity_check).');
    }
    $n = $t->query("SELECT COUNT(*) FROM sqlite_master WHERE type='table' AND name IN ('anforderung','abschnitt')")->fetchColumn();
    if ((int)$n !== 2) {
        throw new RuntimeException('Die Datenbank enthält keine Anforderungsliste.');
    }
    $t = null;
}

/* Restore from .sqlite or full .zip. Returns the backup of the previous state. */
function backup_wiederherstellen(string $quelle): string
{
    $tmp = sys_get_temp_dir() . '/anf_restore_' . bin2hex(random_bytes(4)) . '.sqlite';
    if (str_ends_with(strtolower($quelle), '.zip') || @file_get_contents($quelle, false, null, 0, 2) === 'PK') {
        $zip = new ZipArchive();
        if ($zip->open($quelle) !== true) throw new RuntimeException('ZIP-Datei kann nicht gelesen werden.');
        $inhalt = null;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $n = $zip->getNameIndex($i);
            if (preg_match('#(^|/)data/[^/]+\.sqlite$#', $n)) { $inhalt = $zip->getFromIndex($i); break; }
        }
        $zip->close();
        if ($inhalt === null) throw new RuntimeException('In der ZIP-Datei wurde keine Datenbank gefunden.');
        file_put_contents($tmp, $inhalt);
    } else {
        copy($quelle, $tmp);
    }

    try {
        db_datei_pruefen($tmp);
        $sicherung = backup_db('vor-wiederherstellung');
        $ziel = cfg('db_datei');
        db_schliessen();
        foreach (['-wal', '-shm'] as $s) @unlink($ziel . $s);
        if (!rename($tmp, $ziel)) {
            copy($tmp, $ziel);
        }
        db(); // open again, updates the table structure if needed
        return $sicherung;
    } finally {
        @unlink($tmp);
    }
}
