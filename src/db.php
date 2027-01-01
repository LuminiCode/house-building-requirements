<?php
/*
 * Database connection (SQLite via PDO) and table structure.
 * On the first request the database is created and filled with the
 * basic data and (optionally) with example requirements.
 *
 * Table and column names are German like the user interface:
 *   anforderung = requirement     abschnitt = section
 *   prioritaet  = priority        adressat  = recipient / trade
 *   verlauf     = change history  einstellung = setting
 */
declare(strict_types=1);

/* The open connection. Use it everywhere: db()->query(...), db()->prepare(...) */
function db(): PDO
{
    if (isset($GLOBALS['__pdo'])) {
        return $GLOBALS['__pdo'];
    }
    $datei = cfg('db_datei');
    $neu = !file_exists($datei);
    if (!is_dir(dirname($datei))) {
        mkdir(dirname($datei), 0775, true);
    }
    $pdo = new PDO('sqlite:' . $datei, null, null, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('PRAGMA foreign_keys = ON');
    $pdo->exec('PRAGMA journal_mode = WAL');   // read and write at the same time
    $pdo->exec('PRAGMA busy_timeout = 5000');

    schema_aktualisieren($pdo);
    if ($neu) {
        if (is_file(APP_ROOT . '/data/seed.sql')) {
            // Optional file with your own start data, replaces the included data
            $pdo->exec(file_get_contents(APP_ROOT . '/data/seed.sql'));
        } else {
            $pdo->exec(file_get_contents(APP_ROOT . '/data/seed_base.sql'));
            if (cfg('beispieldaten', true)) {
                $pdo->exec(file_get_contents(APP_ROOT . '/data/seed_examples.sql'));
            }
        }
    }
    $GLOBALS['__pdo'] = $pdo;
    return $pdo;
}

/* Close the connection (e.g. before restoring a backup) */
function db_schliessen(): void
{
    if (isset($GLOBALS['__pdo'])) {
        $GLOBALS['__pdo']->exec('PRAGMA wal_checkpoint(TRUNCATE)');
        $GLOBALS['__pdo'] = null;
        unset($GLOBALS['__pdo']);
    }
}

/*
 * Numbered changes of the table structure. Each one runs exactly once per
 * database. To change the structure, append an entry with the next number.
 * Never edit existing entries.
 */
function schema_aktualisieren(PDO $pdo): void
{
    $schritte = [
        1 => "
            CREATE TABLE abschnitt (
                id         INTEGER PRIMARY KEY,
                name       TEXT NOT NULL UNIQUE,
                kuerzel    TEXT NOT NULL UNIQUE,
                sortierung INTEGER NOT NULL DEFAULT 0
            );
            CREATE TABLE prioritaet (
                name       TEXT PRIMARY KEY,
                bedeutung  TEXT,
                sortierung INTEGER NOT NULL DEFAULT 0
            );
            CREATE TABLE status (
                name       TEXT PRIMARY KEY,
                sortierung INTEGER NOT NULL DEFAULT 0
            );
            CREATE TABLE adressat (
                id   INTEGER PRIMARY KEY,
                name TEXT NOT NULL UNIQUE COLLATE NOCASE
            );
            CREATE TABLE anforderung (
                id                  INTEGER PRIMARY KEY,
                kennung             TEXT NOT NULL UNIQUE,
                abschnitt_id        INTEGER NOT NULL REFERENCES abschnitt(id),
                text                TEXT NOT NULL,
                prioritaet          TEXT NOT NULL REFERENCES prioritaet(name) ON UPDATE CASCADE,
                status              TEXT NOT NULL DEFAULT 'neu' REFERENCES status(name) ON UPDATE CASCADE,
                keller              INTEGER NOT NULL DEFAULT 0,
                besprechen          INTEGER NOT NULL DEFAULT 0,
                geloescht           INTEGER NOT NULL DEFAULT 0,
                anmerkung_bauherr   TEXT,
                anmerkung_architekt TEXT,
                erstellt_am         TEXT NOT NULL DEFAULT (datetime('now','localtime')),
                erstellt_von        TEXT,
                geaendert_am        TEXT NOT NULL DEFAULT (datetime('now','localtime')),
                geaendert_von       TEXT
            );
            CREATE TABLE anforderung_adressat (
                anforderung_id INTEGER NOT NULL REFERENCES anforderung(id) ON DELETE CASCADE,
                adressat_id    INTEGER NOT NULL REFERENCES adressat(id) ON DELETE CASCADE,
                PRIMARY KEY (anforderung_id, adressat_id)
            );
            CREATE TABLE verlauf (
                id             INTEGER PRIMARY KEY,
                anforderung_id INTEGER NOT NULL REFERENCES anforderung(id) ON DELETE CASCADE,
                zeitpunkt      TEXT NOT NULL DEFAULT (datetime('now','localtime')),
                benutzer       TEXT,
                feld           TEXT NOT NULL,
                alt            TEXT,
                neu            TEXT
            );
            CREATE INDEX idx_anf_abschnitt ON anforderung(abschnitt_id);
            CREATE INDEX idx_verlauf_anf   ON verlauf(anforderung_id);
        ",
        // Version 1.1: regular review of requirements
        2 => "
            ALTER TABLE anforderung ADD COLUMN geprueft_am TEXT;
            ALTER TABLE anforderung ADD COLUMN geprueft_von TEXT;
            CREATE INDEX idx_anf_geprueft ON anforderung(geprueft_am);
        ",
        // Unify line breaks (version 1.0 sometimes stored CRLF)
        3 => "
            UPDATE anforderung SET
                text                = replace(text, char(13) || char(10), char(10)),
                anmerkung_bauherr   = replace(anmerkung_bauherr, char(13) || char(10), char(10)),
                anmerkung_architekt = replace(anmerkung_architekt, char(13) || char(10), char(10))
             WHERE text LIKE '%' || char(13) || '%'
                OR anmerkung_bauherr LIKE '%' || char(13) || '%'
                OR anmerkung_architekt LIKE '%' || char(13) || '%';
        ",
        // Settings changed in the browser (e.g. review interval)
        4 => "
            CREATE TABLE einstellung (
                schluessel TEXT PRIMARY KEY,
                wert       TEXT
            );
        ",
    ];

    $version = (int)$pdo->query('PRAGMA user_version')->fetchColumn();
    foreach ($schritte as $nr => $sql) {
        if ($nr > $version) {
            $pdo->beginTransaction();
            $pdo->exec($sql);
            $pdo->exec('PRAGMA user_version = ' . (int)$nr);
            $pdo->commit();
        }
    }
}
