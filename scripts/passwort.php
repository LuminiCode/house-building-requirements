<?php
/* Erzeugt einen Passwort-Hash für config.php:  php scripts/passwort.php "MeinPasswort" */
if (PHP_SAPI !== 'cli' || empty($argv[1])) exit("Aufruf: php scripts/passwort.php \"Passwort\"\n");
echo password_hash($argv[1], PASSWORD_DEFAULT), "\n";
