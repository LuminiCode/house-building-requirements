<?php
/*
 * Protection against forged forms (CSRF) and the optional login.
 */
declare(strict_types=1);

/* Secret token of this session */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

/* Hidden field, required in every POST form */
function csrf_feld(): string
{
    return '<input type="hidden" name="csrf" value="' . h(csrf_token()) . '">';
}

/* Call this first whenever a page handles a POST request */
function csrf_pruefen(): void
{
    if (!hash_equals(csrf_token(), (string)($_POST['csrf'] ?? ''))) {
        http_response_code(400);
        exit('Ungültiges Formular-Token. Bitte Seite neu laden.');
    }
}

/* The login is active as soon as config.php contains users */
function login_aktiv(): bool
{
    return count(cfg('benutzer', [])) > 0;
}

/* Send visitors without login to the login page */
function login_pruefen(): void
{
    if (login_aktiv() && empty($_SESSION['benutzer'])) {
        weiterleiten('login.php');
    }
}

/* Name for the change history: logged-in user or the selected editor */
function aktueller_benutzer(): string
{
    if (login_aktiv()) {
        return (string)($_SESSION['benutzer'] ?? '');
    }
    return (string)($_COOKIE['bearbeiter'] ?? '');
}
