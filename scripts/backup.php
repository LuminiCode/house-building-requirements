<?php
/*
 * Backup on the command line (e.g. as a cron job)
 *   php scripts/backup.php            -> database backup
 *   php scripts/backup.php komplett   -> program + database as ZIP
 *   php scripts/backup.php db /mnt/nas/sicherung   -> also copy it there
 */
if (PHP_SAPI !== 'cli') exit("Nur über die Kommandozeile.\n");
require __DIR__ . '/../src/bootstrap.php';

$art = $argv[1] ?? 'db';
$ziel = $argv[2] ?? null;
try {
    $datei = $art === 'komplett' ? backup_komplett() : backup_db('auto');
    echo "Sicherung erstellt: $datei\n";
    if ($ziel) {
        if (!is_dir($ziel)) throw new RuntimeException("Zielordner $ziel existiert nicht.");
        copy($datei, rtrim($ziel, '/') . '/' . basename($datei));
        echo "Kopiert nach: $ziel\n";
    }
} catch (Throwable $e) {
    fwrite(STDERR, 'Fehler: ' . $e->getMessage() . "\n");
    exit(1);
}
