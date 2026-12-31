<?php
/*
 * Sicherung über die Kommandozeile (z. B. per Cronjob)
 *   php scripts/backup.php            -> Datenbank-Sicherung
 *   php scripts/backup.php komplett   -> Programm + Datenbank als ZIP
 *   php scripts/backup.php db /mnt/nas/sicherung   -> zusätzlich dorthin kopieren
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
