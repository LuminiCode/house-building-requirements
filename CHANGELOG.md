# Änderungen

## 1.3.0
- Code aufgeräumt: kleinere Dateien, Ablauf (`public/`) und HTML (`src/templates/`) getrennt, kurze Erklärung zu jeder Funktion
- Dateinamen und Kommentare im Code auf Englisch, zum Beispiel `bearbeiten.php` → `edit.php`. Lesezeichen auf einzelne Anforderungen müssen neu angelegt werden
- `install.sh` entfernt beim Update die alten Dateien. Datenbank, Sicherungen und `config.php` bleiben unverändert
- Optional eigene Startdaten über `data/seed.sql`
- Mehr automatische Tests (Ändern, Verlauf, Stammdaten, Wiederherstellen, Anmeldung)
- Bedienung und Funktionen sind gleich geblieben

## 1.2.0
- Erste öffentliche Version
- Frei erfundene Beispieldaten, unter „Einstellungen“ mit einem Klick löschbar
- `config.beispiel.php` als Vorlage, die eigene `config.php` bleibt bei Updates unangetastet
- Installation ändert Ports und Seiten eines vorhandenen Apache nicht mehr
- Schutz vor Formeln im CSV-Export, zusätzliche Sicherheits-Header, strengere Sitzungs-Cookies

## 1.1.0
- Filter bleibt erhalten, Blättern in der Detailansicht, Prüfstatus mit Intervall, Seite „Einstellungen“

## 1.0.0
- Erfassen, Suchen, Filtern, Dublettenprüfung, Verlauf, Stammdaten, Sicherung
