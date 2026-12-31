#!/bin/sh
# Tägliche Sicherung per Cronjob, z. B. (crontab -e als Benutzer www-data oder root):
#   15 2 * * *  /var/www/anforderungen/scripts/backup.sh /mnt/nas/sicherung/anforderungen
# Ohne Parameter bleibt die Sicherung nur im Ordner backups/.
DIR="$(cd "$(dirname "$0")/.." && pwd)"
sudo -u www-data php "$DIR/scripts/backup.php" db "$1"
# Einmal pro Woche (Sonntag) zusätzlich eine Komplettsicherung:
[ "$(date +%u)" = "7" ] && sudo -u www-data php "$DIR/scripts/backup.php" komplett "$1"
exit 0
