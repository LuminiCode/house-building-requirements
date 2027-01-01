<?php
/* Log out */
define('OHNE_LOGIN', true);
require __DIR__ . '/../src/bootstrap.php';
$_SESSION = [];
session_destroy();
weiterleiten(login_aktiv() ? 'login.php' : 'index.php');
