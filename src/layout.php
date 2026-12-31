<?php
/* Gemeinsamer Seitenrahmen (Kopf mit Navigation, Fuß) */
declare(strict_types=1);

function kopf(string $titel, string $aktiv = ''): void
{
    $nav = [
        'liste'      => ['index.php', 'Liste'],
        'neu'        => ['bearbeiten.php', '+ Neue Anforderung'],
        'verlauf'    => ['verlauf.php', 'Verlauf'],
        'stammdaten' => ['stammdaten.php', 'Stammdaten'],
        'sicherung'  => ['sicherung.php', 'Sicherung'],
        'einstellungen' => ['einstellungen.php', 'Einstellungen'],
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
      <form method="post" action="bearbeiter.php" class="bearbeiter">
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

/* Kleine Helfer für Formularfelder */
function auswahl(string $name, array $optionen, $gewaehlt, string $leer = '', string $extra = ''): string
{
    $html = '<select name="' . h($name) . '" id="' . h($name) . '" ' . $extra . '>';
    if ($leer !== '') $html .= '<option value="">' . h($leer) . '</option>';
    foreach ($optionen as $wert => $text) {
        $sel = ((string)$wert === (string)$gewaehlt) ? ' selected' : '';
        $html .= '<option value="' . h((string)$wert) . '"' . $sel . '>' . h((string)$text) . '</option>';
    }
    return $html . '</select>';
}

function datum(?string $s): string
{
    return $s ? date('d.m.Y H:i', strtotime($s)) : '';
}
