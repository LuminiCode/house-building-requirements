<?php
/* Page frame: header with navigation, footer */
declare(strict_types=1);

/* Top of every page. $aktiv: key of the highlighted menu entry. Add new pages to $nav. */
function kopf(string $titel, string $aktiv = ''): void
{
    $nav = [
        'liste'      => ['index.php', 'Liste'],
        'neu'        => ['edit.php', '+ Neue Anforderung'],
        'verlauf'    => ['history.php', 'Verlauf'],
        'stammdaten' => ['master_data.php', 'Stammdaten'],
        'sicherung'  => ['backup.php', 'Sicherung'],
        'einstellungen' => ['settings.php', 'Einstellungen'],
    ];
    $benutzer = aktueller_benutzer();
    ?>
<!doctype html>
<html lang="de">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($titel) ?> – <?= h(cfg('titel')) ?></title>
<link rel="stylesheet" href="assets/style.css?v=<?= APP_VERSION ?>">
</head>
<body>
<header class="kopf">
  <a class="marke" href="index.php"><?= h(cfg('titel')) ?></a>
  <nav>
    <?php foreach ($nav as $k => [$url, $text]): ?>
      <a href="<?= $url ?>" class="<?= $k === $aktiv ? 'aktiv' : '' ?><?= $k === 'neu' ? ' hervor' : '' ?>"><?= h($text) ?></a>
    <?php endforeach; ?>
  </nav>
  <div class="benutzer">
    <?php if (login_aktiv()): ?>
      <?= h($benutzer) ?> · <a href="logout.php">Abmelden</a>
    <?php else: ?>
      <form method="post" action="set_editor.php" class="bearbeiter">
        <?= csrf_feld() ?>
        <label for="bearbeiter">Bearbeiter</label>
        <select id="bearbeiter" name="bearbeiter" onchange="this.form.submit()">
          <option value="">– wählen –</option>
          <?php foreach (cfg('bearbeiter_auswahl', []) as $n): ?>
            <option <?= $n === $benutzer ? 'selected' : '' ?>><?= h($n) ?></option>
          <?php endforeach; ?>
        </select>
      </form>
    <?php endif; ?>
  </div>
</header>
<main>
<?php foreach (meldungen_holen() as $m): ?>
  <div class="meldung <?= h($m['art']) ?>"><?= h($m['text']) ?></div>
<?php endforeach;
}

/* Bottom of every page */
function fuss(): void
{
    ?>
</main>
<footer class="fuss">Anforderungsliste <?= APP_VERSION ?> · PHP <?= PHP_VERSION ?> · SQLite <?= h(db()->query('select sqlite_version()')->fetchColumn()) ?></footer>
<script src="assets/app.js?v=<?= APP_VERSION ?>"></script>
</body>
</html>
<?php
}
