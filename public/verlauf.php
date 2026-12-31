<?php
/* Die letzten Änderungen über alle Anforderungen */
require __DIR__ . '/../src/bootstrap.php';
kopf('Verlauf', 'verlauf');
$liste = letzte_aenderungen(200);
?>
<h1>Letzte Änderungen</h1>
<?php if (!$liste): ?><p>Bisher wurde noch nichts geändert.</p><?php else: ?>
<table class="liste verlauf">
  <thead><tr><th>Zeitpunkt</th><th>Wer</th><th>ID</th><th>Feld</th><th>Vorher</th><th>Nachher</th></tr></thead>
  <tbody>
  <?php foreach ($liste as $v): ?>
    <tr>
      <td class="klein"><?= h(datum($v['zeitpunkt'])) ?></td>
      <td class="klein"><?= h($v['benutzer']) ?></td>
      <td class="id"><a href="bearbeiten.php?id=<?= (int)$v['anforderung_id'] ?>"><?= h($v['kennung']) ?></a></td>
      <td><?= h(FELD_NAMEN[$v['feld']] ?? $v['feld']) ?></td>
      <td class="alt"><?= nl2br(h(mb_strimwidth((string)$v['alt'], 0, 160, ' …'))) ?></td>
      <td><?= nl2br(h(mb_strimwidth((string)$v['neu'], 0, 160, ' …'))) ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
<?php endif;
fuss();
