<?php
/*
 * Change history (table "verlauf"): who changed what and when.
 */
declare(strict_types=1);

/* Field names as shown in the history. Add new fields here. */
const FELD_NAMEN = [
    'kennung' => 'ID', 'abschnitt' => 'Abschnitt', 'text' => 'Anforderung', 'prioritaet' => 'Priorität',
    'status' => 'Erfüllt', 'keller' => 'Keller', 'besprechen' => 'Zu besprechen', 'geloescht' => 'Zum Löschen',
    'adressaten' => 'Adressat', 'anmerkung_bauherr' => 'Anmerkung Bauherren',
    'anmerkung_architekt' => 'Anmerkung Architekt', 'geprueft' => 'Geprüft', 'angelegt' => 'Angelegt',
];

/* Add one entry */
function verlauf_schreiben(int $id, string $feld, ?string $alt, ?string $neu, ?string $benutzer): void
{
    db()->prepare('INSERT INTO verlauf (anforderung_id, benutzer, feld, alt, neu) VALUES (?,?,?,?,?)')
        ->execute([$id, $benutzer, $feld, $alt, $neu]);
}

/* Entries of one requirement, newest first */
function verlauf_holen(int $id): array
{
    $st = db()->prepare('SELECT * FROM verlauf WHERE anforderung_id = ? ORDER BY id DESC');
    $st->execute([$id]);
    return $st->fetchAll();
}

/* Latest entries of all requirements */
function letzte_aenderungen(int $anzahl = 50): array
{
    $st = db()->prepare('SELECT v.*, a.kennung FROM verlauf v JOIN anforderung a ON a.id = v.anforderung_id
                         ORDER BY v.id DESC LIMIT ?');
    $st->execute([$anzahl]);
    return $st->fetchAll();
}
