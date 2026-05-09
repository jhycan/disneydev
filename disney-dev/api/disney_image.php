<?php
ob_start();
// ============================================
// api/disney_image.php
// Fetches character image from api.disneyapi.dev
// ============================================

require_once __DIR__ . '/../includes/auth.php';
header('Content-Type: application/json');

if (!isLoggedIn()) {
    jsonResponse(false, 'Unauthorized', [], 401);
}

$name = sanitize($_GET['name'] ?? '');
if (empty($name)) {
    jsonResponse(false, 'Character name required.', [], 422);
}

// ── Query Disney Community API ──
$query    = urlencode($name);
$url      = "https://api.disneyapi.dev/character?name={$query}&pageSize=1";

$ch = curl_init($url);
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT        => 8,
    CURLOPT_HTTPHEADER     => ['Accept: application/json'],
    CURLOPT_SSL_VERIFYPEER => true,
    CURLOPT_USERAGENT      => 'disney.dev/1.0',
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlErr  = curl_error($ch);
curl_close($ch);

if ($curlErr || $httpCode !== 200) {
    jsonResponse(false, 'Could not reach Disney API.', ['image' => null], 200);
}

$data = json_decode($response, true);

// The API returns { data: [ { imageUrl, name, films, ... } ] }
$characters = $data['data'] ?? [];

if (empty($characters)) {
    jsonResponse(true, 'No image found.', ['image' => null, 'films' => []]);
}

$char   = $characters[0];
$image  = $char['imageUrl'] ?? null;
$films  = $char['films']    ?? [];
$tvShows= $char['tvShows']  ?? [];
$allies = $char['allies']   ?? [];

jsonResponse(true, 'Character data fetched.', [
    'image'    => $image,
    'films'    => $films,
    'tv_shows' => $tvShows,
    'allies'   => $allies,
]);