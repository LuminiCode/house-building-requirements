<?php
/* Latest changes of all requirements. HTML: src/templates/history.php */
require __DIR__ . '/../src/bootstrap.php';

$liste = letzte_aenderungen(200);
kopf('Verlauf', 'verlauf');
require __DIR__ . '/../src/templates/history.php';
fuss();
