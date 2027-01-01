<?php
/* Similar requirements as JSON (hint while typing, called by assets/app.js) */
require __DIR__ . '/../src/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
$text = (string)($_GET['text'] ?? '');
$id = isset($_GET['id']) ? (int)$_GET['id'] : null;
echo json_encode(mb_strlen($text) < 8 ? [] : finde_aehnliche($text, $id ?: null), JSON_UNESCAPED_UNICODE);
