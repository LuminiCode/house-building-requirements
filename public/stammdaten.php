<?php
/* Pflege der Auswahllisten: Abschnitte, Prioritäten, Status, Adressaten */
require __DIR__ . '/../src/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_pruefen();
    $pdo = db();
    $t = $_POST['tabelle'] ?? '';
    $a = $_POST['aktion'] ?? '';
    try {
        tagessicherung_wenn_noetig();
        switch ("$t/$a") {
            case 'abschnitt/neu':
                $kz = strtoupper(trim($_POST['kuerzel']));
                if (!preg_match('/^[A-Z]{1,4}$/', $kz)) throw new RuntimeException('Kürzel: 1–4 Großbuchstaben, z. B. „GA“.');
                $pdo->prepare('INSERT INTO abschnitt (name, kuerzel, sortierung) VALUES (?, ?, ?)')
                    ->execute([trim($_POST['name']), $kz, (int)$_POST['sortierung']]);
                break;
            case 'abschnitt/speichern':
                $kz = strtoupper(trim($_POST['kuerzel']));
                if (!preg_match('/^[A-Z]{1,4}$/', $kz)) throw new RuntimeException('Kürzel: 1–4 Großbuchstaben.');
                $pdo->prepare('UPDATE abschnitt SET name = ?, kuerzel = ?, sortierung = ? WHERE id = ?')
                    ->execute([trim($_POST['name']), $kz, (int)$_POST['sortierung'], (int)$_POST['id']]);
                break;
            case 'abschnitt/loeschen':
                $pdo->prepare('DELETE FROM abschnitt WHERE id = ? AND NOT EXISTS (SELECT 1 FROM anforderung WHERE abschnitt_id = abschnitt.id)')
                    ->execute([(int)$_POST['id']]);
                break;

            case 'prioritaet/neu':
                $pdo->prepare('INSERT INTO prioritaet (name, bedeutung, sortierung) VALUES (?, ?, ?)')
                    ->execute([trim($_POST['name']), trim($_POST['bedeutung']), (int)$_POST['sortierung']]);
                break;
            case 'prioritaet/speichern':  // Umbenennen wirkt dank ON UPDATE CASCADE auf alle Anforderungen
                $pdo->prepare('UPDATE prioritaet SET name = ?, bedeutung = ?, sortierung = ? WHERE name = ?')
                    ->execute([trim($_POST['name']), trim($_POST['bedeutung']), (int)$_POST['sortierung'], $_POST['alt']]);
                break;
            case 'prioritaet/loeschen':
                $pdo->prepare('DELETE FROM prioritaet WHERE name = ? AND NOT EXISTS (SELECT 1 FROM anforderung WHERE prioritaet = prioritaet.name)')
                    ->execute([$_POST['alt']]);
                break;

            case 'status/neu':
                $pdo->prepare('INSERT INTO status (name, sortierung) VALUES (?, ?)')->execute([trim($_POST['name']), (int)$_POST['sortierung']]);
                break;
            case 'status/speichern':
                $pdo->prepare('UPDATE status SET name = ?, sortierung = ? WHERE name = ?')
                    ->execute([trim($_POST['name']), (int)$_POST['sortierung'], $_POST['alt']]);
                break;
            case 'status/loeschen':
                $pdo->prepare('DELETE FROM status WHERE name = ? AND NOT EXISTS (SELECT 1 FROM anforderung WHERE status = status.name)')
                    ->execute([$_POST['alt']]);
                break;

            case 'adressat/neu':
                $pdo->prepare('INSERT INTO adressat (name) VALUES (?)')->execute([trim($_POST['name'])]);
                break;
            case 'adressat/speichern':
                $pdo->prepare('UPDATE adressat SET name = ? WHERE id = ?')->execute([trim($_POST['name']), (int)$_POST['id']]);
                break;
            case 'adressat/zusammenfuehren':  // Adressat A in B überführen, A löschen
                $von = (int)$_POST['id'];
                $nach = (int)$_POST['nach'];
                if ($von && $nach && $von !== $nach) {
                    $pdo->beginTransaction();
                    $pdo->prepare('INSERT OR IGNORE INTO anforderung_adressat (anforderung_id, adressat_id)
                                   SELECT anforderung_id, ? FROM anforderung_adressat WHERE adressat_id = ?')->execute([$nach, $von]);
                    $pdo->prepare('DELETE FROM adressat WHERE id = ?')->execute([$von]);
                    $pdo->commit();
                }
                break;
            case 'adressat/loeschen':
                $pdo->prepare('DELETE FROM adressat WHERE id = ? AND NOT EXISTS (SELECT 1 FROM anforderung_adressat WHERE adressat_id = adressat.id)')
                    ->execute([(int)$_POST['id']]);
                break;
            default:
                throw new RuntimeException('Unbekannte Aktion.');
        }
        meldung('Gespeichert.');
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        meldung(str_contains($e->getMessage(), 'UNIQUE') ? 'Name oder Kürzel ist bereits vergeben.' : 'Datenbankfehler: ' . $e->getMessage(), 'fehler');
    } catch (Throwable $e) {
        meldung($e->getMessage(), 'fehler');
    }
    weiterleiten('stammdaten.php#' . $t);
}

function loesch_knopf(string $tabelle, string $feld, string $wert, int $anzahl): string
{
    if ($anzahl > 0) return '<span class="klein" title="Wird noch verwendet">' . $anzahl . '× verwendet</span>';
    return '<form method="post" class="inline">' . csrf_feld()
        . '<input type="hidden" name="tabelle" value="' . $tabelle . '"><input type="hidden" name="aktion" value="loeschen">'
        . '<input type="hidden" name="' . $feld . '" value="' . h($wert) . '"><button class="klein-knopf gefahr">Löschen</button></form>';
}

$adr = adressaten();
function versteckt(string $tabelle, string $aktion, array $extra = []): string
{
    $h = csrf_feld() . '<input type="hidden" name="tabelle" value="' . $tabelle . '"><input type="hidden" name="aktion" value="' . $aktion . '">';
    foreach ($extra as $k => $v) $h .= '<input type="hidden" name="' . $k . '" value="' . h((string)$v) . '">';
    return $h;
}
kopf('Stammdaten', 'stammdaten');
?>
<h1>Stammdaten</h1>
<p class="klein">Einträge lassen sich nur löschen, wenn keine Anforderung sie mehr verwendet. Umbenennen wirkt sofort auf alle Anforderungen.</p>

<h2 id="abschnitt">Abschnitte</h2>
<p class="klein">Das Kürzel bestimmt die ID neuer Anforderungen (z. B. IA → IA-10). Bestehende IDs ändern sich beim Umbenennen nicht.</p>
<div class="stamm g-abschnitt">
  <div class="kopf-zeile"><span>Sort.</span><span>Kürzel</span><span>Name</span><span></span><span></span></div>
  <?php foreach (abschnitte() as $r): ?>
  <div class="zeile">
    <form method="post" class="teil"><?= versteckt('abschnitt', 'speichern', ['id' => $r['id']]) ?>
      <input type="number" name="sortierung" value="<?= (int)$r['sortierung'] ?>">
      <input type="text" name="kuerzel" value="<?= h($r['kuerzel']) ?>" maxlength="4" required>
      <input type="text" name="name" value="<?= h($r['name']) ?>" required>
      <button class="klein-knopf">Speichern</button>
    </form>
    <?= loesch_knopf('abschnitt', 'id', (string)$r['id'], (int)$r['anzahl']) ?>
  </div>
  <?php endforeach; ?>
  <div class="zeile neu">
    <form method="post" class="teil"><?= versteckt('abschnitt', 'neu') ?>
      <input type="number" name="sortierung" value="99">
      <input type="text" name="kuerzel" placeholder="XX" maxlength="4" required>
      <input type="text" name="name" placeholder="Neuer Abschnitt" required>
      <button class="klein-knopf">Hinzufügen</button>
    </form><span></span>
  </div>
</div>

<h2 id="adressat">Adressaten</h2>
<div class="stamm g-adressat">
  <div class="kopf-zeile"><span>Name</span><span></span><span>Zusammenführen in …</span><span></span></div>
  <?php foreach ($adr as $r): ?>
  <div class="zeile">
    <form method="post" class="teil"><?= versteckt('adressat', 'speichern', ['id' => $r['id']]) ?>
      <input type="text" name="name" value="<?= h($r['name']) ?>" required>
      <button class="klein-knopf">Speichern</button>
    </form>
    <form method="post" class="inline" onsubmit="return confirm('Alle Zuordnungen übertragen und „<?= h($r['name']) ?>“ löschen?')">
      <?= versteckt('adressat', 'zusammenfuehren', ['id' => $r['id']]) ?>
      <select name="nach" required><option value="">–</option>
        <?php foreach ($adr as $z): if ($z['id'] === $r['id']) continue; ?><option value="<?= (int)$z['id'] ?>"><?= h($z['name']) ?></option><?php endforeach; ?>
      </select>
      <button class="klein-knopf">Zusammenführen</button>
    </form>
    <?= loesch_knopf('adressat', 'id', (string)$r['id'], (int)$r['anzahl']) ?>
  </div>
  <?php endforeach; ?>
  <div class="zeile neu">
    <form method="post" class="teil"><?= versteckt('adressat', 'neu') ?>
      <input type="text" name="name" placeholder="Neuer Adressat" required>
      <button class="klein-knopf">Hinzufügen</button>
    </form><span></span><span></span>
  </div>
</div>

<div class="zweispaltig">
<div>
<h2 id="prioritaet">Prioritäten</h2>
<div class="stamm g-prio">
  <div class="kopf-zeile"><span>Sort.</span><span>Name</span><span>Bedeutung</span><span></span><span></span></div>
  <?php foreach (prioritaeten() as $r): ?>
  <div class="zeile">
    <form method="post" class="teil"><?= versteckt('prioritaet', 'speichern', ['alt' => $r['name']]) ?>
      <input type="number" name="sortierung" value="<?= (int)$r['sortierung'] ?>">
      <input type="text" name="name" value="<?= h($r['name']) ?>" required>
      <input type="text" name="bedeutung" value="<?= h($r['bedeutung']) ?>">
      <button class="klein-knopf">Speichern</button>
    </form>
    <?= loesch_knopf('prioritaet', 'alt', $r['name'], (int)$r['anzahl']) ?>
  </div>
  <?php endforeach; ?>
  <div class="zeile neu">
    <form method="post" class="teil"><?= versteckt('prioritaet', 'neu') ?>
      <input type="number" name="sortierung" value="9">
      <input type="text" name="name" placeholder="Neu" required>
      <input type="text" name="bedeutung" placeholder="Bedeutung">
      <button class="klein-knopf">Hinzufügen</button>
    </form><span></span>
  </div>
</div>
</div>
<div>
<h2 id="status">Status „Erfüllt“</h2>
<div class="stamm g-status">
  <div class="kopf-zeile"><span>Sort.</span><span>Name</span><span></span><span></span></div>
  <?php foreach (status_liste() as $r): ?>
  <div class="zeile">
    <form method="post" class="teil"><?= versteckt('status', 'speichern', ['alt' => $r['name']]) ?>
      <input type="number" name="sortierung" value="<?= (int)$r['sortierung'] ?>">
      <input type="text" name="name" value="<?= h($r['name']) ?>" required>
      <button class="klein-knopf">Speichern</button>
    </form>
    <?= loesch_knopf('status', 'alt', $r['name'], (int)$r['anzahl']) ?>
  </div>
  <?php endforeach; ?>
  <div class="zeile neu">
    <form method="post" class="teil"><?= versteckt('status', 'neu') ?>
      <input type="number" name="sortierung" value="9">
      <input type="text" name="name" placeholder="Neu" required>
      <button class="klein-knopf">Hinzufügen</button>
    </form><span></span>
  </div>
</div>
</div>
</div>
<?php fuss();
