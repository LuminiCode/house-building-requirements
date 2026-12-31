<?php
/* Anmeldung (nur aktiv, wenn in config.php Benutzer eingetragen sind) */
define('OHNE_LOGIN', true);
require __DIR__ . '/../src/bootstrap.php';
if (!login_aktiv()) weiterleiten('index.php');

$fehler = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_pruefen();
    $name = (string)($_POST['name'] ?? '');
    $hash = cfg('benutzer', [])[$name] ?? null;
    if ($hash && password_verify((string)($_POST['passwort'] ?? ''), $hash)) {
        session_regenerate_id(true);
        $_SESSION['benutzer'] = $name;
        weiterleiten('index.php');
    }
    $fehler = 'Name oder Passwort falsch.';
    sleep(1);
}
?>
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
