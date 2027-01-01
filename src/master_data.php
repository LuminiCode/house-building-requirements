<?php
/*
 * Master data: the lists behind the drop-downs (sections, priorities, status
 * values, recipients) and the actions of the master data page.
 * "anzahl" is the number of requirements using an entry.
 */
declare(strict_types=1);

/* Sections (abschnitt) */
function abschnitte(): array
{
    return db()->query('SELECT a.*, (SELECT COUNT(*) FROM anforderung WHERE abschnitt_id = a.id) AS anzahl
                        FROM abschnitt a ORDER BY sortierung, name')->fetchAll();
}

/* Priorities (prioritaet) */
function prioritaeten(): array
{
    return db()->query('SELECT p.*, (SELECT COUNT(*) FROM anforderung WHERE prioritaet = p.name) AS anzahl
                        FROM prioritaet p ORDER BY sortierung, name')->fetchAll();
}

/* Status values (status) */
function status_liste(): array
{
    return db()->query('SELECT s.*, (SELECT COUNT(*) FROM anforderung WHERE status = s.name) AS anzahl
                        FROM status s ORDER BY sortierung, name')->fetchAll();
}

/* Recipients / trades (adressat) */
function adressaten(): array
{
    return db()->query('SELECT d.*, (SELECT COUNT(*) FROM anforderung_adressat WHERE adressat_id = d.id) AS anzahl
                        FROM adressat d ORDER BY name COLLATE NOCASE')->fetchAll();
}

/* Most frequent recipient per section, suggested for new requirements: abschnitt_id => name */
function haeufigste_adressaten(): array
{
    $vorschlaege = [];
    foreach (db()->query('SELECT a.abschnitt_id, d.name, COUNT(*) n FROM anforderung a
                          JOIN anforderung_adressat x ON x.anforderung_id = a.id
                          JOIN adressat d ON d.id = x.adressat_id
                          GROUP BY a.abschnitt_id, d.name ORDER BY n DESC') as $zeile) {
        $vorschlaege[$zeile['abschnitt_id']] ??= $zeile['name'];
    }
    return $vorschlaege;
}

/*
 * Run one action of the master data page.
 * $tabelle: abschnitt, prioritaet, status, adressat
 * $aktion:  neu, speichern, loeschen, zusammenfuehren
 * Entries still in use are never deleted (NOT EXISTS in the SQL).
 */
function stammdaten_aktion(string $tabelle, string $aktion, array $post): void
{
    $pdo = db();
    switch ("$tabelle/$aktion") {
        case 'abschnitt/neu':
            $kz = kuerzel_pruefen($post['kuerzel']);
            $pdo->prepare('INSERT INTO abschnitt (name, kuerzel, sortierung) VALUES (?, ?, ?)')
                ->execute([trim($post['name']), $kz, (int)$post['sortierung']]);
            break;
        case 'abschnitt/speichern':
            $kz = kuerzel_pruefen($post['kuerzel']);
            $pdo->prepare('UPDATE abschnitt SET name = ?, kuerzel = ?, sortierung = ? WHERE id = ?')
                ->execute([trim($post['name']), $kz, (int)$post['sortierung'], (int)$post['id']]);
            break;
        case 'abschnitt/loeschen':
            $pdo->prepare('DELETE FROM abschnitt WHERE id = ? AND NOT EXISTS (SELECT 1 FROM anforderung WHERE abschnitt_id = abschnitt.id)')
                ->execute([(int)$post['id']]);
            break;

        case 'prioritaet/neu':
            $pdo->prepare('INSERT INTO prioritaet (name, bedeutung, sortierung) VALUES (?, ?, ?)')
                ->execute([trim($post['name']), trim($post['bedeutung']), (int)$post['sortierung']]);
            break;
        case 'prioritaet/speichern':  // ON UPDATE CASCADE renames it in all requirements
            $pdo->prepare('UPDATE prioritaet SET name = ?, bedeutung = ?, sortierung = ? WHERE name = ?')
                ->execute([trim($post['name']), trim($post['bedeutung']), (int)$post['sortierung'], $post['alt']]);
            break;
        case 'prioritaet/loeschen':
            $pdo->prepare('DELETE FROM prioritaet WHERE name = ? AND NOT EXISTS (SELECT 1 FROM anforderung WHERE prioritaet = prioritaet.name)')
                ->execute([$post['alt']]);
            break;

        case 'status/neu':
            $pdo->prepare('INSERT INTO status (name, sortierung) VALUES (?, ?)')->execute([trim($post['name']), (int)$post['sortierung']]);
            break;
        case 'status/speichern':
            $pdo->prepare('UPDATE status SET name = ?, sortierung = ? WHERE name = ?')
                ->execute([trim($post['name']), (int)$post['sortierung'], $post['alt']]);
            break;
        case 'status/loeschen':
            $pdo->prepare('DELETE FROM status WHERE name = ? AND NOT EXISTS (SELECT 1 FROM anforderung WHERE status = status.name)')
                ->execute([$post['alt']]);
            break;

        case 'adressat/neu':
            $pdo->prepare('INSERT INTO adressat (name) VALUES (?)')->execute([trim($post['name'])]);
            break;
        case 'adressat/speichern':
            $pdo->prepare('UPDATE adressat SET name = ? WHERE id = ?')->execute([trim($post['name']), (int)$post['id']]);
            break;
        case 'adressat/zusammenfuehren':  // move everything from A to B, then delete A
            $von = (int)$post['id'];
            $nach = (int)$post['nach'];
            if ($von && $nach && $von !== $nach) {
                $pdo->beginTransaction();
                $pdo->prepare('INSERT OR IGNORE INTO anforderung_adressat (anforderung_id, adressat_id)
                               SELECT anforderung_id, ? FROM anforderung_adressat WHERE adressat_id = ?')->execute([$nach, $von]);
                $pdo->prepare('DELETE FROM adressat WHERE id = ?')->execute([$von]);
                $pdo->commit();
            }
            break;
        case 'adressat/loeschen':
            $pdo->prepare('DELETE FROM adressat WHERE id = ? AND NOT EXISTS (SELECT 1 FROM anforderung_adressat WHERE adressat_id = adressat.id)')
                ->execute([(int)$post['id']]);
            break;
        default:
            throw new RuntimeException('Unbekannte Aktion.');
    }
}

/* Check the ID prefix of a section, e.g. "GA" */
function kuerzel_pruefen(string $eingabe): string
{
    $kuerzel = strtoupper(trim($eingabe));
    if (!preg_match('/^[A-Z]{1,4}$/', $kuerzel)) {
        throw new RuntimeException('Kürzel: 1–4 Großbuchstaben, z. B. „GA“.');
    }
    return $kuerzel;
}

/* ---------- HTML parts of the master data page ---------- */

/* Hidden fields every form on this page needs */
function versteckt(string $tabelle, string $aktion, array $extra = []): string
{
    $html = csrf_feld() . '<input type="hidden" name="tabelle" value="' . $tabelle . '"><input type="hidden" name="aktion" value="' . $aktion . '">';
    foreach ($extra as $k => $v) $html .= '<input type="hidden" name="' . $k . '" value="' . h((string)$v) . '">';
    return $html;
}

/* Delete button, or a note if the entry is still in use */
function loesch_knopf(string $tabelle, string $feld, string $wert, int $anzahl): string
{
    if ($anzahl > 0) return '<span class="klein" title="Wird noch verwendet">' . $anzahl . '× verwendet</span>';
    return '<form method="post" class="inline">' . csrf_feld()
        . '<input type="hidden" name="tabelle" value="' . $tabelle . '"><input type="hidden" name="aktion" value="loeschen">'
        . '<input type="hidden" name="' . $feld . '" value="' . h($wert) . '"><button class="klein-knopf gefahr">Löschen</button></form>';
}
