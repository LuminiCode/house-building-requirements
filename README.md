# Anforderungsliste Hausbau

Eine einfache Webanwendung, mit der du alle Wünsche und Anforderungen an dein Haus an einem Ort sammelst, priorisierst und nach Gewerken an Architekt und Handwerker weitergibst. Sie läuft lokal auf einem Raspberry Pi, ohne Cloud und ohne Abo.

**English summary:** Self-hosted requirements list for anyone building a house, alone or as a couple. PHP 8 and SQLite, no framework, no build step, runs on a Raspberry Pi with Apache. The user interface is in German.

![Übersicht mit Kennzahlen und Filtern](docs/uebersicht.png)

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
| ![Detailansicht](docs/detail.png) | ![Einstellungen](docs/einstellungen.png) |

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
php /var/www/anforderungen/scripts/passwort.php "GeheimesPasswort"
sudo nano /var/www/anforderungen/config.php    # Hash unter 'benutzer' eintragen
```

Bitte **nicht per Portfreigabe ins Internet stellen**. Für unterwegs eignet sich ein VPN.

## Für eigene Anpassungen

```
config.beispiel.php   Vorlage für die eigene config.php
install.sh            Installation und Update
public/               Seiten, die der Browser aufruft
src/db.php            Datenbankverbindung und Tabellen
src/repo.php          Suchen, Speichern, Prüfen, Verlauf
src/aehnlichkeit.php  Dublettenprüfung (Füllwörter, Synonyme)
src/backup.php        Sicherung und Wiederherstellung
data/                 Datenbank und Startdaten
scripts/              Sicherung per Kommandozeile, Passwort-Hash
tests/test.sh         Schnelltest
```

Tabellen: `anforderung` (inkl. `geprueft_am`, `geprueft_von`), `abschnitt`, `prioritaet`, `status`, `adressat`, `anforderung_adressat`, `verlauf`, `einstellung`.

Neue Spalte: in `src/db.php` einen Eintrag mit der nächsten Nummer (`5 => "ALTER TABLE …"`) anhängen, er wird beim nächsten Aufruf ausgeführt. Danach das Feld in `src/repo.php` und `public/bearbeiten.php` ergänzen.

## Mitmachen und Lizenz

Fehler und Ideen gern als Issue, siehe [CONTRIBUTING.md](CONTRIBUTING.md). Lizenz: [MIT](LICENSE).
