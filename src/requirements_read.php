<?php
/*
 * Read requirements (table "anforderung"): search, single entry, figures.
 */
declare(strict_types=1);

/* Columns the list can be sorted by: URL value => ORDER BY */
const SORTIERUNGEN = [
    'kennung'    => "substr(a.kennung,1,instr(a.kennung,'-')-1), CAST(substr(a.kennung,instr(a.kennung,'-')+1) AS INTEGER)",
    'abschnitt'  => "ab.sortierung, CAST(substr(a.kennung,instr(a.kennung,'-')+1) AS INTEGER)",
    'prioritaet' => 'p.sortierung, ab.sortierung',
    'status'     => 's.sortierung, ab.sortierung',
    'geaendert'  => 'a.geaendert_am DESC',
    'geprueft'   => "a.geprueft_am IS NOT NULL, a.geprueft_am, ab.sortierung",
];

/*
 * Search requirements. $f holds the filter values from the URL:
 * q, abschnitt, prioritaet, status, adressat, keller, besprechen,
 * geloescht, pruefung, sort. Missing or empty values do not filter.
 */
function anforderungen_suchen(array $f): array
{
    [$where, $parameter] = suchbedingungen($f);
    $sortierung = SORTIERUNGEN[$f['sort'] ?? ''] ?? SORTIERUNGEN['abschnitt'];

    $sql = "SELECT a.*, ab.name AS abschnitt, ab.kuerzel, " . pruef_faellig_sql() . " AS faellig,
                   (SELECT group_concat(d.name, ', ') FROM anforderung_adressat x
                      JOIN adressat d ON d.id = x.adressat_id WHERE x.anforderung_id = a.id) AS adressaten
            FROM anforderung a
            JOIN abschnitt ab ON ab.id = a.abschnitt_id
            JOIN prioritaet p ON p.name = a.prioritaet
            JOIN status s     ON s.name = a.status"
         . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
         . " ORDER BY $sortierung";
    $abfrage = db()->prepare($sql);
    $abfrage->execute($parameter);

    return freitext_filtern($abfrage->fetchAll(), (string)($f['q'] ?? ''));
}

/* Translate the filter into SQL. Returns [conditions, parameters]. Add new filters here. */
function suchbedingungen(array $f): array
{
    $where = [];
    $parameter = [];

    // Entries marked for deletion: '' = hide, '1' = include, 'nur' = only these
    if (empty($f['geloescht'])) {
        $where[] = 'a.geloescht = 0';
    } elseif ($f['geloescht'] === 'nur') {
        $where[] = 'a.geloescht = 1';
    }

    // Status: '' = default "all except not fulfilled", 'alle' = no restriction
    $status = (string)($f['status'] ?? '');
    if ($status === '') {
        $where[] = "a.status <> 'nein'";
    } elseif ($status !== 'alle') {
        $where[] = 'a.status = :status';
        $parameter['status'] = $status;
    }

    if (($f['abschnitt'] ?? '') !== '') {
        $where[] = 'a.abschnitt_id = :abschnitt';
        $parameter['abschnitt'] = $f['abschnitt'];
    }
    if (($f['prioritaet'] ?? '') !== '') {
        $where[] = 'a.prioritaet = :prioritaet';
        $parameter['prioritaet'] = $f['prioritaet'];
    }
    if (($f['adressat'] ?? '') !== '') {
        $where[] = 'EXISTS (SELECT 1 FROM anforderung_adressat x WHERE x.anforderung_id = a.id AND x.adressat_id = :adressat)';
        $parameter['adressat'] = $f['adressat'];
    }

    switch ($f['pruefung'] ?? '') {
        case 'faellig': $where[] = pruef_faellig_sql(); break;
        case 'nie':     $where[] = 'a.geprueft_am IS NULL'; break;
        case 'aktuell': $where[] = 'NOT ' . pruef_faellig_sql(); break;
        case 'heute':   $where[] = "date(a.geprueft_am) = date('now','localtime')"; break;
    }

    if (!empty($f['keller']))     $where[] = 'a.keller = 1';
    if (!empty($f['besprechen'])) $where[] = 'a.besprechen = 1';

    return [$where, $parameter];
}

/*
 * Full-text search: every word must occur somewhere in the entry.
 * Done in PHP because SQLite ignores upper/lower case only for a-z, not for umlauts.
 */
function freitext_filtern(array $zeilen, string $suchtext): array
{
    $suchtext = trim($suchtext);
    if ($suchtext === '') {
        return $zeilen;
    }
    $woerter = preg_split('/\s+/u', mb_strtolower($suchtext));

    return array_values(array_filter($zeilen, function ($z) use ($woerter) {
        $inhalt = mb_strtolower(implode(' ', [
            $z['kennung'], $z['abschnitt'], $z['text'], $z['adressaten'],
            $z['anmerkung_bauherr'], $z['anmerkung_architekt'],
        ]));
        foreach ($woerter as $wort) {
            if (mb_strpos($inhalt, $wort) === false) return false;
        }
        return true;
    }));
}

/* One requirement including its recipients ("adressat_liste"), null if it does not exist */
function anforderung_holen(int $id): ?array
{
    $st = db()->prepare('SELECT a.*, ab.name AS abschnitt, ab.kuerzel, ' . pruef_faellig_sql() . ' AS faellig
                         FROM anforderung a JOIN abschnitt ab ON ab.id = a.abschnitt_id WHERE a.id = ?');
    $st->execute([$id]);
    $a = $st->fetch();
    if (!$a) return null;
    $st = db()->prepare('SELECT d.name FROM anforderung_adressat x JOIN adressat d ON d.id = x.adressat_id
                         WHERE x.anforderung_id = ? ORDER BY d.name');
    $st->execute([$id]);
    $a['adressat_liste'] = $st->fetchAll(PDO::FETCH_COLUMN);
    return $a;
}

/* Figures for the tiles at the top of the list */
function statistik(): array
{
    $s = db()->query("SELECT COUNT(*) AS gesamt,
                         SUM(status='offen') AS offen, SUM(status='neu') AS neu,
                         SUM(status='ja') AS ja, SUM(status='nein') AS nein,
                         SUM(besprechen) AS besprechen, SUM(prioritaet='muss') AS muss,
                         SUM(status <> 'nein' AND " . pruef_faellig_sql('anforderung') . ") AS faellig
                      FROM anforderung WHERE geloescht = 0")->fetch();
    $s['geloescht'] = (int)db()->query('SELECT COUNT(*) FROM anforderung WHERE geloescht = 1')->fetchColumn();
    return $s;
}
