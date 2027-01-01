<?php /* Master data. Variables come from public/master_data.php */ ?>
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
  <?php foreach ($adressaten as $r): ?>
  <div class="zeile">
    <form method="post" class="teil"><?= versteckt('adressat', 'speichern', ['id' => $r['id']]) ?>
      <input type="text" name="name" value="<?= h($r['name']) ?>" required>
      <button class="klein-knopf">Speichern</button>
    </form>
    <form method="post" class="inline" onsubmit="return confirm('Alle Zuordnungen übertragen und „<?= h($r['name']) ?>“ löschen?')">
      <?= versteckt('adressat', 'zusammenfuehren', ['id' => $r['id']]) ?>
      <select name="nach" required><option value="">–</option>
        <?php foreach ($adressaten as $z): if ($z['id'] === $r['id']) continue; ?><option value="<?= (int)$z['id'] ?>"><?= h($z['name']) ?></option><?php endforeach; ?>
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
