<?php
/*
 * Remembers the filtered list (in the session) for "back to list"
 * and for previous/next on the edit page.
 */
declare(strict_types=1);

/* Link to the list with the last filter. $anker jumps to that requirement. */
function liste_url(?int $anker = null): string
{
    $q = $_SESSION['liste_filter'] ?? '';
    return 'index.php' . ($q !== '' ? '?' . $q : '?alle=1') . ($anker ? '#a-' . $anker : '');
}

/* Position and neighbours of a requirement in the filtered list */
function liste_nachbarn(int $id): array
{
    $ids = $_SESSION['liste_ids'] ?? [];
    $pos = array_search($id, $ids, true);
    if ($pos === false) return ['pos' => null, 'anzahl' => count($ids), 'vor' => null, 'nach' => null];
    return [
        'pos'    => $pos + 1,
        'anzahl' => count($ids),
        'vor'    => $ids[$pos - 1] ?? null,
        'nach'   => $ids[$pos + 1] ?? null,
    ];
}
