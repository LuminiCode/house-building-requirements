<?php
/*
 * Datenzugriff: Anforderungen lesen, suchen, speichern,
 * Kennungen vergeben und Änderungsverlauf schreiben.
 */
declare(strict_types=1);

/* ---------- Stammdaten ---------- */
function abschnitte(): array
{
    return db()->query('SELECT a.*, (SELECT COUNT(*) FROM anforderung WHERE abschnitt_id = a.id) AS anzahl
                        FROM abschnitt a ORDER BY sortierung, name')->fetchAll();
}

function prioritaeten(): array
{
    return db()->query('SELECT p.*, (SELECT COUNT(*) FROM anforderung WHERE prioritaet = p.name) AS anzahl
                        FROM prioritaet p ORDER BY sortierung, name')->fetchAll();
}

function status_liste(): array
{
    return db()->query('SELECT s.*, (SELECT COUNT(*) FROM anforderung WHERE status = s.name) AS anzahl
                        FROM status s ORDER BY sortierung, name')->fetchAll();
}

function adressaten(): array
{
    return db()->query('SELECT d.*, (SELECT COUNT(*) FROM anforderung_adressat WHERE adressat_id = d.id) AS anzahl
                        FROM adressat d ORDER BY name COLLATE NOCASE')->fetchAll();
}

/* ---------- Lesen / Suchen ---------- */
const SORTIERUNGEN = [
    'kennung'    => "substr(a.kennung,1,instr(a.kennung,'-')-1), CAST(substr(a.kennung,instr(a.kennung,'-')+1) AS INTEGER)",
    'abschnitt'  => "ab.sortierung, CAST(substr(a.kennung,instr(a.kennung,'-')+1) AS INTEGER)",
    'prioritaet' => 'p.sortierung, ab.sortierung',
    'status'     => 's.sortierung, ab.sortierung',
    'geaendert'  => 'a.geaendert_am DESC',
    'geprueft'   => "a.geprueft_am IS NOT NULL, a.geprueft_am, ab.sortierung",
];

/* ---------- Einstellungen (Tabelle "einstellung") ---------- */
function einstellung(string $schluessel, ?string $standard = null): ?string
{
    $st = db()->prepare('SELECT wert FROM einstellung WHERE schluessel = ?');
    $st->execute([$schluessel]);
    $w = $st->fetchColumn();
    return $w === false ? $standard : $w;
}

function einstellung_setzen(string $schluessel, ?string $wert): void
{
    db()->prepare('INSERT INTO einstellung (schluessel, wert) VALUES (?, ?)
                   ON CONFLICT(schluessel) DO UPDATE SET wert = excluded.wert')->execute([$schluessel, $wert]);
}

/* ---------- Prüfung ---------- */
/* Auswahl für das Prüfintervall: Schlüssel => [Anzeige, SQLite-Zeitangabe] */
const PRUEF_INTERVALLE = [
    '1d' => ['1 Tag',     '-1 days'],
    '1w' => ['1 Woche',   '-7 days'],
    '2w' => ['2 Wochen',  '-14 days'],
    '1m' => ['1 Monat',   '-1 months'],
    '2m' => ['2 Monate',  '-2 months'],
    '3m' => ['3 Monate',  '-3 months'],
    '6m' => ['6 Monate',  '-6 months'],
];

function pruef_intervall(): string
{
    $w = einstellung('pruef_intervall', (string)cfg('pruef_intervall', '1m'));
    return isset(PRUEF_INTERVALLE[$w]) ? $w : '1m';
}

/*
 * Prüfung fällig: nie geprüft, Intervall abgelaufen oder vor dem Stichtag
 * "Alle auf fällig setzen" geprüft. Änderungen am Text spielen keine Rolle.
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

/* Alle Anforderungen auf "Prüfung fällig" setzen - die bisherigen Prüfdaten bleiben erhalten */
function alle_faellig_setzen(): void
{
    $jetzt = (string)db()->query("SELECT datetime('now','localtime')")->fetchColumn();
    einstellung_setzen('pruef_stichtag', $jetzt);
    einstellung_setzen('pruef_stichtag_von', aktueller_benutzer() ?: null);
}

/* Gemerkte Filterliste aus der Übersicht (für "Zurück", Vor/Zurück-Blättern) */
function liste_url(?int $anker = null): string
{
    $q = $_SESSION['liste_filter'] ?? '';
    return 'index.php' . ($q !== '' ? '?' . $q : '?alle=1') . ($anker ? '#a-' . $anker : '');
}

function liste_nachbarn(int $id): array
{
    $ids = $_SESSION['liste_ids'] ?? [];
    $pos = array_search($id, $ids, true);
    if ($pos === false) return ['pos' => null, 'anzahl' => count($ids), 'vor' => null, 'nach' => null];
    return [
        'pos'    => $pos + 1,
        'anzahl' => count($ids),
        'vor'    => $ids[$pos - 1] ?? null,
        'nach'   => $ids[$pos + 1] ?? null,
    ];
}

const PRUEF_FILTER = [
    'faellig' => 'Prüfung fällig',
    'nie'     => 'Nie geprüft',
    'aktuell' => 'Geprüft & aktuell',
    'heute'   => 'Heute geprüft',
];

function anforderungen_suchen(array $f): array
{
    $where = [];
    $par = [];
    if (empty($f['geloescht'])) {
        $where[] = 'a.geloescht = 0';
    } elseif ($f['geloescht'] === 'nur') {
        $where[] = 'a.geloescht = 1';
    }
    // Status: leer = Standard "alle außer nicht erfüllt", "alle" = ohne Einschränkung
    $status = (string)($f['status'] ?? '');
    if ($status === '') {
        $where[] = "a.status <> 'nein'";
    } elseif ($status !== 'alle') {
        $where[] = 'a.status = :status';
        $par['status'] = $status;
    }
    foreach (['abschnitt' => 'a.abschnitt_id', 'prioritaet' => 'a.prioritaet'] as $k => $spalte) {
        if (($f[$k] ?? '') !== '') {
            $where[] = "$spalte = :$k";
            $par[$k] = $f[$k];
        }
    }
    if (($f['adressat'] ?? '') !== '') {
        $where[] = 'EXISTS (SELECT 1 FROM anforderung_adressat x WHERE x.anforderung_id = a.id AND x.adressat_id = :adressat)';
        $par['adressat'] = $f['adressat'];
    }
    switch ($f['pruefung'] ?? '') {
        case 'faellig': $where[] = pruef_faellig_sql(); break;
        case 'nie':     $where[] = 'a.geprueft_am IS NULL'; break;
        case 'aktuell': $where[] = 'NOT ' . pruef_faellig_sql(); break;
        case 'heute':   $where[] = "date(a.geprueft_am) = date('now','localtime')"; break;
    }
    if (!empty($f['keller']))     $where[] = 'a.keller = 1';
    if (!empty($f['besprechen'])) $where[] = 'a.besprechen = 1';

    $order = SORTIERUNGEN[$f['sort'] ?? ''] ?? SORTIERUNGEN['abschnitt'];
    $sql = "SELECT a.*, ab.name AS abschnitt, ab.kuerzel, " . pruef_faellig_sql() . " AS faellig,
                   (SELECT group_concat(d.name, ', ') FROM anforderung_adressat x
                      JOIN adressat d ON d.id = x.adressat_id WHERE x.anforderung_id = a.id) AS adressaten
            FROM anforderung a
            JOIN abschnitt ab ON ab.id = a.abschnitt_id
            JOIN prioritaet p ON p.name = a.prioritaet
            JOIN status s     ON s.name = a.status"
         . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
         . " ORDER BY $order";
    $st = db()->prepare($sql);
    $st->execute($par);
    $zeilen = $st->fetchAll();

    // Freitextsuche in PHP, damit Groß-/Kleinschreibung auch bei Umlauten
    // ignoriert wird. Mehrere Wörter: alle müssen vorkommen.
    $q = trim((string)($f['q'] ?? ''));
    if ($q !== '') {
        $woerter = preg_split('/\s+/u', mb_strtolower($q));
        $zeilen = array_values(array_filter($zeilen, function ($z) use ($woerter) {
            $heu = mb_strtolower(implode(' ', [
                $z['kennung'], $z['abschnitt'], $z['text'], $z['adressaten'],
                $z['anmerkung_bauherr'], $z['anmerkung_architekt'],
            ]));
            foreach ($woerter as $w) {
                if (mb_strpos($heu, $w) === false) return false;
            }
            return true;
        }));
    }
    return $zeilen;
}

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

/* ---------- Kennung (ID) ---------- */
/*
 * Das Kürzel kommt fest aus der Tabelle "abschnitt" (nicht mehr aus
 * vorhandenen IDs abgeleitet). Die laufende Nummer ist das Maximum
 * aller Kennungen mit diesem Kürzel + 1 - so gibt es nie doppelte IDs.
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

function kennung_passt(string $kennung, int $abschnitt_id): bool
{
    $st = db()->prepare('SELECT kuerzel FROM abschnitt WHERE id = ?');
    $st->execute([$abschnitt_id]);
    return str_starts_with($kennung, $st->fetchColumn() . '-');
}

/* ---------- Speichern ---------- */
const FELD_NAMEN = [
    'kennung' => 'ID', 'abschnitt' => 'Abschnitt', 'text' => 'Anforderung', 'prioritaet' => 'Priorität',
    'status' => 'Erfüllt', 'keller' => 'Keller', 'besprechen' => 'Zu besprechen', 'geloescht' => 'Zum Löschen',
    'adressaten' => 'Adressat', 'anmerkung_bauherr' => 'Anmerkung Bauherren',
    'anmerkung_architekt' => 'Anmerkung Architekt', 'geprueft' => 'Geprüft', 'angelegt' => 'Angelegt',
];

/*
 * $d: abschnitt_id, text, prioritaet, status, keller, besprechen, geloescht,
 *     adressaten (array von Namen), anmerkung_bauherr, anmerkung_architekt,
 *     kennung_neu (bool, nur Bearbeitung: neue ID bei Abschnittswechsel)
 * Rückgabe: id der Anforderung
 */
function anforderung_speichern(array $d, ?int $id = null): int
{
    $pdo = db();
    $benutzer = aktueller_benutzer() ?: null;
    tagessicherung_wenn_noetig();
    $pdo->beginTransaction();
    try {
        $alt = $id ? anforderung_holen($id) : null;
        // Browser senden Zeilenumbrüche als \r\n - einheitlich als \n speichern,
        // sonst gilt jeder mehrzeilige Text beim Speichern als "geändert"
        $nl = fn($v) => str_replace(["\r\n", "\r"], "\n", trim((string)$v));
        foreach (['text', 'anmerkung_bauherr', 'anmerkung_architekt'] as $k) {
            $d[$k] = $nl($d[$k] ?? '');
        }
        $werte = [
            'abschnitt_id'        => (int)$d['abschnitt_id'],
            'text'                => trim($d['text']),
            'prioritaet'          => $d['prioritaet'],
            'status'              => $d['status'] ?: 'neu',
            'keller'              => empty($d['keller']) ? 0 : 1,
            'besprechen'          => empty($d['besprechen']) ? 0 : 1,
            'geloescht'           => empty($d['geloescht']) ? 0 : 1,
            'anmerkung_bauherr'   => trim((string)($d['anmerkung_bauherr'] ?? '')) ?: null,
            'anmerkung_architekt' => trim((string)($d['anmerkung_architekt'] ?? '')) ?: null,
        ];

        if (!$alt) {
            $werte['kennung'] = neue_kennung($werte['abschnitt_id']);
            $st = $pdo->prepare('INSERT INTO anforderung (kennung, abschnitt_id, text, prioritaet, status, keller,
                                   besprechen, geloescht, anmerkung_bauherr, anmerkung_architekt, erstellt_von, geaendert_von)
                                 VALUES (:kennung, :abschnitt_id, :text, :prioritaet, :status, :keller, :besprechen,
                                   :geloescht, :anmerkung_bauherr, :anmerkung_architekt, :b1, :b2)');
            $st->execute($werte + ['b1' => $benutzer, 'b2' => $benutzer]);
            $id = (int)$pdo->lastInsertId();
            verlauf_schreiben($id, 'angelegt', null, $werte['kennung'], $benutzer);
        } else {
            $werte['kennung'] = $alt['kennung'];
            // Neue ID nur auf Wunsch und nur, wenn das Kürzel nicht zum Abschnitt passt
            // (Abschnittswechsel oder Altlast wie BW-04 im Abschnitt Innenausbau)
            if (!empty($d['kennung_neu']) && !kennung_passt($alt['kennung'], $werte['abschnitt_id'])) {
                $werte['kennung'] = neue_kennung($werte['abschnitt_id']);
            }
            // Änderungen ermitteln - gespeichert (und "geändert am" gesetzt) wird nur bei echten Änderungen
            $abschnittName = fn($aid) => (string)$pdo->query('SELECT name FROM abschnitt WHERE id = ' . (int)$aid)->fetchColumn();
            $vergleich = [
                'kennung'    => [$alt['kennung'], $werte['kennung']],
                'abschnitt'  => [$alt['abschnitt'], $abschnittName($werte['abschnitt_id'])],
            ];
            foreach (['text', 'prioritaet', 'status', 'keller', 'besprechen', 'geloescht', 'anmerkung_bauherr', 'anmerkung_architekt'] as $f) {
                $vergleich[$f] = [$alt[$f], $werte[$f]];
            }
            $aenderungen = array_filter($vergleich, fn($p) => (string)$p[0] !== (string)$p[1]);
            if ($aenderungen) {
                $st = $pdo->prepare("UPDATE anforderung SET kennung = :kennung, abschnitt_id = :abschnitt_id, text = :text,
                                       prioritaet = :prioritaet, status = :status, keller = :keller, besprechen = :besprechen,
                                       geloescht = :geloescht, anmerkung_bauherr = :anmerkung_bauherr,
                                       anmerkung_architekt = :anmerkung_architekt,
                                       geaendert_am = datetime('now','localtime'), geaendert_von = :b
                                     WHERE id = :id");
                $st->execute($werte + ['b' => $benutzer, 'id' => $id]);
                foreach ($aenderungen as $f => [$a, $n]) {
                    verlauf_schreiben($id, $f, $a === null ? null : (string)$a, $n === null ? null : (string)$n, $benutzer);
                }
            }
        }

        // Adressaten (n:m) setzen, unbekannte Namen werden neu angelegt
        $namen = array_values(array_unique(array_filter(array_map('trim', $d['adressaten'] ?? []))));
        $alteNamen = $alt['adressat_liste'] ?? [];
        $pdo->prepare('DELETE FROM anforderung_adressat WHERE anforderung_id = ?')->execute([$id]);
        foreach ($namen as $n) {
            $pdo->prepare('INSERT OR IGNORE INTO adressat (name) VALUES (?)')->execute([$n]);
            $pdo->prepare('INSERT OR IGNORE INTO anforderung_adressat (anforderung_id, adressat_id)
                           SELECT ?, id FROM adressat WHERE name = ?')->execute([$id, $n]);
        }
        $s1 = $alteNamen; sort($s1);
        $s2 = $namen; sort($s2);
        if ($alt && $s1 !== $s2) {
            verlauf_schreiben($id, 'adressaten', implode(', ', $s1), implode(', ', $s2), $benutzer);
            $pdo->prepare("UPDATE anforderung SET geaendert_am = datetime('now','localtime'), geaendert_von = ? WHERE id = ?")
                ->execute([$benutzer, $id]);
        }

        // Prüfung erst NACH den Änderungen stempeln, damit sie nicht sofort wieder "fällig" ist
        if (!empty($d['geprueft'])) {
            anforderung_pruefen($id);
        }
        $pdo->commit();
        return $id;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

/* Als geprüft markieren (Zeitstempel + Bearbeiter + Verlaufseintrag) */
function anforderung_pruefen(int $id): void
{
    $benutzer = aktueller_benutzer() ?: null;
    $alt = db()->query('SELECT geprueft_am FROM anforderung WHERE id = ' . $id)->fetchColumn();
    db()->prepare("UPDATE anforderung SET geprueft_am = datetime('now','localtime'), geprueft_von = ? WHERE id = ?")
        ->execute([$benutzer, $id]);
    $neu = db()->query('SELECT geprueft_am FROM anforderung WHERE id = ' . $id)->fetchColumn();
    verlauf_schreiben($id, 'geprueft', $alt ?: null, $neu, $benutzer);
}

/* Mitgelieferte Beispiele: nur Einträge, die seit dem ersten Start nicht bearbeitet wurden */
const BEISPIEL_SQL = "erstellt_von = 'Beispiel' AND geaendert_von = 'Beispiel' AND geprueft_am IS NULL";

function beispiele_anzahl(): int
{
    return (int)db()->query('SELECT COUNT(*) FROM anforderung WHERE ' . BEISPIEL_SQL)->fetchColumn();
}

function beispiele_loeschen(): int
{
    backup_db('db');
    return (int)db()->exec('DELETE FROM anforderung WHERE ' . BEISPIEL_SQL);
}

/* Endgültig löschen - nur für Einträge, die als "Zum Löschen" markiert sind */
function anforderung_endgueltig_loeschen(int $id): bool
{
    tagessicherung_wenn_noetig();
    $st = db()->prepare('DELETE FROM anforderung WHERE id = ? AND geloescht = 1');
    $st->execute([$id]);
    return $st->rowCount() > 0;
}

/* ---------- Verlauf ---------- */
function verlauf_schreiben(int $id, string $feld, ?string $alt, ?string $neu, ?string $benutzer): void
{
    db()->prepare('INSERT INTO verlauf (anforderung_id, benutzer, feld, alt, neu) VALUES (?,?,?,?,?)')
        ->execute([$id, $benutzer, $feld, $alt, $neu]);
}

function verlauf_holen(int $id): array
{
    $st = db()->prepare('SELECT * FROM verlauf WHERE anforderung_id = ? ORDER BY id DESC');
    $st->execute([$id]);
    return $st->fetchAll();
}

function letzte_aenderungen(int $anzahl = 50): array
{
    $st = db()->prepare('SELECT v.*, a.kennung FROM verlauf v JOIN anforderung a ON a.id = v.anforderung_id
                         ORDER BY v.id DESC LIMIT ?');
    $st->execute([$anzahl]);
    return $st->fetchAll();
}
