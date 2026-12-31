<?php
/* CSV-Export der aktuell gefilterten Liste (öffnet sich direkt in Excel) */
require __DIR__ . '/../src/bootstrap.php';
$f = $_GET;
$f['keller'] = !empty($_GET['keller']);
$f['besprechen'] = !empty($_GET['besprechen']);
$zeilen = anforderungen_suchen($f);

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="Anforderungsliste_' . date('Y-m-d') . '.csv"');
$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF"); // BOM, damit Excel die Umlaute richtig erkennt
fputcsv($out, ['ID', 'Abschnitt', 'Anforderung', 'Priorität', 'Erfüllt', 'Anforderung für Keller', 'Zum Löschen',
    'Adressat', 'Anmerkung Bauherren', 'Anmerkungen Architekt', 'Zu besprechen',
    'Angelegt am', 'Geändert am', 'Geändert von', 'Geprüft am', 'Geprüft von', 'Prüfung fällig'], ';', '"', '');
// Texte, die mit = + - @ beginnen, würde Excel als Formel ausführen - ein ' davor verhindert das
$sicher = fn($v) => preg_match('/^[=+\-@\t\r]/', (string)$v) ? "'" . $v : $v;
foreach ($zeilen as $z) {
    fputcsv($out, array_map($sicher, [$z['kennung'], $z['abschnitt'], $z['text'], $z['prioritaet'], $z['status'],
        $z['keller'] ? 'x' : '', $z['geloescht'] ? 'x' : '', $z['adressaten'], $z['anmerkung_bauherr'],
        $z['anmerkung_architekt'], $z['besprechen'] ? 'X' : '', $z['erstellt_am'], $z['geaendert_am'], $z['geaendert_von'], $z['geprueft_am'], $z['geprueft_von'], $z['faellig'] ? 'X' : '']), ';', '"', '');
}
