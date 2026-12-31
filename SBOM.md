# Stückliste (Software Bill of Materials)

Anforderungsliste Hausbau 1.2.0, Stand 31.12.2026, Commit `bd232b2`. Maschinenlesbare Fassung: `sbom.cdx.json` (CycloneDX 1.6).

**Kurzfassung:** Das Repository enthält nur eigenen Code. Es liefert keine fremden Bibliotheken, Schriften, Icons oder CDN-Skripte mit. Alles Weitere kommt aus den Paketquellen des Betriebssystems.

## Eigener Code (MIT-Lizenz)

| Bestandteil | Inhalt |
|---|---|
| `public/` | Webseiten der Anwendung, ein Stylesheet, ein JavaScript |
| `src/` | Programmlogik, Datenbankzugriff, Migrationen, Sicherung |
| `data/` | Grunddaten und 40 erfundene Beispiele (SQL) |
| `scripts/`, `install.sh` | Sicherung, Passwort-Hash, Installation |
| `tests/`, `.github/` | Schnelltest, GitHub-Workflow, Issue-Vorlagen |
| `docs/` | drei Bildschirmfotos |

Insgesamt 45 Dateien, davon 21 PHP-Dateien.

## Zur Laufzeit nötig

| Komponente | Debian 13 (Trixie) | Debian 12 (Bookworm) | Lizenz | Zweck |
|---|---|---|---|---|
| apache2 | 2.4.71-1~deb13u1 | 2.4.68-1~deb12u1 | Apache-2.0 | Webserver |
| libapache2-mod-php8.4 | 8.4.27-1~deb13u1 | 8.2.32-1~deb12u1 | PHP-3.01 | PHP-Laufzeit im Webserver, enthält PDO, Session, JSON |
| php8.4-sqlite3 | 8.4.27-1~deb13u1 | 8.2.32-1~deb12u1 | PHP-3.01 | Datenbankzugriff (pdo_sqlite) |
| php8.4-zip | 8.4.27-1~deb13u1 | 8.2.32-1~deb12u1 | PHP-3.01 | Komplettsicherung als ZIP |
| php8.4-mbstring | 8.4.27-1~deb13u1 | 8.2.32-1~deb12u1 | PHP-3.01 | Umlaute, Dublettenprüfung |
| sqlite3 | 3.46.1-7+deb13u2 | 3.40.1-2+deb12u2 | Public Domain | Datenbank, Kommandozeile und Bibliothek |
| libzip | 1.11.3-2 | 1.7.3-1 | BSD-3-Clause | indirekt, über php-zip |
| libonig | 6.9.9-1 | 6.9.8-1 | BSD-2-Clause | indirekt, über php-mbstring |
| sudo | 1.9.16p2-3+deb13u5 | 1.9.13p3-1+deb12u4 | ISC | Installation, Backup-Skript |

## Nur für Installation und Update

| Komponente | Debian 13 (Trixie) | Debian 12 (Bookworm) | Lizenz | Zweck |
|---|---|---|---|---|
| rsync | 3.5.0+ds1-0+deb13u2 | 3.2.7-1+deb12u6 | GPL-3.0-or-later | Dateien bei der Installation kopieren |
| iproute2 | 6.15.0-1 | 6.1.0-3 | GPL-2.0-only | Portprüfung bei der Installation (ss) |
| git | 1:2.47.3-0+deb13u1 | 1:2.39.5-0+deb12u3 | GPL-2.0-only | Repository klonen und aktualisieren |

## Nur für den automatischen Test auf GitHub

| Komponente | Version | Lizenz |
|---|---|---|
| [actions/checkout](https://github.com/actions/checkout) | v4 | MIT |
| [shivammathur/setup-php](https://github.com/shivammathur/setup-php) | v2 | MIT |

Der Test nutzt außerdem `curl`.

## Hardware

| Teil | Anforderung |
|---|---|
| Raspberry Pi | Modell, auf dem Raspberry Pi OS ab Bookworm läuft (alternativ ein Rechner mit Debian oder Ubuntu) |
| Speicher und Netzteil | passend zum Pi |
| Netzwerk | LAN oder WLAN im Heimnetz |
| Optional | NAS oder USB-Laufwerk für Sicherungen |

## Hinweise

- `install.sh` legt keine Versionen fest, sondern installiert den aktuellen Stand der Paketquellen. Die Versionen oben sind der Stand der [Debian-Paketdatenbank](https://api.ftp-master.debian.org/madison?package=apache2+php8.4+php8.2+sqlite3+libzip+libonig+rsync+iproute2+sudo+git&text=on) am 31.12.2026. Raspberry Pi OS und Ubuntu können abweichen.
- Unter Debian 12 heißen die PHP-Pakete `php8.2-…` statt `php8.4-…`.
- Genannt ist die Hauptlizenz. Einzelne Dateien der Pakete stehen unter weiteren Lizenzen, siehe `/usr/share/doc/<Paket>/copyright`.
- Weitere indirekte Abhängigkeiten wie die C-Bibliothek sind Teil des Betriebssystems und nicht einzeln aufgeführt.
- Tatsächlich installierte Versionen anzeigen: `dpkg -l apache2 'php8*' sqlite3 libzip* libonig* rsync iproute2 sudo git`
