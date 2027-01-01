<?php
/* Edit the drop-down lists: sections, priorities, status, recipients. HTML: src/templates/master_data.php */
require __DIR__ . '/../src/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_pruefen();
    $tabelle = (string)($_POST['tabelle'] ?? '');
    try {
        tagessicherung_wenn_noetig();
        stammdaten_aktion($tabelle, (string)($_POST['aktion'] ?? ''), $_POST);
        meldung('Gespeichert.');
    } catch (PDOException $e) {
        if (db()->inTransaction()) db()->rollBack();
        $doppelt = str_contains($e->getMessage(), 'UNIQUE');
        meldung($doppelt ? 'Name oder Kürzel ist bereits vergeben.' : 'Datenbankfehler: ' . $e->getMessage(), 'fehler');
    } catch (Throwable $e) {
        meldung($e->getMessage(), 'fehler');
    }
    weiterleiten('master_data.php#' . $tabelle);
}

$adressaten = adressaten();
kopf('Stammdaten', 'stammdaten');
require __DIR__ . '/../src/templates/master_data.php';
fuss();
