<?php
/*
 * Settings changed in the browser (table "einstellung").
 * Fixed settings are in config.php.
 */
declare(strict_types=1);

/* Read a setting, $standard if it was never saved */
function einstellung(string $schluessel, ?string $standard = null): ?string
{
    $st = db()->prepare('SELECT wert FROM einstellung WHERE schluessel = ?');
    $st->execute([$schluessel]);
    $w = $st->fetchColumn();
    return $w === false ? $standard : $w;
}

/* Save a setting */
function einstellung_setzen(string $schluessel, ?string $wert): void
{
    db()->prepare('INSERT INTO einstellung (schluessel, wert) VALUES (?, ?)
                   ON CONFLICT(schluessel) DO UPDATE SET wert = excluded.wert')->execute([$schluessel, $wert]);
}
