<?php
/* Create or edit a requirement. HTML: src/templates/edit.php */
require __DIR__ . '/../src/bootstrap.php';

/* ---------- Load ---------- */
$id = isset($_GET['id']) ? (int)$_GET['id'] : null;
$alt = $id ? anforderung_holen($id) : null;   // saved state, null for a new requirement
if ($id && !$alt) {
    http_response_code(404);
    kopf('Nicht gefunden');
    echo '<p>Diese Anforderung existiert nicht.</p>';
    fuss();
    exit;
}

$fehler = [];      // messages shown above the form
$dubletten = [];   // similar requirements, must be confirmed before saving

// $d = values shown in the form: saved state or defaults for a new requirement
$d = $alt ?: [
    'abschnitt_id' => $_GET['abschnitt'] ?? '', 'text' => '', 'prioritaet' => '', 'status' => 'neu',
    'keller' => 0, 'besprechen' => 1, 'geloescht' => 0, 'adressat_liste' => [],
    'anmerkung_bauherr' => '', 'anmerkung_architekt' => '',
];

/* ---------- Save ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_pruefen();

    if (isset($_POST['endgueltig_loeschen']) && $alt) {
        if (anforderung_endgueltig_loeschen($id)) {
            meldung("Anforderung {$alt['kennung']} wurde endgültig gelöscht.");
            weiterleiten('index.php');
        }
        $fehler[] = 'Endgültig löschen ist nur möglich, wenn „Zum Löschen“ gespeichert ist.';
    }

    $d = formular_lesen();
    if (!$fehler) {
        $fehler = eingaben_pruefen($d);
    }
    if (!$fehler && empty($_POST['dublette_ok'])) {
        $dubletten = finde_aehnliche($d['text'], $id, (float)cfg('dubletten_schwelle', 0.5), 3);
    }

    if (!$fehler && !$dubletten) {
        $neueId = anforderung_speichern($d, $id);
        $kennung = anforderung_holen($neueId)['kennung'];
        $was = $d['geprueft'] ? 'gespeichert und als geprüft markiert' : ($id ? 'aktualisiert' : 'gespeichert');
        meldung(($id ? 'Anforderung ' : 'Neue Anforderung ') . "$kennung wurde $was.");
        weiterleiten(ziel_nach_speichern($neueId, $d['abschnitt_id']));
    }
}

/* ---------- Show ---------- */
$abschnitte = abschnitte();
$prios = prioritaeten();
$stati = array_column(status_liste(), 'name', 'name');
$alleAdressaten = array_column(adressaten(), 'name');
$vorschlaege = haeufigste_adressaten();
$nb = $alt ? liste_nachbarn($id) : null;
$verlauf = $alt ? verlauf_holen($id) : [];
$kennungPasst = $alt && kennung_passt($alt['kennung'], (int)$alt['abschnitt_id']);

$titel = $alt ? 'Bearbeiten: ' . $alt['kennung'] : 'Neue Anforderung';
kopf($titel, $alt ? '' : 'neu');
require __DIR__ . '/../src/templates/edit.php';
fuss();


/* ---------- Functions of this page ---------- */

/* Read the submitted form */
function formular_lesen(): array
{
    $weitere = array_map('trim', explode(',', (string)($_POST['adressat_weitere'] ?? '')));
    $adressaten = array_merge((array)($_POST['adressaten'] ?? []), $weitere);
    return [
        'abschnitt_id'        => (int)($_POST['abschnitt_id'] ?? 0),
        'text'                => trim((string)($_POST['text'] ?? '')),
        'prioritaet'          => (string)($_POST['prioritaet'] ?? ''),
        'status'              => (string)($_POST['status'] ?? 'neu'),
        'keller'              => !empty($_POST['keller']),
        'besprechen'          => !empty($_POST['besprechen']),
        'geloescht'           => !empty($_POST['geloescht']),
        'adressaten'          => $adressaten,
        'adressat_liste'      => array_values(array_filter($adressaten)),
        'anmerkung_bauherr'   => (string)($_POST['anmerkung_bauherr'] ?? ''),
        'anmerkung_architekt' => (string)($_POST['anmerkung_architekt'] ?? ''),
        'kennung_neu'         => !empty($_POST['kennung_neu']),
        'geprueft'            => isset($_POST['geprueft']) || isset($_POST['geprueft_weiter']),
    ];
}

/* Check the required fields. Returns the error messages. */
function eingaben_pruefen(array $d): array
{
    $fehler = [];
    if (!$d['abschnitt_id'])      $fehler[] = 'Bitte einen Abschnitt auswählen.';
    if ($d['prioritaet'] === '')  $fehler[] = 'Bitte eine Priorität auswählen.';
    if ($d['text'] === '')        $fehler[] = 'Die Anforderung darf nicht leer sein.';
    return $fehler;
}

/* Where to go after saving depends on the button that was pressed */
function ziel_nach_speichern(int $id, int $abschnittId): string
{
    if (isset($_POST['und_neu'])) {
        return 'edit.php?abschnitt=' . $abschnittId;
    }
    if (isset($_POST['weiter']) || isset($_POST['geprueft_weiter'])) {
        $naechste = liste_nachbarn($id)['nach'];
        if ($naechste) {
            return 'edit.php?id=' . $naechste;
        }
        meldung('Ende der gefilterten Liste erreicht.');
        return liste_url($id);
    }
    if (isset($_POST['zurueck_liste'])) {
        return liste_url($id);
    }
    return 'edit.php?id=' . $id;
}
