<?php
ob_start();
// ============================================
// api/character.php — AI Story Generator
// Calls Claude API to get Disney character stories
// ============================================

require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    jsonResponse(false, 'Unauthorized', [], 401);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Method not allowed', [], 405);
}

$input     = json_decode(file_get_contents('php://input'), true) ?? [];
$character = sanitize($input['character'] ?? '');
$film      = sanitize($input['film'] ?? '');

if (empty($character)) {
    jsonResponse(false, 'Character name is required.', [], 422);
}

// ── Anthropic API Key ──
// Get a free key at: https://console.anthropic.com
define('ANTHROPIC_API_KEY', 'YOUR_API_KEY_HERE');

if (ANTHROPIC_API_KEY === 'YOUR_API_KEY_HERE') {
    // Return a built-in story if no API key is configured
    $builtIn = getBuiltInStory($character);
    jsonResponse(true, 'Story loaded.', ['story' => $builtIn, 'source' => 'built-in']);
}

// ── Build prompt ──
$prompt = "You are a magical Disney storyteller. Tell me the enchanting story of {$character}" .
          ($film ? " from {$film}" : "") .
          ". Include: their origin, personality, magical moments, challenges they faced, and what makes them a beloved Disney character. " .
          "Write in a warm, vivid, storytelling style — about 180-220 words. Start with their name in a poetic way. No bullet points, pure narrative.";

// ── Call Claude API ──
$payload = json_encode([
    'model'      => 'claude-sonnet-4-20250514',
    'max_tokens' => 400,
    'messages'   => [
        ['role' => 'user', 'content' => $prompt]
    ]
]);

$ch = curl_init('https://api.anthropic.com/v1/messages');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => $payload,
    CURLOPT_HTTPHEADER     => [
        'Content-Type: application/json',
        'x-api-key: ' . ANTHROPIC_API_KEY,
        'anthropic-version: 2023-06-01',
    ],
    CURLOPT_TIMEOUT        => 30,
    CURLOPT_SSL_VERIFYPEER => true,
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlErr  = curl_error($ch);
curl_close($ch);

if ($curlErr) {
    jsonResponse(false, 'Could not connect to AI service: ' . $curlErr, [], 503);
}

$data = json_decode($response, true);

if ($httpCode !== 200 || empty($data['content'][0]['text'])) {
    $errMsg = $data['error']['message'] ?? 'AI service error.';
    jsonResponse(false, $errMsg, [], 500);
}

$story = $data['content'][0]['text'];
logActivity($_SESSION['user_id'], "viewed_character:{$character}");

jsonResponse(true, 'Story generated.', [
    'story'     => $story,
    'character' => $character,
    'source'    => 'claude-ai',
]);

// ── Built-in fallback stories (no API key needed) ──
function getBuiltInStory(string $name): string {
    $stories = [
        'Mickey Mouse'    => "Mickey Mouse — the heart and soul of Disney magic — was born on November 18, 1928, in the groundbreaking short film *Steamboat Willie*. With his cheerful red shorts, white gloves, and iconic round ears, Mickey became the world's most beloved mouse almost overnight.\n\nFull of optimism and mischief, Mickey faces every obstacle with a grin that never fades. Whether steering a steamboat, conducting a symphony, or outsmarting the world's greatest villains, his courage is matched only by his kindness. He is fiercely loyal to Minnie, Goofy, Donald, and Pluto — a friend who shows up, always.\n\nMickey's magic lies not in any wand or spell but in his boundless belief that anything is possible. He represents Walt Disney's own spirit: the dreamer who turned a simple sketch into an empire of wonder. Decades have passed, yet Mickey remains timeless — a reminder that joy, imagination, and a little bit of hope can change the world. ✨",

        'Cinderella'      => "Cinderella — gentle yet unyielding — lived in shadows cast by cruelty, yet never let bitterness dim the light in her eyes. Orphaned young and forced into servitude by a cold stepmother and jealous stepsisters, she found solace in the company of mice, birds, and a garden full of dreams.\n\nHer story is not simply one of a glass slipper and a prince. It is the story of a soul who chose grace over resentment, day after impossible day. When her Fairy Godmother transformed rags into starlight and a pumpkin into a golden carriage, it felt less like magic and more like destiny honouring patience.\n\nAt the stroke of midnight she fled, leaving behind one perfect slipper — a breadcrumb of fate. And when the prince searched the kingdom, it was not just a shoe he sought, but the woman whose spirit had dazzled an entire ballroom. Cinderella's enduring magic? The quiet, radical belief that *kindness is a kind of courage*, and that dreams — stubborn, shining dreams — are worth every hardship. 👑",

        'Simba'           => "Simba — born under a blazing African sun to King Mufasa and Queen Sarabi — was destined to rule the Pride Lands. As a cub he was fearless, curious, and a little too bold, sneaking into elephant graveyards and dreaming of the day he would stand in his father's golden light.\n\nThen came the darkness. A roar. A stampede. And a silence that broke the world.\n\nConvinced he was responsible for his father's death — a lie planted by his treacherous uncle Scar — Simba ran. He grew up far from home with Timon and Pumbaa, learning to live by 'Hakuna Matata' and burying his grief beneath laughter.\n\nBut destiny has long roots. The spirit of Mufasa called him home through stars and whispers: *Remember who you are.* Simba returned — not the cub who fled in shame but a lion who had learned that true courage is facing what frightens you most. He reclaimed his throne, restored the land, and proved that a king's greatest strength is the love he carries. 🦁",

        'Elsa'            => "Elsa was born with a gift the world was not ready to understand — the power to create ice and snow from her very fingertips. Beautiful and dangerous in equal measure, her magic grew with every secret she kept and every door she locked between herself and the world she loved.\n\nFor years she hid — from Arendelle, from her sister Anna, and most painfully from herself. Then came coronation day, and everything shattered in a blaze of ice and fear. She fled to the North Mountain and, in one extraordinary moment of release, built a palace of pure crystal and sang the words she had never been allowed to speak: *Let it go.*\n\nBut freedom found alone is still lonely. It was Anna — stubborn, warm, impossibly loving Anna — who climbed the mountain and showed Elsa that love is not a force to be feared but the very thing that makes magic safe. Elsa's story is a poem about acceptance: the moment you stop fighting your own nature is the moment it becomes a gift. ❄️",

        'Moana'           => "Moana Waialiki — daughter of the chief of Motunui — felt the ocean call her name before she could even walk. The waves reached for her like old friends, and she reached back, barefoot on the sand, certain that something wondrous waited beyond the reef.\n\nHer people were voyagers once — fearless navigators who read stars like pages of a book. But for generations they had stayed close to shore, the sea whispered to be dangerous. Moana could not explain why that felt like a lie.\n\nWhen blight crept across the island and the fish disappeared, Moana answered the ocean's call. She sailed alone into the open sea, found the demigod Maui — arrogant, funny, and secretly heartbroken — and together they journeyed to restore the heart of Te Fiti.\n\nMoana's magic is in her certainty. Not the certainty that she knows all the answers, but the certainty that she must ask the questions — that she must sail. She is the wayfinder, the chief's daughter, the ocean's chosen. She is *Moana*. 🌊",

        'Aladdin'         => "Aladdin lived on the rooftops and alleyways of Agrabah — a street rat with a quick smile, faster hands, and a heart full of impossible longing. He stole bread to survive but always shared it with those who had less. The city called him worthless. He called himself a diamond in the rough.\n\nThen a magical lamp changed everything, releasing the most powerful — and most lonely — Genie ever imprisoned. Three wishes. Aladdin used the first to become Prince Ali of Ababwa, certain that a princess could only love a prince.\n\nBut Jasmine did not love Prince Ali. She loved the real boy she had met in the marketplace — the one who looked at the stars and dreamed aloud. Aladdin's greatest journey was not escaping the Cave of Wonders or outwitting Jafar. It was learning that who he truly was had always been enough.\n\nHis final wish? Freeing the Genie. Because real treasure is not gold — it is choosing kindness when you could choose power. 🧞",

        'default'         => "In the magical world of Disney, every character carries a story that transcends time — woven from courage, love, laughter, and just enough magic to make the impossible feel inevitable.\n\nThis beloved character stepped into the hearts of millions not through perfection but through honesty: the willingness to feel afraid, to fail, to stand back up. Every obstacle they faced reflected something universal in us — our own fears, our own longing to belong, our own quiet hope that the story ends in light.\n\nDisney's greatest gift has always been this: it takes the most human of emotions and wraps them in wonder, so that a child watching a screen and an adult remembering their childhood feel exactly the same thing at exactly the same moment.\n\nAnd so the story lives on — in theme parks and living rooms, in the hum of a familiar song, in the moment a child grabs your hand and says *tell me again*. That is the real magic. Not the fairy dust or the enchanted mirrors, but the stories that remind us who we want to be. ✨",
    ];

    return $stories[$name] ?? $stories['default'];
}
