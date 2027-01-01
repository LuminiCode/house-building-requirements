<?php
/* Overview: search, filter, list of all requirements. HTML: src/templates/index.php */
require __DIR__ . '/../src/bootstrap.php';

// The filter is remembered: "Zurücksetzen" clears it, opening the page without parameters restores it
if (isset($_GET['reset'])) {
    unset($_SESSION['liste_filter'], $_SESSION['liste_ids']);
    weiterleiten('index.php?alle=1');
}
if (!$_GET && !empty($_SESSION['liste_filter'])) {
    weiterleiten('index.php?' . $_SESSION['liste_filter']);
}

$f = [
    'q'          => trim($_GET['q'] ?? ''),
    'abschnitt'  => $_GET['abschnitt'] ?? '',
    'prioritaet' => $_GET['prioritaet'] ?? '',
    'status'     => $_GET['status'] ?? '',
    'adressat'   => $_GET['adressat'] ?? '',
    'keller'     => !empty($_GET['keller']),
    'besprechen' => !empty($_GET['besprechen']),
    'geloescht'  => $_GET['geloescht'] ?? '',
    'pruefung'   => $_GET['pruefung'] ?? '',
    'sort'       => $_GET['sort'] ?? 'abschnitt',
];
$zeilen = anforderungen_suchen($f);

// Remember filter and result for the edit page (back, previous/next)
$_SESSION['liste_filter'] = http_build_query(array_filter($_GET, fn($v, $k) => $v !== '' && $k !== 'alle', ARRAY_FILTER_USE_BOTH));
$_SESSION['liste_ids'] = array_map('intval', array_column($zeilen, 'id'));

$stat = statistik();
$abschnitte = array_column(abschnitte(), 'name', 'id');
$prios = array_column(prioritaeten(), 'name', 'name');
$stati = array_column(status_liste(), 'name', 'name');
$adressaten = array_column(adressaten(), 'name', 'id');
$filterAktiv = (bool)array_filter(array_diff_key($f, ['sort' => 1]));
$intervall = pruef_intervall();

/* Link to the list with the current filter and some changed values */
function link_mit(array $aenderung): string
{
    return 'index.php?' . http_build_query(array_filter(array_merge($_GET, $aenderung), fn($v) => $v !== '' && $v !== null));
}

kopf('Liste', 'liste');
require __DIR__ . '/../src/templates/index.php';
fuss();
