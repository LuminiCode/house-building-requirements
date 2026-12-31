<?php
/*
 * Konfiguration der Anforderungsliste
 * -----------------------------------
 * Kopiere diese Datei nach config.php und passe sie dort an (install.sh macht das
 * automatisch). config.php wird bei Updates nicht überschrieben und nicht ins Git aufgenommen.
 */
return [
    // Titel der Anwendung (Kopfzeile und Browser-Tab)
    'titel' => 'Anforderungsliste Hausbau',

    // Speicherort der SQLite-Datenbank und der Sicherungen
    // (liegen bewusst AUSSERHALB von public/ und sind damit nicht per Browser abrufbar)
    'db_datei'      => __DIR__ . '/data/anforderungen.sqlite',
    'backup_ordner' => __DIR__ . '/backups',

    // Wie viele automatische Sicherungen behalten? (0 = unbegrenzt)
    'backups_behalten' => 30,

    // Dublettenprüfung: ab welcher Ähnlichkeit (0..1) wird beim Speichern gewarnt?
    'dubletten_schwelle' => 0.5,
    // ab welcher Ähnlichkeit werden beim Tippen Vorschläge angezeigt?
    'vorschlag_schwelle' => 0.3,

    // Prüfung: Standard-Intervall, nach dem eine geprüfte Anforderung wieder "fällig" ist
    // (1d, 1w, 2w, 1m, 2m, 3m, 6m). Wird unter "Einstellungen" in der Anwendung geändert.
    'pruef_intervall' => '1m',

    // Benutzer: Name => Passwort-Hash.
    // Leer lassen = keine Anmeldung (nur im eigenen Heimnetz empfohlen).
    // Hash erzeugen:  php scripts/passwort.php "MeinPasswort"
    'benutzer' => [
        // 'Alex' => '$2y$10$....',
        // 'Kim'  => '$2y$10$....',
    ],

    // Namen zur Auswahl, falls keine Anmeldung aktiv ist (für den Änderungsverlauf)
    'bearbeiter_auswahl' => ['Bauherrin', 'Bauherr', 'Architekt'],

    // Beim ersten Start Beispiel-Anforderungen anlegen? (später unter "Einstellungen" löschbar)
    'beispieldaten' => true,

    // Zeitzone
    'zeitzone' => 'Europe/Berlin',
];
