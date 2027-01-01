<?php
/*
 * Save and delete requirements. Every change is written to the history.
 *
 * New field? Add the column in db.php, then extend werte_aufbereiten(),
 * the INSERT, the UPDATE, VERGLEICHSFELDER and FELD_NAMEN (history.php).
 */
declare(strict_types=1);

/* Fields that are compared to find out what was changed */
const VERGLEICHSFELDER = [
    'text', 'prioritaet', 'status', 'keller', 'besprechen', 'geloescht',
    'anmerkung_bauherr', 'anmerkung_architekt',
];

/*
 * Save a requirement: without $id a new one is created. Returns its id.
 *
 * $daten: abschnitt_id, text, prioritaet, status, keller, besprechen, geloescht,
 *         adressaten (list of names), anmerkung_bauherr, anmerkung_architekt,
 *         kennung_neu (assign a new ID after changing the section),
 *         geprueft (also mark as reviewed)
 */
function anforderung_speichern(array $daten, ?int $id = null): int
{
    $pdo = db();
    $benutzer = aktueller_benutzer() ?: null;
    tagessicherung_wenn_noetig();

    // All or nothing: if one step fails, none of the changes is kept
    $pdo->beginTransaction();
    try {
        $alt = $id ? anforderung_holen($id) : null;
        $werte = werte_aufbereiten($daten);

        if ($alt) {
            anforderung_aendern($id, $alt, $werte, !empty($daten['kennung_neu']), $benutzer);
        } else {
            $id = anforderung_anlegen($werte, $benutzer);
        }
        adressaten_setzen($id, $daten['adressaten'] ?? [], $alt, $benutzer);

        // Set the review timestamp after the changes, so it is the latest one
        if (!empty($daten['geprueft'])) {
            anforderung_pruefen($id);
        }
        $pdo->commit();
        return $id;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

/* ---------- Steps of anforderung_speichern() ---------- */

/* Convert form values into database values */
function werte_aufbereiten(array $daten): array
{
    // Browsers send line breaks as \r\n. Always store \n, otherwise every
    // multi-line text would count as changed.
    $text = fn(string $feld) => str_replace(["\r\n", "\r"], "\n", trim((string)($daten[$feld] ?? '')));
    $haken = fn(string $feld) => empty($daten[$feld]) ? 0 : 1;

    return [
        'abschnitt_id'        => (int)$daten['abschnitt_id'],
        'text'                => $text('text'),
        'prioritaet'          => $daten['prioritaet'],
        'status'              => $daten['status'] ?: 'neu',
        'keller'              => $haken('keller'),
        'besprechen'          => $haken('besprechen'),
        'geloescht'           => $haken('geloescht'),
        'anmerkung_bauherr'   => $text('anmerkung_bauherr') ?: null,
        'anmerkung_architekt' => $text('anmerkung_architekt') ?: null,
    ];
}

/* Create a new requirement with the next free ID of its section */
function anforderung_anlegen(array $werte, ?string $benutzer): int
{
    $werte['kennung'] = neue_kennung($werte['abschnitt_id']);
    db()->prepare('INSERT INTO anforderung (kennung, abschnitt_id, text, prioritaet, status, keller, besprechen,
                     geloescht, anmerkung_bauherr, anmerkung_architekt, erstellt_von, geaendert_von)
                   VALUES (:kennung, :abschnitt_id, :text, :prioritaet, :status, :keller, :besprechen,
                     :geloescht, :anmerkung_bauherr, :anmerkung_architekt, :erstellt_von, :geaendert_von)')
        ->execute($werte + ['erstellt_von' => $benutzer, 'geaendert_von' => $benutzer]);
    $id = (int)db()->lastInsertId();
    verlauf_schreiben($id, 'angelegt', null, $werte['kennung'], $benutzer);
    return $id;
}

/* Saves only if something really changed, so "changed on" stays meaningful */
function anforderung_aendern(int $id, array $alt, array $werte, bool $kennungNeu, ?string $benutzer): void
{
    // New ID only on request and only if the prefix does not match the section
    $werte['kennung'] = $alt['kennung'];
    if ($kennungNeu && !kennung_passt($alt['kennung'], $werte['abschnitt_id'])) {
        $werte['kennung'] = neue_kennung($werte['abschnitt_id']);
    }

    // Collect the changes: field => [old, new]
    $abschnitt = db()->prepare('SELECT name FROM abschnitt WHERE id = ?');
    $abschnitt->execute([$werte['abschnitt_id']]);
    $vergleich = [
        'kennung'   => [$alt['kennung'], $werte['kennung']],
        'abschnitt' => [$alt['abschnitt'], (string)$abschnitt->fetchColumn()],
    ];
    foreach (VERGLEICHSFELDER as $feld) {
        $vergleich[$feld] = [$alt[$feld], $werte[$feld]];
    }
    $aenderungen = array_filter($vergleich, fn($paar) => (string)$paar[0] !== (string)$paar[1]);
    if (!$aenderungen) {
        return;
    }

    db()->prepare("UPDATE anforderung SET kennung = :kennung, abschnitt_id = :abschnitt_id, text = :text,
                     prioritaet = :prioritaet, status = :status, keller = :keller, besprechen = :besprechen,
                     geloescht = :geloescht, anmerkung_bauherr = :anmerkung_bauherr,
                     anmerkung_architekt = :anmerkung_architekt,
                     geaendert_am = datetime('now','localtime'), geaendert_von = :benutzer
                   WHERE id = :id")
        ->execute($werte + ['benutzer' => $benutzer, 'id' => $id]);
    foreach ($aenderungen as $feld => [$vorher, $nachher]) {
        verlauf_schreiben($id, $feld, $vorher === null ? null : (string)$vorher,
            $nachher === null ? null : (string)$nachher, $benutzer);
    }
}

/* Replace the recipients. Unknown names are added to the recipient list. */
function adressaten_setzen(int $id, array $namen, ?array $alt, ?string $benutzer): void
{
    $namen = array_values(array_unique(array_filter(array_map('trim', $namen))));

    db()->prepare('DELETE FROM anforderung_adressat WHERE anforderung_id = ?')->execute([$id]);
    foreach ($namen as $name) {
        db()->prepare('INSERT OR IGNORE INTO adressat (name) VALUES (?)')->execute([$name]);
        db()->prepare('INSERT OR IGNORE INTO anforderung_adressat (anforderung_id, adressat_id)
                       SELECT ?, id FROM adressat WHERE name = ?')->execute([$id, $name]);
    }

    $vorher = $alt['adressat_liste'] ?? [];
    sort($vorher);
    sort($namen);
    if ($alt && $vorher !== $namen) {
        verlauf_schreiben($id, 'adressaten', implode(', ', $vorher), implode(', ', $namen), $benutzer);
        db()->prepare("UPDATE anforderung SET geaendert_am = datetime('now','localtime'), geaendert_von = ? WHERE id = ?")
            ->execute([$benutzer, $id]);
    }
}

/* ---------- Visible ID (kennung), e.g. EL-10 ---------- */

/*
 * Next free ID of a section: prefix from table "abschnitt" + highest number
 * used so far + 1. This never produces an ID twice.
 */
function neue_kennung(int $abschnitt_id): string
{
    $st = db()->prepare('SELECT kuerzel FROM abschnitt WHERE id = ?');
    $st->execute([$abschnitt_id]);
    $kz = (string)$st->fetchColumn();
    $st = db()->prepare("SELECT MAX(CAST(substr(kennung, length(:kz) + 2) AS INTEGER))
                         FROM anforderung WHERE kennung LIKE :muster");
    $st->execute(['kz' => $kz, 'muster' => $kz . '-%']);
    $nr = (int)$st->fetchColumn() + 1;
    return sprintf('%s-%02d', $kz, $nr);
}

/* Does the prefix of the ID belong to this section? */
function kennung_passt(string $kennung, int $abschnitt_id): bool
{
    $st = db()->prepare('SELECT kuerzel FROM abschnitt WHERE id = ?');
    $st->execute([$abschnitt_id]);
    return str_starts_with($kennung, $st->fetchColumn() . '-');
}

/* ---------- Delete ---------- */

/* Delete for good. Only possible for entries marked for deletion ("Zum Löschen"). */
function anforderung_endgueltig_loeschen(int $id): bool
{
    tagessicherung_wenn_noetig();
    $st = db()->prepare('DELETE FROM anforderung WHERE id = ? AND geloescht = 1');
    $st->execute([$id]);
    return $st->rowCount() > 0;
}
