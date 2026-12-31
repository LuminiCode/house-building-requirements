#!/bin/sh
# Installation und Update auf Raspberry Pi OS, Debian oder Ubuntu
#   sudo sh install.sh              -> http://<IP>/anforderungen/
#   sudo PORT=8090 sh install.sh    -> eigener Port
# Vorhandene Datenbank, Sicherungen und config.php bleiben bei Updates erhalten.
set -e
ZIEL=/var/www/anforderungen
QUELLE="$(cd "$(dirname "$0")" && pwd)"

[ "$(id -u)" = "0" ] || { echo "Bitte mit sudo starten: sudo sh install.sh"; exit 1; }
command -v apt-get >/dev/null || { echo "Dieses Skript unterstützt nur Debian, Raspberry Pi OS und Ubuntu."; exit 1; }

# Läuft Apache schon, bleiben dessen Ports und Seiten unverändert
APACHE_WAR_DA=nein
command -v apache2ctl >/dev/null && APACHE_WAR_DA=ja

echo "==> Pakete installieren (Apache, PHP, SQLite)"
apt-get update -qq
apt-get install -y apache2 libapache2-mod-php php-sqlite3 php-zip php-mbstring sqlite3 rsync iproute2 sudo

php -r 'exit(PHP_VERSION_ID >= 80000 ? 0 : 1);' || {
  echo "!! PHP 8.0 oder neuer wird benötigt, gefunden: $(php -r 'echo PHP_VERSION;')"
  echo "   Bitte das Betriebssystem aktualisieren (Raspberry Pi OS Bookworm oder neuer)."; exit 1; }

echo "==> Dateien nach $ZIEL kopieren"
if [ "$QUELLE" != "$ZIEL" ]; then
  mkdir -p "$ZIEL"
  rsync -a --chmod=D755,F644 --exclude '.git' --exclude '.github' --exclude 'config.php' \
        --exclude 'data/*.sqlite*' --exclude 'backups/*.sqlite' --exclude 'backups/*.zip' "$QUELLE"/ "$ZIEL"/
fi
[ -f "$ZIEL/config.php" ] || cp "$ZIEL/config.beispiel.php" "$ZIEL/config.php"
mkdir -p "$ZIEL/data" "$ZIEL/backups"
chown -R www-data:www-data "$ZIEL/data" "$ZIEL/backups"
chmod 750 "$ZIEL/data" "$ZIEL/backups"
# config.php kann Passwort-Hashes enthalten: nur root und der Webserver dürfen sie lesen
chown root:www-data "$ZIEL/config.php"
chmod 640 "$ZIEL/config.php"
chmod +x "$ZIEL/scripts/backup.sh"

echo "==> Apache einrichten"
cat > /etc/apache2/conf-available/anforderungen.conf <<CONF
Alias /anforderungen $ZIEL/public
# Daten, Code und Sicherungen niemals direkt ausliefern
<Directory $ZIEL>
    Require all denied
</Directory>
<Directory $ZIEL/public>
    Require all granted
    DirectoryIndex index.php
</Directory>
CONF
# Größere Uploads für die Wiederherstellung von Sicherungen erlauben
for D in /etc/php/*/apache2/conf.d; do
  [ -d "$D" ] && printf 'upload_max_filesize = 50M\npost_max_size = 55M\n' > "$D/90-anforderungen.ini"
done
a2enconf anforderungen >/dev/null

if ! grep -rqs "^[[:space:]]*ServerName" /etc/apache2/apache2.conf /etc/apache2/conf-enabled/; then
  echo "ServerName $(hostname)" > /etc/apache2/conf-available/servername.conf
  a2enconf servername >/dev/null
fi

aktueller_port() { sed -n -E 's/^Listen ([0-9]+).*/\1/p' /etc/apache2/ports.conf | head -1; }
if [ "$APACHE_WAR_DA" = "ja" ] && [ -z "$PORT" ]; then
  PORT=$(aktueller_port); PORT=${PORT:-80}
  echo "==> Apache war schon installiert, Port $PORT bleibt unverändert"
else
  PORT=${PORT:-80}
  systemctl stop apache2 2>/dev/null || true
  if ss -tlnH "sport = :$PORT" | grep -q .; then
    echo "!! Port $PORT ist belegt von:"; ss -tlnpH "sport = :$PORT"
    PORT=8081
    if ss -tlnH "sport = :$PORT" | grep -q .; then
      echo "!! Auch Port 8081 ist belegt. Bitte freien Port angeben: sudo PORT=8090 sh install.sh"; exit 1
    fi
    echo "==> Apache weicht auf Port $PORT aus"
  fi
  sed -i -E "0,/^Listen [0-9]+$/s//Listen $PORT/" /etc/apache2/ports.conf
  [ -f /etc/apache2/sites-available/000-default.conf ] && \
    sed -i -E "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:$PORT>/" /etc/apache2/sites-available/000-default.conf
fi

apache2ctl configtest
systemctl enable apache2 >/dev/null 2>&1 || true
if ! systemctl restart apache2; then
  echo "!! Apache konnte nicht gestartet werden. Letzte Meldungen:"
  journalctl -u apache2 -n 25 --no-pager
  exit 1
fi

echo "==> Datenbank prüfen"
sudo -u www-data php -r "require '$ZIEL/src/bootstrap.php'; echo db()->query('SELECT COUNT(*) FROM anforderung')->fetchColumn(), \" Anforderungen in der Datenbank\n\";"

IP=$(hostname -I | awk '{print $1}')
[ "$PORT" = "80" ] && URL="http://$IP/anforderungen/" || URL="http://$IP:$PORT/anforderungen/"
echo ""
echo "Fertig: $URL"
