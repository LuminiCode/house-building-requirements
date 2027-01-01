<?php
/* Download a backup file */
require __DIR__ . '/../src/bootstrap.php';
$pfad = backup_pfad((string)($_GET['datei'] ?? ''));
if (!$pfad) {
    http_response_code(404);
    exit('Datei nicht gefunden.');
}

header('Content-Type: ' . (str_ends_with($pfad, '.zip') ? 'application/zip' : 'application/vnd.sqlite3'));
header('Content-Disposition: attachment; filename="' . basename($pfad) . '"');
header('Content-Length: ' . filesize($pfad));
readfile($pfad);
