<?php
/* Create, download and restore backups. HTML: src/templates/backup.php */
require __DIR__ . '/../src/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_pruefen();
    try {
        $aktion = $_POST['aktion'] ?? '';
        if ($aktion === 'db') {
            $f = backup_db('db');
            meldung('Datenbank gesichert: ' . basename($f));
            if (!empty($_POST['herunterladen'])) weiterleiten('download.php?datei=' . urlencode(basename($f)));
        } elseif ($aktion === 'komplett') {
            $f = backup_komplett();
            meldung('Komplettsicherung erstellt: ' . basename($f));
            if (!empty($_POST['herunterladen'])) weiterleiten('download.php?datei=' . urlencode(basename($f)));
        } elseif ($aktion === 'loeschen') {
            $p = backup_pfad((string)$_POST['datei']);
            if ($p && unlink($p)) meldung('Sicherung gelöscht: ' . basename($p));
        } elseif ($aktion === 'wiederherstellen') {
            $p = backup_pfad((string)$_POST['datei']);
            if (!$p) throw new RuntimeException('Sicherung nicht gefunden.');
            $vorher = backup_wiederherstellen($p);
            meldung('Datenbank aus ' . basename($p) . ' wiederhergestellt. Der vorherige Stand liegt in ' . basename($vorher) . '.');
        } elseif ($aktion === 'hochladen') {
            $u = $_FILES['datei'] ?? null;
            if (!$u || $u['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('Bitte eine Datei auswählen.');
            $vorher = backup_wiederherstellen($u['tmp_name']);
            meldung('Datenbank aus „' . $u['name'] . '“ wiederhergestellt. Der vorherige Stand liegt in ' . basename($vorher) . '.');
        }
    } catch (Throwable $e) {
        meldung('Fehler: ' . $e->getMessage(), 'fehler');
    }
    weiterleiten('backup.php');
}

$liste = backups_liste();
$arten = ['db' => 'Datenbank (manuell)', 'auto' => 'Datenbank (automatisch)', 'komplett' => 'Komplett (Programm + Daten)',
          'vor-wiederherstellung' => 'Stand vor Wiederherstellung'];
kopf('Sicherung', 'sicherung');
require __DIR__ . '/../src/templates/backup.php';
fuss();
