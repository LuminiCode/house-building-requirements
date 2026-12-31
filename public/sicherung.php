<?php
/* Sicherung erstellen, herunterladen, wiederherstellen */
require __DIR__ . '/../src/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_pruefen();
    try {
        $aktion = $_POST['aktion'] ?? '';
        if ($aktion === 'db') {
            $f = backup_db('db');
            meldung('Datenbank gesichert: ' . basename($f));
            if (!empty($_POST['herunterladen'])) weiterleiten('download.php?datei=' . urlencode(basename($f)));
        } elseif ($aktion === 'komplett') {
            $f = backup_komplett();
            meldung('Komplettsicherung erstellt: ' . basename($f));
            if (!empty($_POST['herunterladen'])) weiterleiten('download.php?datei=' . urlencode(basename($f)));
        } elseif ($aktion === 'loeschen') {
            $p = backup_pfad((string)$_POST['datei']);
            if ($p && unlink($p)) meldung('Sicherung gelöscht: ' . basename($p));
        } elseif ($aktion === 'wiederherstellen') {
            $p = backup_pfad((string)$_POST['datei']);
            if (!$p) throw new RuntimeException('Sicherung nicht gefunden.');
            $vorher = backup_wiederherstellen($p);
            meldung('Datenbank aus ' . basename($p) . ' wiederhergestellt. Der vorherige Stand liegt in ' . basename($vorher) . '.');
        } elseif ($aktion === 'hochladen') {
            $u = $_FILES['datei'] ?? null;
            if (!$u || $u['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('Bitte eine Datei auswählen.');
            $vorher = backup_wiederherstellen($u['tmp_name']);
            meldung('Datenbank aus „' . $u['name'] . '“ wiederhergestellt. Der vorherige Stand liegt in ' . basename($vorher) . '.');
        }
    } catch (Throwable $e) {
        meldung('Fehler: ' . $e->getMessage(), 'fehler');
    }
    weiterleiten('sicherung.php');
}

$liste = backups_liste();
$arten = ['db' => 'Datenbank (manuell)', 'auto' => 'Datenbank (automatisch)', 'komplett' => 'Komplett (Programm + Daten)',
          'vor-wiederherstellung' => 'Stand vor Wiederherstellung'];
kopf('Sicherung', 'sicherung');
?>
<h1>Sicherung</h1>

<div class="karten">
  <form method="post" class="karte">
    <?= csrf_feld() ?><input type="hidden" name="aktion" value="db">
    <h2>Datenbank sichern</h2>
    <p>Eine einzelne Datei mit allen Anforderungen, Stammdaten und dem Verlauf. Wird auch automatisch einmal täglich vor der ersten Änderung erstellt.</p>
    <label class="haken"><input type="checkbox" name="herunterladen" value="1" checked> direkt herunterladen</label>
    <button type="submit">Datenbank sichern</button>
  </form>
  <form method="post" class="karte">
    <?= csrf_feld() ?><input type="hidden" name="aktion" value="komplett">
    <h2>Komplettsicherung</h2>
    <p>ZIP-Datei mit dem gesamten Programm (inkl. deiner Änderungen am PHP-Code und der Konfiguration) und einer Kopie der Datenbank.</p>
    <label class="haken"><input type="checkbox" name="herunterladen" value="1" checked> direkt herunterladen</label>
    <button type="submit">Komplettsicherung erstellen</button>
  </form>
  <form method="post" enctype="multipart/form-data" class="karte"
        onsubmit="return confirm('Die aktuelle Datenbank wird ersetzt. Vorher wird automatisch eine Sicherung angelegt. Fortfahren?')">
    <?= csrf_feld() ?><input type="hidden" name="aktion" value="hochladen">
    <h2>Wiederherstellen aus Datei</h2>
    <p>Eine <code>.sqlite</code>-Sicherung oder eine Komplett-<code>.zip</code> hochladen. Es wird nur die Datenbank ersetzt, nicht der Programmcode.</p>
    <input type="file" name="datei" accept=".sqlite,.zip" required>
    <button type="submit" class="gefahr">Hochladen &amp; wiederherstellen</button>
  </form>
</div>

<h2>Vorhandene Sicherungen <span class="klein">(Ordner <code><?= h(backup_ordner()) ?></code>)</span></h2>
<?php if (!$liste): ?><p>Noch keine Sicherungen vorhanden.</p><?php else: ?>
<table class="liste">
  <thead><tr><th>Datei</th><th>Art</th><th>Erstellt</th><th>Größe</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($liste as $b): ?>
    <tr>
      <td><a href="download.php?datei=<?= h(urlencode($b['name'])) ?>"><?= h($b['name']) ?></a></td>
      <td class="klein"><?= h($arten[$b['art']] ?? $b['art']) ?></td>
      <td class="klein"><?= date('d.m.Y H:i', $b['zeit']) ?></td>
      <td class="klein"><?= groesse_lesbar($b['groesse']) ?></td>
      <td class="aktionen">
        <form method="post" onsubmit="return confirm('Datenbank aus <?= h($b['name']) ?> wiederherstellen? Der aktuelle Stand wird vorher gesichert.')">
          <?= csrf_feld() ?><input type="hidden" name="aktion" value="wiederherstellen"><input type="hidden" name="datei" value="<?= h($b['name']) ?>">
          <button class="klein-knopf">Wiederherstellen</button>
        </form>
        <form method="post" onsubmit="return confirm('Sicherung <?= h($b['name']) ?> löschen?')">
          <?= csrf_feld() ?><input type="hidden" name="aktion" value="loeschen"><input type="hidden" name="datei" value="<?= h($b['name']) ?>">
          <button class="klein-knopf gefahr">Löschen</button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
<?php endif; ?>
<p class="klein">Tipp: Sicherungen zusätzlich außerhalb des Raspberry Pi aufbewahren (z. B. auf dem NAS). Siehe <code>scripts/backup.sh</code> in der README.</p>
<?php fuss();
