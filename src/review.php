<?php
/*
 * Regular review of requirements: when is a review due again?
 */
declare(strict_types=1);

/* Choices for the interval: key => [label, SQLite time modifier] */
const PRUEF_INTERVALLE = [
    '1d' => ['1 Tag',     '-1 days'],
    '1w' => ['1 Woche',   '-7 days'],
    '2w' => ['2 Wochen',  '-14 days'],
    '1m' => ['1 Monat',   '-1 months'],
    '2m' => ['2 Monate',  '-2 months'],
    '3m' => ['3 Monate',  '-3 months'],
    '6m' => ['6 Monate',  '-6 months'],
];

/* Choices for the review filter in the list */
const PRUEF_FILTER = [
    'faellig' => 'Prüfung fällig',
    'nie'     => 'Nie geprüft',
    'aktuell' => 'Geprüft & aktuell',
    'heute'   => 'Heute geprüft',
];

/* Current interval: saved setting, else config.php, else one month */
function pruef_intervall(): string
{
    $w = einstellung('pruef_intervall', (string)cfg('pruef_intervall', '1m'));
    return isset(PRUEF_INTERVALLE[$w]) ? $w : '1m';
}

/*
 * SQL condition "review is due": never reviewed, interval expired, or reviewed
 * before "set all to due" was pressed. Editing the text does not matter.
 * $t is the table alias used in the query.
 */
function pruef_faellig_sql(string $t = 'a'): string
{
    $mod = PRUEF_INTERVALLE[pruef_intervall()][1];
    $sql = "$t.geprueft_am IS NULL OR $t.geprueft_am < datetime('now','localtime','$mod')";
    $stichtag = (string)einstellung('pruef_stichtag', '');
    if (preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $stichtag)) {
        $sql .= " OR $t.geprueft_am <= '$stichtag'";
    }
    return "($sql)";
}

/* Set all requirements to due. The dates of the last review are kept. */
function alle_faellig_setzen(): void
{
    $jetzt = (string)db()->query("SELECT datetime('now','localtime')")->fetchColumn();
    einstellung_setzen('pruef_stichtag', $jetzt);
    einstellung_setzen('pruef_stichtag_von', aktueller_benutzer() ?: null);
}

/* Mark as reviewed: timestamp, editor and history entry */
function anforderung_pruefen(int $id): void
{
    $benutzer = aktueller_benutzer() ?: null;
    $alt = db()->query('SELECT geprueft_am FROM anforderung WHERE id = ' . $id)->fetchColumn();
    db()->prepare("UPDATE anforderung SET geprueft_am = datetime('now','localtime'), geprueft_von = ? WHERE id = ?")
        ->execute([$benutzer, $id]);
    $neu = db()->query('SELECT geprueft_am FROM anforderung WHERE id = ' . $id)->fetchColumn();
    verlauf_schreiben($id, 'geprueft', $alt ?: null, $neu, $benutzer);
}
