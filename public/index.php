<?php
/* Übersicht: Suche, Filter, Liste aller Anforderungen */
require __DIR__ . '/../src/bootstrap.php';

// Filter merken: "Zurücksetzen" löscht ihn, ein Aufruf ohne Parameter stellt ihn wieder her
if (isset($_GET['reset'])) {
    unset($_SESSION['liste_filter'], $_SESSION['liste_ids']);
    weiterleiten('index.php?alle=1');
}
if (!$_GET && !empty($_SESSION['liste_filter'])) {
    weiterleiten('index.php?' . $_SESSION['liste_filter']);
}

$f = [
    'q'          => trim($_GET['q'] ?? ''),
    'abschnitt'  => $_GET['abschnitt'] ?? '',
    'prioritaet' => $_GET['prioritaet'] ?? '',
    'status'     => $_GET['status'] ?? '',
    'adressat'   => $_GET['adressat'] ?? '',
    'keller'     => !empty($_GET['keller']),
    'besprechen' => !empty($_GET['besprechen']),
    'geloescht'  => $_GET['geloescht'] ?? '',
    'pruefung'   => $_GET['pruefung'] ?? '',
    'sort'       => $_GET['sort'] ?? 'abschnitt',
];
$zeilen = anforderungen_suchen($f);
$_SESSION['liste_filter'] = http_build_query(array_filter($_GET, fn($v, $k) => $v !== '' && $k !== 'alle', ARRAY_FILTER_USE_BOTH));
$_SESSION['liste_ids'] = array_map('intval', array_column($zeilen, 'id'));
$stat = statistik();
$abschnitte = array_column(abschnitte(), 'name', 'id');
$prios = array_column(prioritaeten(), 'name', 'name');
$stati = array_column(status_liste(), 'name', 'name');
$adressaten = array_column(adressaten(), 'name', 'id');
$filterAktiv = array_filter(array_diff_key($f, ['sort' => 1])) ? true : false;
$intervall = pruef_intervall();

function link_mit(array $aenderung): string
{
    return 'index.php?' . http_build_query(array_filter(array_merge($_GET, $aenderung), fn($v) => $v !== '' && $v !== null));
}

kopf('Liste', 'liste');
?>
<section class="kacheln">
  <a class="kachel" href="index.php?status=alle"><b><?= (int)$stat['gesamt'] ?></b><span>Anforderungen</span></a>
  <a class="kachel" href="index.php?prioritaet=muss"><b><?= (int)$stat['muss'] ?></b><span>davon „muss“</span></a>
  <a class="kachel st-neu" href="index.php?status=neu"><b><?= (int)$stat['neu'] ?></b><span>neu</span></a>
  <a class="kachel st-offen" href="index.php?status=offen"><b><?= (int)$stat['offen'] ?></b><span>offen</span></a>
  <a class="kachel st-ja" href="index.php?status=ja"><b><?= (int)$stat['ja'] ?></b><span>erfüllt</span></a>
  <a class="kachel st-nein" href="index.php?status=nein"><b><?= (int)$stat['nein'] ?></b><span>nicht erfüllt</span></a>
  <a class="kachel besprechen" href="index.php?besprechen=1"><b><?= (int)$stat['besprechen'] ?></b><span>zu besprechen</span></a>
  <a class="kachel faellig" href="index.php?pruefung=faellig&amp;sort=geprueft"><b><?= (int)$stat['faellig'] ?></b><span>Prüfung fällig</span></a>
</section>

<form class="filter" method="get" action="index.php">
  <input type="search" name="q" value="<?= h($f['q']) ?>" placeholder="Suchen in ID, Text, Adressat, Anmerkungen …" autofocus>
  <?= auswahl('abschnitt', $abschnitte, $f['abschnitt'], 'Alle Abschnitte') ?>
  <?= auswahl('prioritaet', $prios, $f['prioritaet'], 'Alle Prioritäten') ?>
  <?= auswahl('status', ['alle' => 'Alle Status'] + $stati, $f['status'], 'Alle außer „nicht erfüllt“') ?>
  <?= auswahl('adressat', $adressaten, $f['adressat'], 'Alle Adressaten') ?>
  <label class="haken"><input type="checkbox" name="keller" value="1" <?= $f['keller'] ? 'checked' : '' ?>> Keller</label>
  <label class="haken"><input type="checkbox" name="besprechen" value="1" <?= $f['besprechen'] ? 'checked' : '' ?>> Zu besprechen</label>
  <?= auswahl('pruefung', PRUEF_FILTER, $f['pruefung'], 'Prüfung: alle') ?>
  <?= auswahl('geloescht', ['1' => 'inkl. „Zum Löschen“', 'nur' => 'nur „Zum Löschen“'], $f['geloescht'], 'ohne „Zum Löschen“') ?>
  <input type="hidden" name="sort" value="<?= h($f['sort']) ?>">
  <button type="submit">Filtern</button>
  <?php if ($filterAktiv): ?><a class="knopf leise" href="index.php?reset=1">Zurücksetzen</a><?php endif; ?>
</form>

<div class="leiste">
  <span><?= count($zeilen) ?> Treffer</span>
  <span class="rechts">
    <a href="<?= h('export.php?' . http_build_query($_GET)) ?>">Als CSV (Excel) exportieren</a> ·
    <a href="#" onclick="window.print();return false">Drucken</a>
  </span>
</div>

<table class="liste">
  <thead>
    <tr>
      <?php foreach (['kennung' => 'ID', 'abschnitt' => 'Abschnitt', '' => 'Anforderung', 'prioritaet' => 'Prio', 'status' => 'Erfüllt'] as $s => $t): ?>
        <th><?= $s ? '<a href="' . h(link_mit(['sort' => $s])) . '"' . ($f['sort'] === $s ? ' class="aktiv"' : '') . '>' . h($t) . '</a>' : h($t) ?></th>
      <?php endforeach; ?>
      <th>Adressat</th>
      <th title="Keller / Zu besprechen">Merker</th>
      <th><a href="<?= h(link_mit(['sort' => 'geaendert'])) ?>" <?= $f['sort'] === 'geaendert' ? 'class="aktiv"' : '' ?>>Geändert</a></th>
      <th><a href="<?= h(link_mit(['sort' => 'geprueft'])) ?>" <?= $f['sort'] === 'geprueft' ? 'class="aktiv"' : '' ?> title="Prüfung fällig: nie geprüft oder letzte Prüfung älter als <?= h(PRUEF_INTERVALLE[$intervall][0]) ?>">Geprüft</a></th>
    </tr>
  </thead>
  <tbody>
  <?php foreach ($zeilen as $z): ?>
    <tr id="a-<?= (int)$z['id'] ?>" class="<?= $z['geloescht'] ? 'geloescht' : '' ?>" data-href="bearbeiten.php?id=<?= (int)$z['id'] ?>">
      <td class="id"><a href="bearbeiten.php?id=<?= (int)$z['id'] ?>"><?= h($z['kennung']) ?></a></td>
      <td class="klein"><?= h($z['abschnitt']) ?></td>
      <td>
        <?= nl2br(h($z['text'])) ?>
        <?php if ($z['anmerkung_bauherr']): ?><div class="anm"><b>Bauherren:</b> <?= nl2br(h($z['anmerkung_bauherr'])) ?></div><?php endif; ?>
        <?php if ($z['anmerkung_architekt']): ?><div class="anm arch"><b>Architekt:</b> <?= nl2br(h($z['anmerkung_architekt'])) ?></div><?php endif; ?>
      </td>
      <td><span class="marke-prio p-<?= h($z['prioritaet']) ?>"><?= h($z['prioritaet']) ?></span></td>
      <td><span class="marke-st st-<?= h($z['status']) ?>"><?= h($z['status']) ?></span></td>
      <td class="klein"><?= h($z['adressaten']) ?></td>
      <td class="merker">
        <?= $z['keller'] ? '<span title="Anforderung für Keller">Keller</span>' : '' ?>
        <?= $z['besprechen'] ? '<span class="besprechen" title="Muss noch besprochen werden">Besprechen</span>' : '' ?>
        <?= $z['geloescht'] ? '<span class="loeschen">Löschen</span>' : '' ?>
      </td>
      <td class="klein"><?= h(datum($z['geaendert_am'])) ?><br><?= h($z['geaendert_von']) ?></td>
      <td class="pruef">
        <?php if ($z['geprueft_am']): ?>
          <span class="klein <?= $z['faellig'] ? 'faellig-text' : 'ok-text' ?>"><?= h(datum($z['geprueft_am'])) ?><br><?= h($z['geprueft_von']) ?><?= $z['faellig'] ? '<br>fällig' : '' ?></span>
        <?php else: ?>
          <span class="klein faellig-text">nie geprüft</span>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$zeilen): ?>
    <tr><td colspan="9" class="leer">Keine Anforderungen gefunden.</td></tr>
  <?php endif; ?>
  </tbody>
</table>
<?php fuss();
