<?php
/* Creates a password hash for config.php:  php scripts/password.php "MyPassword" */
if (PHP_SAPI !== 'cli' || empty($argv[1])) exit("Aufruf: php scripts/password.php \"Passwort\"\n");
echo password_hash($argv[1], PASSWORD_DEFAULT), "\n";
