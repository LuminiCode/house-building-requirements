# Anforderungsliste Hausbau

Eine einfache Webanwendung, mit der du alle Wünsche und Anforderungen an dein Haus an einem Ort sammelst, priorisierst und nach Gewerken an Architekt und Handwerker weitergibst. Sie läuft lokal auf einem Raspberry Pi, ohne Cloud und ohne Abo.

**English summary:** Self-hosted requirements list for anyone building a house, alone or as a couple. PHP 8 and SQLite, no framework, no build step, runs on a Raspberry Pi with Apache. The user interface is in German.

**Video:** [Anforderungsliste und Tool auf YouTube ansehen](https://youtu.be/-XaIXbmAkOU), mit Anleitung zur Installation

![Übersicht mit Kennzahlen und Filtern](docs/overview.png)

## Für wen ist das?

Für alle, die ein Haus bauen möchten:

- **Du baust allein:** Du entscheidest klar, was Muss, Soll oder Kann ist, und vergisst nichts.
- **Ihr plant zu zweit:** Jeder bewertet zuerst für sich, dann findet ihr einen gemeinsamen Nenner, bevor gebaut wird.

Für die Installation helfen Grundkenntnisse in Linux. Bedienen lässt sich die Liste danach einfach im Browser.

## Wozu eine Anforderungsliste?

- **Eindeutige Wünsche:** Architekt und Handwerker verstehen dasselbe wie du.
- **Liste pro Gewerk:** Elektriker, Sanitär oder Küchenstudio bekommen genau die Punkte, die sie betreffen.
- **Nichts geht verloren:** Offene Punkte, Anmerkungen und Änderungen stehen an einem Ort statt in Chats und auf Zetteln.

Die Liste ersetzt weder Baubeschreibung noch Vertrag oder Rechtsberatung. Verbindlich wird ein Punkt erst, wenn er im Vertrag steht.

## Funktionen

- Suche und Filter nach Abschnitt, Priorität, Status, Gewerk und offenen Besprechungspunkten
- CSV-Export der gefilterten Liste, zum Beispiel als Liste für ein einzelnes Gewerk
- Hinweis auf ähnliche Anforderungen schon beim Tippen
- Verlauf: wer hat wann was geändert
- Regelmäßige Prüfung mit einstellbarem Intervall (1 Tag bis 6 Monate)
- Sicherung und Wiederherstellung von Datenbank und Programm im Browser
- Optionale Anmeldung mit Passwort
- 40 frei erfundene Beispiele zum Ausprobieren, mit einem Klick löschbar (bearbeitete oder geprüfte bleiben erhalten)

| Detailansicht | Einstellungen |
|---|---|
| ![Detailansicht](docs/detail.png) | ![Einstellungen](docs/settings.png) |

## Installation

Voraussetzung: Raspberry Pi OS Bookworm oder neuer (alternativ aktuelles Debian oder Ubuntu) mit PHP 8.0 oder neuer.

```sh
sudo apt update && sudo apt install -y git
git clone https://github.com/LuminiCode/house-building-requirements.git anforderungsliste-hausbau
cd anforderungsliste-hausbau
sudo sh install.sh
```

Die Adresse wird am Ende angezeigt, normalerweise `http://<IP-des-Pi>/anforderungen/`.

- Läuft Apache bereits, bleiben dessen Ports und Seiten unverändert.
- Ist Port 80 durch ein anderes Programm belegt, wird Port 8081 verwendet.
- Eigener Port: `sudo PORT=8090 sh install.sh`

**Danach:** Beispiele ansehen, unter „Einstellungen“ löschen und die ersten eigenen Anforderungen erfassen.

**Nur ausprobieren, ohne Apache:**

```sh
sudo apt install -y php-cli php-sqlite3 php-zip php-mbstring
php -S 127.0.0.1:8080 -t public
```

## Update

Vorher unter „Sicherung“ eine Komplettsicherung erstellen, dann:

```sh
cd anforderungsliste-hausbau
git pull
sudo sh install.sh
```

Datenbank, Sicherungen und `config.php` bleiben erhalten. Eigene Änderungen am Programmcode in `/var/www/anforderungen` werden überschrieben, ändere deshalb besser die Dateien im geklonten Ordner.

## Sicherung

Im Browser unter „Sicherung“ entsteht entweder eine Datei nur mit der Datenbank oder eine ZIP-Datei mit Programm, Einstellungen und Datenbank. Vor der ersten Änderung eines Tages wird automatisch gesichert. Von jeder Art bleiben die letzten 30 Sicherungen erhalten.

Täglich auf ein anderes Laufwerk sichern (`sudo crontab -e`):

```
15 2 * * *  /var/www/anforderungen/scripts/backup.sh /mnt/nas/sicherung
```

Auf einem neuen Pi: Anwendung installieren und unter „Sicherung“ die `.sqlite`-Datei hochladen. Eigene Einstellungen aus der Komplettsicherung (`config.php`) nach `/var/www/anforderungen/config.php` kopieren.

## Einstellungen und Zugriffsschutz

Alle Einstellungen stehen kommentiert in `/var/www/anforderungen/config.php`. Ohne Benutzer gibt es keine Anmeldung, jeder im Heimnetz kann die Liste ändern. Mit Passwort:

```sh
php /var/www/anforderungen/scripts/password.php "GeheimesPasswort"
sudo nano /var/www/anforderungen/config.php    # Hash unter 'benutzer' eintragen
```

Bitte **nicht per Portfreigabe ins Internet stellen**. Für unterwegs eignet sich ein VPN.

## Für eigene Anpassungen

### Was ändere ich wo?

| Ich möchte … | Datei |
|---|---|
| Titel, Namen, Passwörter, Schwellwerte ändern | `config.php` |
| Texte oder Anordnung einer Seite ändern | `src/templates/` (gleicher Name wie die Seite) |
| ändern, was beim Speichern oder Klicken passiert | `public/` (gleicher Name wie die Seite) |
| Farben und Abstände ändern | `public/assets/style.css` |
| Menü, Kopf- oder Fußzeile ändern | `src/layout.php` |
| Füllwörter und Synonyme der Dublettenprüfung ergänzen | `src/similarity.php` |
| einen Filter oder eine Sortierung ergänzen | `src/requirements_read.php`, dazu `public/index.php` und `src/templates/index.php` |
| eine Spalte im CSV-Export ergänzen | `public/export.php` |
| Auswahl für das Prüfintervall ändern | `src/review.php` |

### Aufbau

Jede Seite besteht aus zwei Dateien mit gleichem Namen: `public/edit.php` enthält den Ablauf, `src/templates/edit.php` das HTML.

| Seite in der Anwendung | Dateiname |
|---|---|
| Liste | `index.php` |
| Neue Anforderung, Bearbeiten | `edit.php` |
| Verlauf | `history.php` |
| Stammdaten | `master_data.php` |
| Sicherung | `backup.php` |
| Einstellungen | `settings.php` |

```
config.example.php         Vorlage für die eigene config.php
install.sh                 Installation und Update
public/                    Seiten, die der Browser aufruft
src/templates/             HTML der Seiten
src/bootstrap.php          Startpunkt, lädt alle anderen Dateien
src/helpers.php            kleine Hilfsfunktionen
src/security.php           Anmeldung, Schutz der Formulare
src/db.php                 Datenbankverbindung und Tabellen
src/requirements_read.php  Suchen und Lesen
src/requirements_save.php  Speichern, Löschen, neue IDs
src/review.php             regelmäßige Prüfung
src/history.php            Verlauf
src/list_navigation.php    Blättern, zurück zur gefilterten Liste
src/similarity.php         Dublettenprüfung
src/master_data.php        Abschnitte, Prioritäten, Status, Adressaten
src/settings.php           gespeicherte Einstellungen
src/examples.php           Beispieldaten löschen
src/backup.php             Sicherung und Wiederherstellung
data/                      Datenbank und Startdaten
scripts/                   Sicherung per Kommandozeile, Passwort-Hash
tests/test.sh              Schnelltest
```

Dateinamen und Kommentare sind englisch. Tabellen, Spalten und Funktionsnamen bleiben deutsch, passend zur Oberfläche und zu vorhandenen Datenbanken.

### Neues Feld ergänzen

1. `src/db.php`: Eintrag mit der nächsten Nummer anhängen (`5 => "ALTER TABLE anforderung ADD COLUMN …;"`). Er wird beim nächsten Aufruf einmal ausgeführt.
2. `src/requirements_save.php`: Feld in `werte_aufbereiten()`, im `INSERT`, im `UPDATE` und in `VERGLEICHSFELDER` ergänzen.
3. `src/history.php`: Anzeigenamen in `FELD_NAMEN` eintragen.
4. `public/edit.php`: Feld in `formular_lesen()` und bei den Standardwerten ergänzen.
5. `src/templates/edit.php`: Eingabefeld einbauen.
6. `sh tests/test.sh` ausführen.

Tabellen: `anforderung` (inkl. `geprueft_am`, `geprueft_von`), `abschnitt`, `prioritaet`, `status`, `adressat`, `anforderung_adressat`, `verlauf`, `einstellung`.

## Mitmachen und Lizenz

Fehler und Ideen gern als Issue, siehe [CONTRIBUTING.md](CONTRIBUTING.md). Lizenz: [MIT](LICENSE).
