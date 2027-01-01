<?php
/* CSV export of the filtered list (opens directly in Excel) */
require __DIR__ . '/../src/bootstrap.php';

/* Columns: heading => value of a requirement. Add new columns here. */
$spalten = [
    'ID'                     => fn($z) => $z['kennung'],
    'Abschnitt'              => fn($z) => $z['abschnitt'],
    'Anforderung'            => fn($z) => $z['text'],
    'Priorität'              => fn($z) => $z['prioritaet'],
    'Erfüllt'                => fn($z) => $z['status'],
    'Anforderung für Keller' => fn($z) => $z['keller'] ? 'x' : '',
    'Zum Löschen'            => fn($z) => $z['geloescht'] ? 'x' : '',
    'Adressat'               => fn($z) => $z['adressaten'],
    'Anmerkung Bauherren'    => fn($z) => $z['anmerkung_bauherr'],
    'Anmerkungen Architekt'  => fn($z) => $z['anmerkung_architekt'],
    'Zu besprechen'          => fn($z) => $z['besprechen'] ? 'X' : '',
    'Angelegt am'            => fn($z) => $z['erstellt_am'],
    'Geändert am'            => fn($z) => $z['geaendert_am'],
    'Geändert von'           => fn($z) => $z['geaendert_von'],
    'Geprüft am'             => fn($z) => $z['geprueft_am'],
    'Geprüft von'            => fn($z) => $z['geprueft_von'],
    'Prüfung fällig'         => fn($z) => $z['faellig'] ? 'X' : '',
];

// Excel would run text starting with = + - @ as a formula. A leading ' prevents that.
$sicher = fn($v) => preg_match('/^[=+\-@\t\r]/', (string)$v) ? "'" . $v : $v;

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="Anforderungsliste_' . date('Y-m-d') . '.csv"');
$ausgabe = fopen('php://output', 'w');
fwrite($ausgabe, "\xEF\xBB\xBF"); // BOM, so Excel shows umlauts correctly
fputcsv($ausgabe, array_keys($spalten), ';', '"', '');
foreach (anforderungen_suchen($_GET) as $z) {
    $werte = array_map(fn($spalte) => $sicher($spalte($z)), array_values($spalten));
    fputcsv($ausgabe, $werte, ';', '"', '');
}
