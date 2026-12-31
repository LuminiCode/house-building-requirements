<?php
/* Merkt sich den gewählten Bearbeiter (für den Änderungsverlauf) */
require __DIR__ . '/../src/bootstrap.php';
csrf_pruefen();
$name = (string)($_POST['bearbeiter'] ?? '');
if (in_array($name, cfg('bearbeiter_auswahl', []), true) || $name === '') {
    setcookie('bearbeiter', $name, ['expires' => time() + 365 * 86400, 'path' => '/', 'samesite' => 'Lax']);
}
weiterleiten($_SERVER['HTTP_REFERER'] ?? 'index.php');
