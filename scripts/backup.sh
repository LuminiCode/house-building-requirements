#!/bin/sh
# Daily backup as a cron job, e.g. (crontab -e as user www-data or root):
#   15 2 * * *  /var/www/anforderungen/scripts/backup.sh /mnt/nas/sicherung/anforderungen
# Without a parameter the backup stays in the folder backups/ only.
DIR="$(cd "$(dirname "$0")/.." && pwd)"
sudo -u www-data php "$DIR/scripts/backup.php" db "$1"
# Once a week (Sunday) also a full backup:
[ "$(date +%u)" = "7" ] && sudo -u www-data php "$DIR/scripts/backup.php" komplett "$1"
exit 0
