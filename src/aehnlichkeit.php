<?php
/*
 * Dublettenprüfung
 * ----------------
 *  - Füllwörter und typische Verben ("vorsehen", "installieren" ...) werden
 *    ignoriert -> weniger Fehlalarme.
 *  - Einfache Wortstamm-Bildung und Synonyme ("PV" = "Photovoltaik")
 *    -> echte Dubletten werden eher erkannt.
 * Die Listen unten können frei erweitert werden.
 */
declare(strict_types=1);

const STOPPWOERTER = [
    'der', 'die', 'das', 'den', 'dem', 'des', 'ein', 'eine', 'einen', 'einem', 'einer', 'eines',
    'und', 'oder', 'für', 'mit', 'von', 'vom', 'im', 'in', 'am', 'an', 'auf', 'aus', 'zum', 'zur', 'zu',
    'bei', 'als', 'auch', 'nach', 'über', 'unter', 'vor', 'bzw', 'ggf', 'etc', 'sowie', 'z', 'b', 'ca',
    'ist', 'sind', 'soll', 'sollen', 'sollte', 'muss', 'werden', 'wird', 'kann', 'nicht', 'noch', 'eher',
    'um', 'ob', 'es', 'wie', 'so', 'je', 'pro', 'bis', 'oben', 'unten', 'möglichst', 'mehrere', 'evtl',
    // typische Verben in Anforderungen, die nichts über den Inhalt aussagen
    'vorsehen', 'vorgesehen', 'einplanen', 'planen', 'installieren', 'einbauen', 'ausstatten', 'ausführen',
    'berücksichtigen', 'gestalten', 'vorbereiten', 'verlegen', 'umsetzen', 'herstellen', 'machen',
];

const SYNONYME = [
    'pv' => 'photovoltaik', 'solaranlag' => 'photovoltaik', 'solar' => 'photovoltaik',
    'wc' => 'toilett', 'klo' => 'toilett',
    'lan' => 'netzwerk', 'ethernet' => 'netzwerk',
    'wallbox' => 'ladestation', 'ladevorrichtung' => 'ladestation',
    'kfz' => 'auto', 'pkw' => 'auto',
];

function wortstamm(string $w): string
{
    if (mb_strlen($w) > 5) {
        foreach (['ungen', 'ung', 'en', 'er', 'es', 'e', 'n', 's'] as $endung) {
            if (str_ends_with($w, $endung) && mb_strlen($w) - mb_strlen($endung) >= 4) {
                return mb_substr($w, 0, mb_strlen($w) - mb_strlen($endung));
            }
        }
    }
    return $w;
}

function wortmenge(string $text): array
{
    $text = mb_strtolower($text);
    $teile = preg_split('/[^\p{L}\p{N}]+/u', $text, -1, PREG_SPLIT_NO_EMPTY);
    $menge = [];
    foreach ($teile as $w) {
        if (in_array($w, STOPPWOERTER, true) || mb_strlen($w) < 2) continue;
        $s = wortstamm($w);
        $s = SYNONYME[$s] ?? SYNONYME[$w] ?? $s;
        $menge[$s] = true;
    }
    return $menge;
}

/* Jaccard-Koeffizient: Schnittmenge / Vereinigung der Wortstämme */
function text_aehnlichkeit(string $a, string $b): float
{
    $A = wortmenge($a);
    $B = wortmenge($b);
    if (!$A || !$B) return 0.0;
    $schnitt = count(array_intersect_key($A, $B));
    return $schnitt / (count($A) + count($B) - $schnitt);
}

/* Liefert die ähnlichsten (nicht gelöschten) Anforderungen */
function finde_aehnliche(string $text, ?int $ausschluss_id = null, ?float $schwelle = null, int $max = 5): array
{
    $schwelle ??= (float)cfg('vorschlag_schwelle', 0.3);
    $treffer = [];
    foreach (db()->query('SELECT id, kennung, text FROM anforderung WHERE geloescht = 0') as $z) {
        if ($ausschluss_id && (int)$z['id'] === $ausschluss_id) continue;
        $s = text_aehnlichkeit($text, $z['text']);
        if ($s >= $schwelle) {
            $treffer[] = $z + ['wert' => round($s, 2)];
        }
    }
    usort($treffer, fn($x, $y) => $y['wert'] <=> $x['wert']);
    return array_slice($treffer, 0, $max);
}
