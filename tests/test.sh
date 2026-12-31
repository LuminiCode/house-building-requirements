#!/bin/sh
# Schnelltest: PHP-Syntax und die wichtigsten Abläufe gegen eine temporäre Kopie
set -e
cd "$(dirname "$0")/.."
find . -name '*.php' -not -path './.git/*' | while read -r f; do php -l "$f" >/dev/null || exit 1; done
sh -n install.sh; sh -n scripts/backup.sh
T=$(mktemp -d); P=${TEST_PORT:-8123}; U="http://127.0.0.1:$P"
cp -r . "$T/app"; rm -f "$T"/app/config.php "$T"/app/data/*.sqlite* "$T"/app/backups/*.sqlite "$T"/app/backups/*.zip
php -S 127.0.0.1:$P -t "$T/app/public" >"$T/log" 2>&1 & S=$!
trap 'kill $S 2>/dev/null; rm -rf "$T"' EXIT
i=0; until curl -s -o /dev/null "$U/" || [ $i -ge 20 ]; do i=$((i+1)); sleep 0.5; done
c() { curl -s -b "$T/c" -c "$T/c" "$@"; }
ok() { echo "ok   $1"; }
fehler() { echo "FEHLER $1"; tail -20 "$T/log"; exit 1; }
db() { php -r '$d=new PDO("sqlite:".$argv[1]); echo $d->query($argv[2])->fetchColumn();' "$T/app/data/anforderungen.sqlite" "$1"; }

for s in index bearbeiten verlauf stammdaten sicherung einstellungen export; do
  [ "$(c -o /dev/null -w '%{http_code}' "$U/$s.php")" = 200 ] && ok "Seite $s" || fehler "Seite $s"
done
[ "$(db 'SELECT COUNT(*) FROM anforderung')" = 40 ] && ok "Beispieldaten" || fehler "Beispieldaten"

TOKEN=$(c "$U/bearbeiten.php" | grep -o 'name="csrf" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"//')
c -o /dev/null --data-urlencode "text==Testeintrag Kellerlichtschacht" -d "csrf=$TOKEN&abschnitt_id=4&prioritaet=muss&status=neu&speichern=1" "$U/bearbeiten.php"
[ "$(db "SELECT kennung FROM anforderung WHERE text LIKE '%Kellerlichtschacht'")" = EL-10 ] && ok "Anlegen mit neuer ID" || fehler "Anlegen"
c "$U/export.php" | grep -q "'=Testeintrag" && ok "CSV ohne Formeln" || fehler "CSV-Export"
[ "$(curl -s -o /dev/null -w '%{http_code}' -d "alle_faellig=1" "$U/einstellungen.php")" = 400 ] && ok "CSRF-Schutz" || fehler "CSRF-Schutz"

c -o /dev/null -d "csrf=$TOKEN&aktion=komplett" "$U/sicherung.php"
ls "$T"/app/backups/komplett_*.zip >/dev/null 2>&1 && ok "Komplettsicherung" || fehler "Komplettsicherung"
c -o /dev/null -d "csrf=$TOKEN&beispiele_loeschen=1" "$U/einstellungen.php"
[ "$(db 'SELECT COUNT(*) FROM anforderung')" = 1 ] && ok "Beispiele löschen" || fehler "Beispiele löschen"
# Der JIT-Hinweis kommt von Xdebug, nicht vom Programm
grep -v 'JIT is incompatible' "$T/log" | grep -qiE 'warning|fatal|deprecated' && fehler "PHP-Meldungen im Protokoll"
echo "Alle Tests bestanden."
