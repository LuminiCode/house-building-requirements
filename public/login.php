<?php
/* Login (only active if config.php contains users). HTML: src/templates/login.php */
define('OHNE_LOGIN', true);
require __DIR__ . '/../src/bootstrap.php';
if (!login_aktiv()) weiterleiten('index.php');

$fehler = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_pruefen();
    $name = (string)($_POST['name'] ?? '');
    $hash = cfg('benutzer', [])[$name] ?? null;
    if ($hash && password_verify((string)($_POST['passwort'] ?? ''), $hash)) {
        session_regenerate_id(true);
        $_SESSION['benutzer'] = $name;
        weiterleiten('index.php');
    }
    $fehler = 'Name oder Passwort falsch.';
    sleep(1); // slows down guessing
}

require __DIR__ . '/../src/templates/login.php';
