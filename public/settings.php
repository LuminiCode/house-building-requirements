<?php
/* Settings: review interval, set all to due, delete examples. HTML: src/templates/settings.php */
require __DIR__ . '/../src/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_pruefen();
    if (isset($_POST['beispiele_loeschen'])) {
        meldung(beispiele_loeschen() . ' Beispiel-Anforderungen gelöscht. Vorher wurde eine Sicherung angelegt.');
    } elseif (isset($_POST['alle_faellig'])) {
        alle_faellig_setzen();
        meldung('Alle Anforderungen sind jetzt „Prüfung fällig“. Datum und Bearbeiter der letzten Prüfung bleiben erhalten.');
    } elseif (isset(PRUEF_INTERVALLE[$_POST['intervall'] ?? ''])) {
        einstellung_setzen('pruef_intervall', $_POST['intervall']);
        meldung('Prüfintervall gespeichert: Eine Prüfung ist nach ' . PRUEF_INTERVALLE[$_POST['intervall']][0] . ' wieder fällig.');
    }
    weiterleiten('settings.php');
}

$intervall = pruef_intervall();
$stichtag = einstellung('pruef_stichtag');
$stat = statistik();
$anzahlBeispiele = beispiele_anzahl();
kopf('Einstellungen', 'einstellungen');
require __DIR__ . '/../src/templates/settings.php';
fuss();
