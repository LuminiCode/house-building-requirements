<?php
/* Remembers the selected editor for one year (for the change history) */
require __DIR__ . '/../src/bootstrap.php';
csrf_pruefen();
$name = (string)($_POST['bearbeiter'] ?? '');
if (in_array($name, cfg('bearbeiter_auswahl', []), true) || $name === '') {
    setcookie('bearbeiter', $name, ['expires' => time() + 365 * 86400, 'path' => '/', 'samesite' => 'Lax']);
}
weiterleiten($_SERVER['HTTP_REFERER'] ?? 'index.php');
