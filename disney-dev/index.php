<?php
// ============================================
// index.php — Login & Sign Up Page
// ============================================
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
requireGuest(); // Redirect to dashboard if already logged in

$msg = $_GET['msg'] ?? '';
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>disney.dev — Where Magic Meets Code</title>
  <meta name="description" content="disney.dev — A magical developer portal. Login or create your account.">
  <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>✨</text></svg>">
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<!-- Starfield -->
<div class="stars-bg" aria-hidden="true"></div>

<!-- ── Navbar ── -->
<nav class="navbar" role="navigation" aria-label="Main navigation">
  <a href="index.php" class="nav-logo" aria-label="disney.dev home">disney.dev</a>

  <div class="nav-actions">
    <!-- Music Link -->
    <a
      id="musicBtn"
      class="music-btn"
      href="https://open.spotify.com/playlist/37i9dQZF1DX1BzILRveYHb"
      target="_blank"
      rel="noopener noreferrer"
      aria-label="Open Disney Music Playlist"
      title="Disney Music ♪"
    >
      <span class="note">🎵</span>
      <span>Disney Music</span>
    </a>

    <!-- Theme Toggle -->
    <button
      id="themeToggle"
      class="theme-toggle"
      aria-label="Toggle light/dark mode"
      title="Toggle theme"
    >
      <span class="icon sun" aria-hidden="true">☀️</span>
      <span class="icon moon" aria-hidden="true">🌙</span>
    </button>
  </div>
</nav>

<!-- ── Main Content ── -->
<main class="page-wrapper">
  <div class="auth-container">

    <!-- Logo & Animated Title -->
    <div class="auth-header">
      <span class="magic-icon" aria-hidden="true">✨</span>
      <h1 class="animated-title">disney.dev</h1>
      <p class="auth-subtitle">Where Magic Meets Code</p>
    </div>

    <!-- Auth Card -->
    <div class="auth-card" role="main">

      <?php if ($msg === 'logged_out'): ?>
      <div class="alert alert-success show" role="alert">✨ You have been signed out. See you soon!</div>
      <?php elseif ($msg === 'login_required'): ?>
      <div class="alert alert-error show" role="alert">✦ Please sign in to continue.</div>
      <?php endif; ?>

      <!-- Tabs -->
      <div class="auth-tabs" role="tablist" aria-label="Authentication options">
        <button class="auth-tab active" role="tab" aria-selected="true"  data-panel="loginPanel"    id="tab-login">Sign In</button>
        <button class="auth-tab"        role="tab" aria-selected="false" data-panel="registerPanel" id="tab-register">Create Account</button>
      </div>

      <!-- ── Login Panel ── -->
      <div class="form-panel active" id="loginPanel" role="tabpanel" aria-labelledby="tab-login">
        <div id="loginAlert" class="alert" role="alert" aria-live="polite"></div>

        <form id="loginForm" novalidate>
          <div class="form-group">
            <label class="form-label" for="login_user">Username or Email</label>
            <div class="input-wrapper">
              <span class="input-icon" aria-hidden="true">✦</span>
              <input
                type="text"
                id="login_user"
                name="login"
                class="form-input"
                placeholder="Enter your username or email"
                autocomplete="username"
                required
              >
              <div class="input-glow" aria-hidden="true"></div>
            </div>
          </div>

          <div class="form-group">
            <label class="form-label" for="login_pass">Password</label>
            <div class="input-wrapper">
              <span class="input-icon" aria-hidden="true">🔒</span>
              <input
                type="password"
                id="login_pass"
                name="password"
                class="form-input"
                placeholder="Enter your password"
                autocomplete="current-password"
                required
              >
              <button type="button" class="pwd-toggle" aria-label="Toggle password visibility">👁️</button>
              <div class="input-glow" aria-hidden="true"></div>
            </div>
          </div>

          <div class="form-row">
            <label class="checkbox-wrap">
              <input type="checkbox" name="remember"> Remember me
            </label>
            <a href="#" class="forgot-link">Forgot password?</a>
          </div>

          <button type="submit" class="btn-magic">
            <div class="sparkles" aria-hidden="true">
              <span></span><span></span><span></span>
            </div>
            ✨ Sign In
          </button>

          <div class="divider"><span>or</span></div>
          <p style="text-align:center;font-size:0.85rem;color:var(--text-muted)">
            New to disney.dev?
            <a href="#" class="forgot-link" onclick="document.querySelector('[data-panel=registerPanel]').click();return false;">
              Create an account →
            </a>
          </p>
        </form>
      </div>

      <!-- ── Register Panel ── -->
      <div class="form-panel" id="registerPanel" role="tabpanel" aria-labelledby="tab-register">
        <div id="registerAlert" class="alert" role="alert" aria-live="polite"></div>

        <form id="registerForm" novalidate>
          <div class="form-group">
            <label class="form-label" for="reg_name">Full Name</label>
            <div class="input-wrapper">
              <span class="input-icon" aria-hidden="true">👤</span>
              <input
                type="text"
                id="reg_name"
                name="full_name"
                class="form-input"
                placeholder="Your full name (optional)"
                autocomplete="name"
              >
              <div class="input-glow" aria-hidden="true"></div>
            </div>
          </div>

          <div class="form-group">
            <label class="form-label" for="reg_username">Username <span style="color:var(--rose)">*</span></label>
            <div class="input-wrapper">
              <span class="input-icon" aria-hidden="true">✦</span>
              <input
                type="text"
                id="reg_username"
                name="username"
                class="form-input"
                placeholder="Choose a unique username"
                autocomplete="username"
                required
                minlength="3"
                maxlength="50"
                pattern="[a-zA-Z0-9_]+"
              >
              <div class="input-glow" aria-hidden="true"></div>
            </div>
          </div>

          <div class="form-group">
            <label class="form-label" for="reg_email">Email Address <span style="color:var(--rose)">*</span></label>
            <div class="input-wrapper">
              <span class="input-icon" aria-hidden="true">📧</span>
              <input
                type="email"
                id="reg_email"
                name="email"
                class="form-input"
                placeholder="your@email.com"
                autocomplete="email"
                required
              >
              <div class="input-glow" aria-hidden="true"></div>
            </div>
          </div>

          <div class="form-group">
            <label class="form-label" for="reg_password">Password <span style="color:var(--rose)">*</span></label>
            <div class="input-wrapper">
              <span class="input-icon" aria-hidden="true">🔒</span>
              <input
                type="password"
                id="reg_password"
                name="password"
                class="form-input"
                placeholder="Min 8 chars, 1 uppercase, 1 number"
                autocomplete="new-password"
                required
                minlength="8"
              >
              <button type="button" class="pwd-toggle" aria-label="Toggle password visibility">👁️</button>
              <div class="input-glow" aria-hidden="true"></div>
            </div>
            <div class="pwd-strength"><div id="pwdStrengthBar" class="pwd-strength-bar"></div></div>
            <p id="pwdHint" class="pwd-hint" aria-live="polite"></p>
          </div>

          <div class="form-group">
            <label class="form-label" for="reg_confirm">Confirm Password <span style="color:var(--rose)">*</span></label>
            <div class="input-wrapper">
              <span class="input-icon" aria-hidden="true">🔑</span>
              <input
                type="password"
                id="reg_confirm"
                name="confirm_password"
                class="form-input"
                placeholder="Repeat your password"
                autocomplete="new-password"
                required
              >
              <button type="button" class="pwd-toggle" aria-label="Toggle password visibility">👁️</button>
              <div class="input-glow" aria-hidden="true"></div>
            </div>
          </div>

          <button type="submit" class="btn-magic" style="margin-top:0.5rem">
            <div class="sparkles" aria-hidden="true">
              <span></span><span></span><span></span>
            </div>
            🌟 Create Account
          </button>

          <p style="text-align:center;font-size:0.78rem;color:var(--text-muted);margin-top:1rem;line-height:1.6">
            By creating an account you agree to our
            <a href="#" class="forgot-link">Terms of Service</a> and
            <a href="#" class="forgot-link">Privacy Policy</a>.
          </p>
        </form>
      </div>

    </div><!-- /auth-card -->

    <p style="text-align:center;margin-top:1.5rem;font-size:0.8rem;color:var(--text-muted);font-family:'Cinzel',serif;letter-spacing:2px">
      ✦ &nbsp;WHERE MAGIC MEETS CODE&nbsp; ✦
    </p>

  </div>
</main>

<script src="assets/js/main.js"></script>
</body>
</html>