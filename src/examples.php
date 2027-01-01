<?php
/*
 * Included example requirements that can be deleted in the settings.
 */
declare(strict_types=1);

/* Only examples that were never edited or reviewed since the first start */
const BEISPIEL_SQL = "erstellt_von = 'Beispiel' AND geaendert_von = 'Beispiel' AND geprueft_am IS NULL";

/* Number of untouched examples */
function beispiele_anzahl(): int
{
    return (int)db()->query('SELECT COUNT(*) FROM anforderung WHERE ' . BEISPIEL_SQL)->fetchColumn();
}

/* Delete the untouched examples, after a backup */
function beispiele_loeschen(): int
{
    backup_db('db');
    return (int)db()->exec('DELETE FROM anforderung WHERE ' . BEISPIEL_SQL);
}
