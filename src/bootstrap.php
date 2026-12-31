<?php
/*
 * Zentraler Einstieg: lädt Konfiguration, startet Sitzung,
 * öffnet die Datenbank und stellt Hilfsfunktionen bereit.
 * Jede Seite in public/ bindet nur diese Datei ein.
 */
declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__));
define('APP_VERSION', '1.2.0');

// Eigene Einstellungen aus config.php, sonst die mitgelieferten Standardwerte
$GLOBALS['CONFIG'] = require APP_ROOT . (is_file(APP_ROOT . '/config.php') ? '/config.php' : '/config.beispiel.php');
date_default_timezone_set(cfg('zeitzone', 'Europe/Berlin'));

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/repo.php';
require_once __DIR__ . '/aehnlichkeit.php';
require_once __DIR__ . '/backup.php';
require_once __DIR__ . '/layout.php';

if (PHP_SAPI !== 'cli') {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: same-origin');
    session_name('anforderungen');
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS'])]);
    session_start();
    if (!defined('OHNE_LOGIN')) {
        login_pruefen();
    }
}

/* ---------- Konfiguration ---------- */
function cfg(string $key, $default = null)
{
    return $GLOBALS['CONFIG'][$key] ?? $default;
}

/* ---------- Ausgabe ---------- */
function h(?string $s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function weiterleiten(string $ziel): void
{
    header('Location: ' . $ziel);
    exit;
}

function meldung(string $text, string $art = 'ok'): void
{
    $_SESSION['meldungen'][] = ['text' => $text, 'art' => $art];
}

function meldungen_holen(): array
{
    $m = $_SESSION['meldungen'] ?? [];
    unset($_SESSION['meldungen']);
    return $m;
}

/* ---------- Schutz gegen gefälschte Formulare (CSRF) ---------- */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_feld(): string
{
    return '<input type="hidden" name="csrf" value="' . h(csrf_token()) . '">';
}

function csrf_pruefen(): void
{
    if (!hash_equals(csrf_token(), (string)($_POST['csrf'] ?? ''))) {
        http_response_code(400);
        exit('Ungültiges Formular-Token. Bitte Seite neu laden.');
    }
}

/* ---------- Anmeldung / Bearbeiter ---------- */
function login_aktiv(): bool
{
    return count(cfg('benutzer', [])) > 0;
}

function login_pruefen(): void
{
    if (login_aktiv() && empty($_SESSION['benutzer'])) {
        weiterleiten('login.php');
    }
}

function aktueller_benutzer(): string
{
    if (login_aktiv()) {
        return (string)($_SESSION['benutzer'] ?? '');
    }
    return (string)($_COOKIE['bearbeiter'] ?? '');
}
