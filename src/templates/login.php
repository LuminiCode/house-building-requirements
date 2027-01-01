<?php /* Login page. Variables come from public/login.php */ ?>
<!doctype html>
<html lang="de"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Anmelden – <?= h(cfg('titel')) ?></title><link rel="stylesheet" href="assets/style.css"></head>
<body class="login">
<form method="post" class="maske login-box">
  <h1><?= h(cfg('titel')) ?></h1>
  <?php if ($fehler): ?><div class="meldung fehler"><?= h($fehler) ?></div><?php endif; ?>
  <?= csrf_feld() ?>
  <label>Name <?= auswahl('name', array_combine(array_keys(cfg('benutzer')), array_keys(cfg('benutzer'))), $_POST['name'] ?? '') ?></label>
  <label>Passwort <input type="password" name="passwort" required autofocus></label>
  <button type="submit">Anmelden</button>
</form>
</body></html>
