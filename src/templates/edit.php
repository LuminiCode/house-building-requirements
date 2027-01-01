<?php /* Form for one requirement. Variables come from public/edit.php */ ?>
<div class="kopfzeile">
  <h1><?= h($titel) ?></h1>
  <?php if ($alt): ?>
    <span class="klein">angelegt <?= h(datum($alt['erstellt_am'])) ?> <?= h($alt['erstellt_von']) ?> ·
      geändert <?= h(datum($alt['geaendert_am'])) ?> <?= h($alt['geaendert_von']) ?></span>
    <span class="pruef-info <?= $alt['faellig'] ? 'faellig' : 'ok' ?>">
      <?= $alt['geprueft_am'] ? 'Geprüft ' . h(datum($alt['geprueft_am'])) . ' ' . h($alt['geprueft_von']) : 'Noch nie geprüft' ?>
      <?= $alt['faellig'] ? ' · Prüfung fällig' : '' ?>
    </span>
  <?php endif; ?>
</div>

<nav class="blaettern" aria-label="Zwischen gefilterten Anforderungen blättern">
  <a class="knopf leise" href="<?= h(liste_url($id)) ?>" data-nav>◀◀ Zur Liste</a>
  <?php if ($nb && $nb['pos']): ?>
    <a class="knopf zweit <?= $nb['vor'] ? '' : 'aus' ?>" id="nav-vor" data-nav
       href="<?= $nb['vor'] ? 'edit.php?id=' . $nb['vor'] : '#' ?>" title="Vorherige (Pfeil links)">◀ Vorherige</a>
    <span class="position"><?= $nb['pos'] ?> von <?= $nb['anzahl'] ?></span>
    <a class="knopf zweit <?= $nb['nach'] ? '' : 'aus' ?>" id="nav-nach" data-nav
       href="<?= $nb['nach'] ? 'edit.php?id=' . $nb['nach'] : '#' ?>" title="Nächste (Pfeil rechts)">Nächste ▶</a>
    <span class="klein">aus der gefilterten Übersicht · Pfeiltasten ← → zum Blättern (außerhalb von Eingabefeldern)</span>
  <?php elseif ($alt): ?>
    <span class="klein">Diese Anforderung ist nicht in der aktuell gefilterten Liste.</span>
  <?php endif; ?>
</nav>

<?php foreach ($fehler as $e): ?><div class="meldung fehler"><?= h($e) ?></div><?php endforeach; ?>

<form method="post" class="maske" id="maske" data-id="<?= (int)$id ?>">
  <?= csrf_feld() ?>

  <?php if ($dubletten): ?>
    <div class="meldung warnung">
      <b>Mögliche Dublette gefunden:</b>
      <ul>
        <?php foreach ($dubletten as $t): ?>
          <li><a href="edit.php?id=<?= (int)$t['id'] ?>" target="_blank"><?= h($t['kennung']) ?></a>
            (<?= round($t['wert'] * 100) ?> %): <?= h($t['text']) ?></li>
        <?php endforeach; ?>
      </ul>
      <label class="haken"><input type="checkbox" name="dublette_ok" value="1"> Trotzdem als eigenständige Anforderung speichern</label>
    </div>
  <?php endif; ?>

  <div class="raster">
    <label>ID
      <input type="text" value="<?= h($alt['kennung'] ?? 'automatisch') ?>" disabled>
    </label>
    <label>Abschnitt *
      <select name="abschnitt_id" id="abschnitt_id" required data-alt="<?= (int)($alt['abschnitt_id'] ?? 0) ?>">
        <option value="">– wählen –</option>
        <?php foreach ($abschnitte as $a): ?>
          <option value="<?= (int)$a['id'] ?>" data-vorschlag="<?= h($vorschlaege[$a['id']] ?? '') ?>"
            <?= (string)$a['id'] === (string)$d['abschnitt_id'] ? 'selected' : '' ?>><?= h($a['name']) ?> (<?= h($a['kuerzel']) ?>)</option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>Priorität *
      <select name="prioritaet" required>
        <option value="">– wählen –</option>
        <?php foreach ($prios as $p): ?>
          <option value="<?= h($p['name']) ?>" <?= $p['name'] === $d['prioritaet'] ? 'selected' : '' ?>><?= h($p['name']) ?> – <?= h($p['bedeutung']) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>Erfüllt
      <?= auswahl('status', $stati, $d['status']) ?>
    </label>
  </div>

  <?php if ($alt): ?>
    <label class="haken" id="kennung_neu_box" data-passt="<?= $kennungPasst ? '1' : '0' ?>" <?= $kennungPasst ? 'hidden' : '' ?>>
      <input type="checkbox" name="kennung_neu" value="1"> Neue ID mit dem Kürzel des Abschnitts vergeben
      (sonst bleibt <?= h($alt['kennung']) ?> erhalten)
    </label>
  <?php endif; ?>

  <label>Anforderung *
    <textarea name="text" id="text" rows="3" required><?= h($d['text']) ?></textarea>
  </label>
  <div id="aehnliche" class="aehnliche" hidden></div>

  <fieldset>
    <legend>Adressat</legend>
    <div class="adressaten">
      <?php foreach ($alleAdressaten as $n): ?>
        <label class="haken"><input type="checkbox" name="adressaten[]" value="<?= h($n) ?>"
          <?= in_array($n, $d['adressat_liste'] ?? [], true) ? 'checked' : '' ?>> <?= h($n) ?></label>
      <?php endforeach; ?>
    </div>
    <input type="text" name="adressat_weitere" placeholder="Weitere Adressaten (kommagetrennt, werden neu angelegt)">
  </fieldset>

  <div class="haken-reihe">
    <label class="haken"><input type="checkbox" name="keller" value="1" <?= !empty($d['keller']) ? 'checked' : '' ?>> Anforderung für Keller</label>
    <label class="haken"><input type="checkbox" name="besprechen" value="1" <?= !empty($d['besprechen']) ? 'checked' : '' ?>> Muss noch besprochen werden</label>
    <?php if ($alt): ?>
      <label class="haken"><input type="checkbox" name="geloescht" value="1" <?= !empty($d['geloescht']) ? 'checked' : '' ?>> Zum Löschen</label>
    <?php endif; ?>
  </div>

  <label>Anmerkung Bauherren
    <textarea name="anmerkung_bauherr" rows="4"><?= h($d['anmerkung_bauherr']) ?></textarea>
  </label>
  <label>Anmerkung Architekt
    <textarea name="anmerkung_architekt" rows="3"><?= h($d['anmerkung_architekt']) ?></textarea>
  </label>

  <div class="knoepfe">
    <button type="submit" name="speichern">Speichern</button>
    <?php if ($alt): ?>
      <button type="submit" name="geprueft" class="pruef-knopf" title="Änderungen speichern und Prüfzeitpunkt setzen">✓ Geprüft</button>
      <?php if ($nb && $nb['nach']): ?>
        <button type="submit" name="geprueft_weiter" class="pruef-knopf" title="Speichern, als geprüft markieren und zur nächsten Anforderung">✓ Geprüft &amp; weiter ▶</button>
        <button type="submit" name="weiter" class="zweit">Speichern &amp; weiter ▶</button>
      <?php endif; ?>
      <button type="submit" name="zurueck_liste" class="zweit">Speichern &amp; zur Liste</button>
    <?php else: ?>
      <button type="submit" name="und_neu" class="zweit">Speichern &amp; nächste erfassen</button>
    <?php endif; ?>
    <a class="knopf leise" href="<?= h(liste_url($id)) ?>" data-nav>Abbrechen</a>
    <?php if ($alt && $alt['geloescht']): ?>
      <button type="submit" name="endgueltig_loeschen" class="gefahr"
        onclick="return confirm('Anforderung <?= h($alt['kennung']) ?> endgültig löschen? Dies kann nur über eine Sicherung rückgängig gemacht werden.')">Endgültig löschen</button>
    <?php endif; ?>
  </div>
</form>

<?php if ($alt): ?>
  <h2>Änderungsverlauf</h2>
  <?php if (!$verlauf): ?><p class="klein">Noch keine Änderungen.</p><?php else: ?>
  <table class="liste verlauf">
    <thead><tr><th>Zeitpunkt</th><th>Wer</th><th>Feld</th><th>Vorher</th><th>Nachher</th></tr></thead>
    <tbody>
    <?php foreach ($verlauf as $v): ?>
      <tr>
        <td class="klein"><?= h(datum($v['zeitpunkt'])) ?></td>
        <td class="klein"><?= h($v['benutzer']) ?></td>
        <td><?= h(FELD_NAMEN[$v['feld']] ?? $v['feld']) ?></td>
        <td class="alt"><?= nl2br(h($v['alt'])) ?></td>
        <td><?= nl2br(h($v['neu'])) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>
<?php endif; ?>
