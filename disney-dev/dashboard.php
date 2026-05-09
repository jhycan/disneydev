<?php
require_once __DIR__ . '/includes/auth.php';
requireLogin();
$user = getCurrentUser();
if (!$user) { logoutUser(); header('Location: index.php'); exit; }

$initial    = strtoupper(substr($user['full_name'] ?: $user['username'], 0, 1));
$greeting   = (function() {
    $h = (int) date('H');
    if ($h < 12) return 'Good Morning';
    if ($h < 17) return 'Good Afternoon';
    return 'Good Evening';
})();

$characters = require __DIR__ . '/data/characters.php';
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Characters — disney.dev</title>
  <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>✨</text></svg>">
  <link rel="stylesheet" href="assets/css/style.css">
  <link rel="stylesheet" href="assets/css/characters.css">
  <link rel="stylesheet" href="assets/css/search.css">
</head>
<body>
<div class="stars-bg" aria-hidden="true"></div>

<!-- Navbar -->
<nav class="navbar">
  <a href="dashboard.php" class="nav-logo">disney.dev</a>
  <div class="nav-actions">
    <a class="music-btn" href="https://open.spotify.com/playlist/37i9dQZF1DX1BzILRveYHb" target="_blank" rel="noopener noreferrer">
      <span class="note">🎵</span><span>Disney Music</span>
    </a>
    <button id="themeToggle" class="theme-toggle" aria-label="Toggle theme">
      <span class="icon sun">☀️</span><span class="icon moon">🌙</span>
    </button>
    <!-- Profile Link -->
    <a href="profile.php" class="profile-nav-btn" title="My Profile">
      <span class="profile-nav-dot" style="background:<?= htmlspecialchars($user['avatar_color']) ?>">
        <?= htmlspecialchars($initial) ?>
      </span>
      <span class="profile-nav-name"><?= htmlspecialchars($user['username']) ?></span>
    </a>
    <a href="api/logout.php" class="btn-logout">🚪</a>
  </div>
</nav>

<!-- Hero -->
<div class="char-hero">
  <div class="char-hero-inner">
    <div class="profile-pill">
      <div class="profile-dot" style="background:<?= htmlspecialchars($user['avatar_color']) ?>"><?= htmlspecialchars($initial) ?></div>
      <span><?= htmlspecialchars($greeting) ?>, <strong><?= htmlspecialchars($user['username']) ?></strong> ✨</span>
    </div>
    <h1 class="animated-title">Disney Characters</h1>
    <p class="char-hero-sub">✦ Click any character to reveal their magical story & movies ✦</p>
    <div class="hero-sparkles" aria-hidden="true">
      <?php for ($i = 0; $i < 14; $i++): ?>
        <span class="hs" style="--x:<?= rand(2,98) ?>%;--d:<?= rand(0,5) ?>s;--sz:<?= rand(6,18) ?>px"></span>
      <?php endfor; ?>
    </div>
  </div>
</div>

<!-- ══ Search Bar ══ -->
<div class="search-universe" id="searchUniverse">
  <div class="search-wrap">

    <!-- Main search field -->
    <div class="search-field" id="searchField">
      <span class="search-wand" aria-hidden="true">🔮</span>
      <input
        type="search"
        id="charSearch"
        class="search-input"
        placeholder="Search characters, films, TV shows…"
        autocomplete="off"
        spellcheck="false"
        aria-label="Search Disney characters"
      >
      <button class="search-clear" id="searchClear" aria-label="Clear search" tabindex="-1">✕</button>
      <div class="search-border-glow" aria-hidden="true"></div>
    </div>

    <!-- Filter pills -->
    <div class="filter-row" role="group" aria-label="Filter by category">
      <button class="filter-pill active" data-filter="all">✨ All</button>
      <button class="filter-pill" data-filter="film">🎬 Films</button>
      <button class="filter-pill" data-filter="tv">📺 TV Shows</button>
      <button class="filter-pill" data-filter="game">🎮 Games</button>
      <button class="filter-pill" data-filter="park">🏰 Parks</button>
    </div>

  </div>

  <!-- Results meta -->
  <div class="search-meta" id="searchMeta" aria-live="polite"></div>

  <!-- No results state -->
  <div class="search-empty" id="searchEmpty" hidden>
    <span class="search-empty-icon">🪄</span>
    <p class="search-empty-title">No magic found</p>
    <p class="search-empty-sub">Try a different spell — or clear the search</p>
    <button class="search-empty-btn" id="searchEmptyReset">✨ Show All Characters</button>
  </div>
</div>

<!-- Characters Grid -->
<main class="char-section">
  <div class="char-grid" id="charGrid">
    <?php foreach ($characters as $i => $char): ?>
    <button
      class="char-card"
      data-name="<?= htmlspecialchars($char['name']) ?>"
      data-film="<?= htmlspecialchars($char['film']) ?>"
      data-emoji="<?= htmlspecialchars($char['emoji']) ?>"
      data-color="<?= htmlspecialchars($char['color']) ?>"
      data-bg="<?= htmlspecialchars($char['bg']) ?>"
      data-films='<?= htmlspecialchars(json_encode($char['films'] ?? []), ENT_QUOTES) ?>'
      data-allies='<?= htmlspecialchars(json_encode($char['allies'] ?? []), ENT_QUOTES) ?>'
      data-enemies='<?= htmlspecialchars(json_encode($char['enemies'] ?? []), ENT_QUOTES) ?>'
      data-games='<?= htmlspecialchars(json_encode($char['videoGames'] ?? []), ENT_QUOTES) ?>'
      data-parks='<?= htmlspecialchars(json_encode($char['parkAttractions'] ?? []), ENT_QUOTES) ?>'
      data-tv='<?= htmlspecialchars(json_encode($char['tvShows'] ?? []), ENT_QUOTES) ?>'
      style="--ci:<?= $i ?>;--accent:<?= $char['color'] ?>;--cbg:<?= $char['bg'] ?>"
      aria-label="Learn about <?= htmlspecialchars($char['name']) ?>"
    >
      <div class="char-glow" aria-hidden="true"></div>
      <div class="char-img-wrap">
        <img class="char-img" alt="<?= htmlspecialchars($char['name']) ?>" loading="lazy">
        <div class="char-img-placeholder"><?= $char['emoji'] ?></div>
      </div>
      <div class="char-info">
        <p class="char-film"><?= htmlspecialchars($char['film']) ?></p>
        <div class="char-name">
          <?php foreach (mb_str_split($char['name']) as $li => $letter): ?>
            <span class="cl" style="--li:<?= $li ?>"><?= $letter === ' ' ? '&nbsp;' : htmlspecialchars($letter) ?></span>
          <?php endforeach; ?>
        </div>
      </div>
      <div class="char-shine" aria-hidden="true"></div>
    </button>
    <?php endforeach; ?>
  </div>
</main>

<footer class="char-footer">✦ &nbsp;disney.dev &nbsp;·&nbsp; Where Magic Meets Code &nbsp;·&nbsp; Powered by disneyapi.dev &nbsp; ✦</footer>

<!-- ══ Story Modal ══ -->
<div class="story-modal" id="storyModal" role="dialog" aria-modal="true" aria-labelledby="modalCharName">
  <div class="modal-backdrop" id="modalBackdrop"></div>
  <div class="modal-box" id="modalBox">
    <button class="modal-close" id="modalClose" aria-label="Close">✕</button>

    <!-- Hero image -->
    <div class="modal-hero" id="modalHero">
      <img class="modal-hero-img" id="modalHeroImg" alt="">
      <div class="modal-hero-overlay" aria-hidden="true"></div>
      <div class="modal-hero-placeholder" id="modalHeroPlaceholder"></div>
      <div class="modal-hero-title">
        <h2 class="modal-char-name" id="modalCharName"></h2>
        <p class="modal-char-film"  id="modalCharFilm"></p>
      </div>
    </div>

    <!-- Tabs -->
    <div class="modal-tabs" role="tablist">
      <button class="modal-tab active" id="tabStory" role="tab">✨ Story</button>
      <button class="modal-tab"        id="tabFilms" role="tab">🎬 Films</button>
      <button class="modal-tab"        id="tabInfo"  role="tab">⭐ Info</button>
    </div>

    <div class="modal-body">

      <!-- Story Panel -->
      <div class="modal-panel active" id="panelStory" role="tabpanel">
        <div id="modalLoading" class="modal-loading">
          <div class="magic-loader"><span></span><span></span><span></span><span></span><span></span></div>
          <p>Conjuring the story<span class="ellipsis">...</span></p>
        </div>
        <div id="modalStory" class="modal-story" style="display:none"></div>
        <div id="modalErr" class="modal-err">
          <span style="font-size:2rem">⚠️</span>
          <p id="modalErrMsg">Could not load story.</p>
          <button class="btn-retry" id="btnRetry">✨ Try Again</button>
        </div>
      </div>

      <!-- Films Panel -->
      <div class="modal-panel" id="panelFilms" role="tabpanel">
        <div id="filmsList"><p class="no-films">Loading<span class="ellipsis">...</span></p></div>
      </div>

      <!-- Info Panel -->
      <div class="modal-panel" id="panelInfo" role="tabpanel">
        <div class="char-chips">
          <h4>✅ Allies</h4>
          <div class="chip-list" id="alliesList"></div>
        </div>
        <div class="char-chips" style="margin-top:1.2rem">
          <h4>❌ Enemies</h4>
          <div class="chip-list" id="enemiesList"></div>
        </div>
        <div class="char-chips" style="margin-top:1.2rem">
          <h4>📺 TV Shows</h4>
          <div class="chip-list" id="tvList"></div>
        </div>
        <div class="char-chips" style="margin-top:1.2rem">
          <h4>🎮 Video Games</h4>
          <div class="chip-list" id="gamesList"></div>
        </div>
        <div class="char-chips" style="margin-top:1.2rem">
          <h4>🏰 Park Attractions</h4>
          <div class="chip-list" id="parksList"></div>
        </div>
        <p style="margin-top:1.5rem;font-size:0.72rem;color:var(--text-muted);font-family:'Cinzel',serif;letter-spacing:1px;text-align:center">
          Data from <a href="https://disneyapi.dev" target="_blank" rel="noopener" style="color:var(--magic-light)">disneyapi.dev</a>
        </p>
      </div>

    </div>

    <div class="modal-footer-bar">
      <span class="modal-badge" id="modalBadge">✦ disney.dev</span>
      <button class="btn-random" id="btnRandom">🎲 Random Character</button>
    </div>
  </div>
</div>

<script src="assets/js/main.js"></script>
<script src="assets/js/characters.js"></script>
<script src="assets/js/search.js"></script>
</body>
</html>