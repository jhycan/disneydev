<?php
ob_start();
// ============================================
// api/disney.php — Disney API Proxy
// Handles real disneyapi.dev response format:
// { _id, films, shortFilms, tvShows,
//   videoGames, parkAttractions, allies,
//   enemies, name, imageUrl, url }
// ============================================

require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    jsonResponse(false, 'Unauthorized', [], 401);
}

// ── GET: Fetch a page of characters from API ──
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $page  = max(1, (int)($_GET['page'] ?? 1));
    $limit = min(50, max(4, (int)($_GET['limit'] ?? 20)));

    $cacheKey = "disney_page_{$page}_{$limit}";
    if (!empty($_SESSION[$cacheKey])) {
        jsonResponse(true, 'Cached.', $_SESSION[$cacheKey]);
    }

    $url = "https://api.disneyapi.dev/character?page={$page}&pageSize={$limit}";
    $raw = disneyFetch($url);

    if (!$raw['ok']) {
        // Return local characters as fallback
        $local = require __DIR__ . '/../data/characters.php';
        jsonResponse(true, 'Local fallback.', [
            'characters' => formatLocalCharacters(array_slice($local, ($page-1)*$limit, $limit)),
            'totalPages' => ceil(count($local) / $limit),
            'count'      => count($local),
            'source'     => 'local',
        ]);
    }

    $data       = $raw['data'];
    $characters = normalizeCharacters($data['data'] ?? []);
    $info       = $data['info'] ?? [];

    $_SESSION[$cacheKey] = [
        'characters' => $characters,
        'totalPages' => $info['totalPages'] ?? 1,
        'count'      => $info['count']      ?? count($characters),
        'source'     => 'disneyapi.dev',
    ];

    jsonResponse(true, 'OK.', $_SESSION[$cacheKey]);
}

// ── POST: Fetch single character by name ──
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input     = json_decode(file_get_contents('php://input'), true) ?? [];
    $character = sanitize($input['character'] ?? '');

    if (empty($character)) {
        jsonResponse(false, 'Character name required.', [], 422);
    }

    $cacheKey = 'disney_char_' . md5(strtolower($character));
    if (!empty($_SESSION[$cacheKey])) {
        jsonResponse(true, 'Cached.', $_SESSION[$cacheKey]);
    }

    // Try exact name search
    $encoded = urlencode($character);
    $raw     = disneyFetch("https://api.disneyapi.dev/character?name={$encoded}");

    if ($raw['ok']) {
        $items = $raw['data']['data'] ?? [];
        // Handle single object vs array
        if (isset($items['_id'])) $items = [$items];

        if (!empty($items)) {
            // Pick best match
            $best   = findBestMatch($items, $character);
            $result = normalizeCharacter($best);
            $_SESSION[$cacheKey] = $result;
            jsonResponse(true, 'OK.', $result);
        }
    }

    // Try local data fallback
    $local  = require __DIR__ . '/../data/characters.php';
    $match  = null;
    foreach ($local as $c) {
        if (strtolower($c['name']) === strtolower($character)) { $match = $c; break; }
    }

    if ($match) {
        $result = formatLocalCharacter($match);
        $_SESSION[$cacheKey] = $result;
        jsonResponse(true, 'Local match.', $result);
    }

    // Generic fallback
    $fallback = [
        'id'               => 0,
        'name'             => $character,
        'imageUrl'         => '',
        'films'            => [],
        'shortFilms'       => [],
        'tvShows'          => [],
        'videoGames'       => [],
        'parkAttractions'  => [],
        'allies'           => [],
        'enemies'          => [],
        'url'              => '',
        'mediaLinks'       => [],
        'source'           => 'fallback',
    ];
    jsonResponse(true, 'Fallback.', $fallback);
}

jsonResponse(false, 'Method not allowed.', [], 405);

// ============================================================
// Helpers
// ============================================================

function disneyFetch(string $url): array {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 10,
        CURLOPT_HTTPHEADER     => ['Accept: application/json', 'User-Agent: disney.dev/2.0'],
        CURLOPT_SSL_VERIFYPEER => true,
    ]);
    $body = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err  = curl_error($ch);
    curl_close($ch);

    if ($err || $code !== 200 || empty($body)) {
        return ['ok' => false, 'data' => []];
    }

    $decoded = json_decode($body, true);
    return ['ok' => true, 'data' => $decoded ?? []];
}

/**
 * Normalize a single character from the disneyapi.dev format.
 * Input:  { _id, name, films, shortFilms, tvShows, videoGames,
 *           parkAttractions, allies, enemies, imageUrl, url }
 * Output: cleaned array with mediaLinks
 */
function normalizeCharacter(array $c): array {
    $films   = array_values(array_filter($c['films']   ?? []));
    $tv      = array_values(array_filter($c['tvShows'] ?? []));
    $games   = array_values(array_filter($c['videoGames'] ?? []));
    $parks   = array_values(array_filter($c['parkAttractions'] ?? []));
    $short   = array_values(array_filter($c['shortFilms'] ?? []));
    $allies  = array_values(array_filter($c['allies']  ?? []));
    $enemies = array_values(array_filter($c['enemies'] ?? []));

    // Build media links for all films + TV shows
    $allMedia = array_merge($films, $tv);
    $mediaLinks = array_map(fn($t) => [
        'title'       => $t,
        'type'        => in_array($t, $films) ? 'film' : 'tv',
        'disney_plus' => 'https://www.disneyplus.com/search/' . urlencode($t),
        'wikipedia'   => 'https://en.wikipedia.org/wiki/' . urlencode(str_replace(' ', '_', $t)),
        'google'      => 'https://www.google.com/search?q=' . urlencode($t . ' Disney'),
        'imdb'        => 'https://www.imdb.com/find?q=' . urlencode($t),
    ], array_slice($allMedia, 0, 10));

    return [
        'id'              => (int)($c['_id'] ?? 0),
        'name'            => $c['name'] ?? '',
        'imageUrl'        => $c['imageUrl'] ?? '',
        'films'           => $films,
        'shortFilms'      => $short,
        'tvShows'         => $tv,
        'videoGames'      => array_slice($games, 0, 8),
        'parkAttractions' => array_slice($parks, 0, 6),
        'allies'          => array_slice($allies,  0, 6),
        'enemies'         => array_slice($enemies, 0, 6),
        'url'             => $c['url'] ?? '',
        'mediaLinks'      => $mediaLinks,
        'source'          => 'disneyapi.dev',
    ];
}

function normalizeCharacters(array $items): array {
    if (isset($items['_id'])) $items = [$items];
    return array_map('normalizeCharacter', array_filter($items, fn($c) => !empty($c['name'])));
}

function findBestMatch(array $items, string $query): array {
    $lower = strtolower($query);
    foreach ($items as $item) {
        if (strtolower($item['name'] ?? '') === $lower) return $item;
    }
    return $items[0];
}

function formatLocalCharacter(array $c): array {
    $films  = $c['films']   ?? [];
    $tv     = $c['tvShows'] ?? [];
    $all    = array_merge($films, $tv);
    $links  = array_map(fn($t) => [
        'title'       => $t,
        'type'        => in_array($t, $films) ? 'film' : 'tv',
        'disney_plus' => 'https://www.disneyplus.com/search/' . urlencode($t),
        'wikipedia'   => 'https://en.wikipedia.org/wiki/' . urlencode(str_replace(' ', '_', $t)),
        'google'      => 'https://www.google.com/search?q=' . urlencode($t . ' Disney'),
        'imdb'        => 'https://www.imdb.com/find?q=' . urlencode($t),
    ], array_slice($all, 0, 10));

    return [
        'id'              => (int)($c['id'] ?? 0),
        'name'            => $c['name'],
        'imageUrl'        => $c['imageUrl'] ?? '',
        'films'           => $films,
        'shortFilms'      => [],
        'tvShows'         => $tv,
        'videoGames'      => $c['videoGames'] ?? [],
        'parkAttractions' => [],
        'allies'          => $c['allies']  ?? [],
        'enemies'         => $c['enemies'] ?? [],
        'url'             => "https://api.disneyapi.dev/character/{$c['id']}",
        'mediaLinks'      => $links,
        'source'          => 'local',
    ];
}

function formatLocalCharacters(array $chars): array {
    return array_map('formatLocalCharacter', $chars);
}