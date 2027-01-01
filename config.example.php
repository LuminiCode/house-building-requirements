<?php
/*
 * Configuration template
 * ----------------------
 * Copy this file to config.php and edit it there (install.sh does the copy
 * automatically). Updates never overwrite config.php, and Git ignores it.
 */
return [
    // Title of the application (header and browser tab)
    'titel' => 'Anforderungsliste Hausbau',

    // Location of the SQLite database and the backups
    // (OUTSIDE of public/ on purpose, so browsers cannot open them)
    'db_datei'      => __DIR__ . '/data/anforderungen.sqlite',
    'backup_ordner' => __DIR__ . '/backups',

    // How many backups of each type to keep (0 = unlimited)
    'backups_behalten' => 30,

    // Duplicate check: similarity (0..1) that triggers a warning when saving
    'dubletten_schwelle' => 0.5,
    // Similarity that shows a hint while typing
    'vorschlag_schwelle' => 0.3,

    // Review: default interval after which a reviewed requirement is due again
    // (1d, 1w, 2w, 1m, 2m, 3m, 6m). Can be changed in the application ("Einstellungen").
    'pruef_intervall' => '1m',

    // Users: name => password hash.
    // Empty = no login (only recommended inside your home network).
    // Create a hash:  php scripts/password.php "MyPassword"
    'benutzer' => [
        // 'Alex' => '$2y$10$....',
        // 'Kim'  => '$2y$10$....',
    ],

    // Names to choose from if the login is off (for the change history)
    'bearbeiter_auswahl' => ['Bauherrin', 'Bauherr', 'Architekt'],

    // Create example requirements on the first start? (can be deleted in "Einstellungen")
    'beispieldaten' => true,

    // Time zone
    'zeitzone' => 'Europe/Berlin',
];
