#!/bin/sh
# Quick test: PHP syntax and the most important steps, run on a temporary copy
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

for s in index edit history master_data backup settings export; do
  [ "$(c -o /dev/null -w '%{http_code}' "$U/$s.php")" = 200 ] && ok "Seite $s" || fehler "Seite $s"
done
[ "$(db 'SELECT COUNT(*) FROM anforderung')" = 40 ] && ok "Beispieldaten" || fehler "Beispieldaten"

TOKEN=$(c "$U/edit.php" | grep -o 'name="csrf" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"//')
c -o /dev/null --data-urlencode "text==Testeintrag Kellerlichtschacht" -d "csrf=$TOKEN&abschnitt_id=4&prioritaet=muss&status=neu&speichern=1" "$U/edit.php"
[ "$(db "SELECT kennung FROM anforderung WHERE text LIKE '%Kellerlichtschacht'")" = EL-10 ] && ok "Anlegen mit neuer ID" || fehler "Anlegen"
c "$U/export.php" | grep -q "'=Testeintrag" && ok "CSV ohne Formeln" || fehler "CSV-Export"
[ "$(curl -s -o /dev/null -w '%{http_code}' -d "alle_faellig=1" "$U/settings.php")" = 400 ] && ok "CSRF-Schutz" || fehler "CSRF-Schutz"

# Change a requirement, then check history, recipients and review
ID=$(db "SELECT id FROM anforderung WHERE kennung='EL-10'")
c -o /dev/null --data-urlencode "text=Testeintrag geändert" -d "csrf=$TOKEN&abschnitt_id=4&prioritaet=muss&status=neu&adressat_weitere=Testgewerk&geprueft=1&dublette_ok=1" "$U/edit.php?id=$ID"
[ "$(db "SELECT text FROM anforderung WHERE id=$ID")" = "Testeintrag geändert" ] && ok "Ändern" || fehler "Ändern"
[ "$(db "SELECT COUNT(*) FROM verlauf WHERE anforderung_id=$ID AND feld IN ('angelegt','text','adressaten','geprueft')")" = 4 ] && ok "Verlauf und Prüfung" || fehler "Verlauf und Prüfung"
c "$U/similar.php?id=0&text=Testeintrag+ge%C3%A4ndert" | grep -q EL-10 && ok "Ähnliche finden" || fehler "Ähnliche finden"
c -G --data-urlencode "q=TESTEINTRAG GEÄNDERT" "$U/index.php" | grep -q "EL-10" && ok "Suche mit Umlaut" || fehler "Suche mit Umlaut"

# Master data: create a section, a section in use must not be deleted
c -o /dev/null -d "csrf=$TOKEN&tabelle=abschnitt&aktion=neu&name=Testabschnitt&kuerzel=tx&sortierung=99" "$U/master_data.php"
c -o /dev/null -d "csrf=$TOKEN&tabelle=abschnitt&aktion=loeschen&id=4" "$U/master_data.php"
[ "$(db "SELECT COUNT(*) FROM abschnitt WHERE kuerzel='TX' OR id=4")" = 2 ] && ok "Stammdaten" || fehler "Stammdaten"

c -o /dev/null -d "csrf=$TOKEN&aktion=komplett" "$U/backup.php"
ls "$T"/app/backups/komplett_*.zip >/dev/null 2>&1 && ok "Komplettsicherung" || fehler "Komplettsicherung"
c -o /dev/null -d "csrf=$TOKEN&beispiele_loeschen=1" "$U/settings.php"
[ "$(db 'SELECT COUNT(*) FROM anforderung')" = 1 ] && ok "Beispiele löschen" || fehler "Beispiele löschen"
# Restore the full backup: the deleted examples must be back
ZIP=$(basename "$(ls "$T"/app/backups/komplett_*.zip | head -1)")
c -o /dev/null -d "csrf=$TOKEN&aktion=wiederherstellen&datei=$ZIP&bestaetigt=1" "$U/backup.php"
[ "$(db 'SELECT COUNT(*) FROM anforderung')" = 41 ] && ok "Wiederherstellen" || fehler "Wiederherstellen"

# Login: without password only the login page is reachable
HASH=$(php scripts/password.php geheim)
sed "s#'benutzer' => \[#'benutzer' => ['Test' => '$HASH',#" config.example.php > "$T/app/config.php"
[ "$(curl -s -o /dev/null -w '%{redirect_url}' "$U/index.php" | grep -c login.php)" = 1 ] && ok "Anmeldung nötig" || fehler "Anmeldung nötig"
TOKEN=$(c "$U/login.php" | grep -o 'name="csrf" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"//')
c -o /dev/null -d "csrf=$TOKEN&name=Test&passwort=geheim" "$U/login.php"
[ "$(c -o /dev/null -w '%{http_code}' "$U/settings.php")" = 200 ] && ok "Anmelden" || fehler "Anmelden"

# The JIT notice comes from Xdebug, not from this program
grep -v 'JIT is incompatible' "$T/log" | grep -qiE 'warning|fatal|deprecated' && fehler "PHP-Meldungen im Protokoll"
echo "Alle Tests bestanden."
