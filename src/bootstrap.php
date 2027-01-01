<?php
/*
 * Starting point of the application. Every page in public/ includes only
 * this file. It loads the configuration and all functions and starts the session.
 */
declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__));
define('APP_VERSION', '1.3.0');

// Own settings from config.php, otherwise the included defaults
$GLOBALS['CONFIG'] = require APP_ROOT . (is_file(APP_ROOT . '/config.php') ? '/config.php' : '/config.example.php');

// Basics
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/security.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/layout.php';

// Requirements
require_once __DIR__ . '/requirements_read.php';
require_once __DIR__ . '/requirements_save.php';
require_once __DIR__ . '/review.php';
require_once __DIR__ . '/history.php';
require_once __DIR__ . '/similarity.php';
require_once __DIR__ . '/list_navigation.php';

// Administration
require_once __DIR__ . '/master_data.php';
require_once __DIR__ . '/settings.php';
require_once __DIR__ . '/examples.php';
require_once __DIR__ . '/backup.php';

date_default_timezone_set(cfg('zeitzone', 'Europe/Berlin'));

// Only for browser requests, not for scripts on the command line
if (PHP_SAPI !== 'cli') {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: same-origin');
    session_name('anforderungen');
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS'])]);
    session_start();
    // login.php and logout.php define OHNE_LOGIN, all other pages require the login
    if (!defined('OHNE_LOGIN')) {
        login_pruefen();
    }
}
