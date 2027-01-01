<?php
/*
 * Small helpers used everywhere: configuration, output, notices, form fields.
 */
declare(strict_types=1);

/* Read one value from config.php */
function cfg(string $key, $default = null)
{
    return $GLOBALS['CONFIG'][$key] ?? $default;
}

/* Escape text for HTML. Use it for every value printed in a page. */
function h(?string $s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/* Redirect the browser and stop */
function weiterleiten(string $ziel): void
{
    header('Location: ' . $ziel);
    exit;
}

/* Queue a notice for the next page. $art: 'ok' or 'fehler' (CSS class) */
function meldung(string $text, string $art = 'ok'): void
{
    $_SESSION['meldungen'][] = ['text' => $text, 'art' => $art];
}

/* Return the queued notices and clear the queue */
function meldungen_holen(): array
{
    $m = $_SESSION['meldungen'] ?? [];
    unset($_SESSION['meldungen']);
    return $m;
}

/* Build a <select> field. $optionen: value => label */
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

/* Format a database timestamp the German way */
function datum(?string $s): string
{
    return $s ? date('d.m.Y H:i', strtotime($s)) : '';
}

/* Format a file size for humans */
function groesse_lesbar(int $bytes): string
{
    if ($bytes < 1024) return $bytes . ' B';
    if ($bytes < 1048576) return number_format($bytes / 1024, 1, ',', '.') . ' KB';
    return number_format($bytes / 1048576, 1, ',', '.') . ' MB';
}
