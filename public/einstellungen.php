<?php
/* Einstellungen: Prüfintervall und "Alle auf fällig setzen" */
require __DIR__ . '/../src/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_pruefen();
    if (isset($_POST['beispiele_loeschen'])) {
        meldung(beispiele_loeschen() . ' Beispiel-Anforderungen gelöscht. Vorher wurde eine Sicherung angelegt.');
    } elseif (isset($_POST['alle_faellig'])) {
        alle_faellig_setzen();
        meldung('Alle Anforderungen sind jetzt „Prüfung fällig“. Datum und Bearbeiter der letzten Prüfung bleiben erhalten.');
    } elseif (isset(PRUEF_INTERVALLE[$_POST['intervall'] ?? ''])) {
        einstellung_setzen('pruef_intervall', $_POST['intervall']);
        meldung('Prüfintervall gespeichert: Eine Prüfung ist nach ' . PRUEF_INTERVALLE[$_POST['intervall']][0] . ' wieder fällig.');
    }
    weiterleiten('einstellungen.php');
}

$intervall = pruef_intervall();
$stichtag = einstellung('pruef_stichtag');
$stat = statistik();
kopf('Einstellungen', 'einstellungen');
?>
<h1>Einstellungen</h1>

<div class="karten">
  <form method="post" class="karte">
    <?= csrf_feld() ?>
    <h2>Prüfintervall</h2>
    <p>Nach dieser Zeit ist eine geprüfte Anforderung wieder „Prüfung fällig“. Die Änderung gilt sofort für alle Anforderungen.</p>
    <div class="zeile">
      <label for="intervall">Prüfung fällig nach</label>
      <select name="intervall" id="intervall">
        <?php foreach (PRUEF_INTERVALLE as $k => [$text]): ?>
          <option value="<?= h($k) ?>" <?= $k === $intervall ? 'selected' : '' ?>><?= h($text) ?></option>
        <?php endforeach; ?>
      </select>
      <button type="submit" name="intervall_setzen">Speichern</button>
    </div>
  </form>

  <form method="post" class="karte"
        onsubmit="return confirm('Alle Anforderungen auf „Prüfung fällig“ setzen?\nDatum und Bearbeiter der letzten Prüfung bleiben erhalten.')">
    <?= csrf_feld() ?>
    <h2>Alle auf fällig setzen</h2>
    <p>Setzt sofort alle Anforderungen auf „Prüfung fällig“, z. B. vor einer Besprechung mit dem Architekten.
       Datum und Bearbeiter der letzten Prüfung bleiben erhalten. Was danach geprüft wird, ist wieder aktuell.</p>
    <p>Aktuell fällig: <b><?= (int)$stat['faellig'] ?></b> Anforderungen ·
       <a href="index.php?pruefung=faellig&amp;sort=geprueft">anzeigen</a>
       <?php if ($stichtag): ?><br>Zuletzt alle auf fällig gesetzt: <?= h(datum($stichtag)) ?> <?= h((string)einstellung('pruef_stichtag_von', '')) ?><?php endif; ?></p>
    <button type="submit" name="alle_faellig" class="warn">Alle jetzt auf fällig setzen</button>
  </form>

  <?php if ($anzahl = beispiele_anzahl()): ?>
  <form method="post" class="karte" onsubmit="return confirm('Alle unveränderten Beispiel-Anforderungen löschen?')">
    <?= csrf_feld() ?>
    <h2>Beispieldaten entfernen</h2>
    <p>Löscht die <?= $anzahl ?> mitgelieferten Beispiele, damit du mit einer leeren Liste starten kannst.
       Beispiele, die du bearbeitet oder geprüft hast, bleiben erhalten. Vorher wird automatisch gesichert.</p>
    <button type="submit" name="beispiele_loeschen" class="warn">Beispiele löschen</button>
  </form>
  <?php endif; ?>
</div>
<?php fuss();
