<?php
// ============================================
// profile.php — User Profile Page
// ============================================
require_once __DIR__ . '/includes/auth.php';
requireLogin();
$user = getCurrentUser();
if (!$user) { logoutUser(); header('Location: index.php'); exit; }

// ── Handle profile update via POST ──
$success = '';
$error   = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'update_profile') {
        $full_name = sanitize($_POST['full_name'] ?? '');
        $email     = sanitize($_POST['email']     ?? '');
        $color     = sanitize($_POST['avatar_color'] ?? '#FFD700');

        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please provide a valid email address.';
        } else {
            try {
                $pdo = getDBConnection();
                // Check email uniqueness (excluding self)
                $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
                $stmt->execute([$email, $user['id']]);
                if ($stmt->fetch()) {
                    $error = 'That email is already used by another account.';
                } else {
                    $pdo->prepare("UPDATE users SET full_name=?, email=?, avatar_color=? WHERE id=?")
                        ->execute([$full_name, $email, $color, $user['id']]);
                    $success = 'Profile updated successfully! ✨';
                    $user    = getCurrentUser(); // refresh
                }
            } catch (Exception $e) {
                $error = 'Update failed. Please try again.';
            }
        }
    }

    if ($action === 'change_password') {
        $current  = $_POST['current_password']  ?? '';
        $newPass  = $_POST['new_password']       ?? '';
        $confirm  = $_POST['confirm_password']   ?? '';

        if (empty($current) || empty($newPass) || empty($confirm)) {
            $error = 'Please fill in all password fields.';
        } elseif ($newPass !== $confirm) {
            $error = 'New passwords do not match.';
        } elseif (strlen($newPass) < 8) {
            $error = 'New password must be at least 8 characters.';
        } elseif (!preg_match('/[A-Z]/', $newPass) || !preg_match('/[0-9]/', $newPass)) {
            $error = 'Password must contain at least one uppercase letter and one number.';
        } else {
            try {
                $pdo  = getDBConnection();
                $stmt = $pdo->prepare("SELECT password FROM users WHERE id=?");
                $stmt->execute([$user['id']]);
                $row  = $stmt->fetch();
                if (!password_verify($current, $row['password'])) {
                    $error = 'Current password is incorrect.';
                } else {
                    $hash = password_hash($newPass, PASSWORD_BCRYPT, ['cost'=>12]);
                    $pdo->prepare("UPDATE users SET password=? WHERE id=?")->execute([$hash, $user['id']]);
                    $success = 'Password changed successfully! 🔒';
                    logActivity($user['id'], 'changed_password');
                }
            } catch (Exception $e) {
                $error = 'Password change failed. Please try again.';
            }
        }
    }
}

$initial = strtoupper(substr($user['full_name'] ?: $user['username'], 0, 1));
$colors  = ['#FFD700','#FF69B4','#9B59B6','#00CED1','#E74C3C','#27AE60','#3498DB','#E67E22','#1ABC9C','#E84393'];

// Activity stats
try {
    $pdo   = getDBConnection();
    $sLogin = $pdo->prepare("SELECT COUNT(*) FROM activity_log WHERE user_id=? AND action='login'");
    $sLogin->execute([$user['id']]);
    $loginCount = (int)$sLogin->fetchColumn();

    $sChars = $pdo->prepare("SELECT COUNT(*) FROM activity_log WHERE user_id=? AND action LIKE 'viewed_character:%'");
    $sChars->execute([$user['id']]);
    $charCount = (int)$sChars->fetchColumn();
} catch (Exception $e) {
    $loginCount = 0; $charCount = 0;
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Profile — disney.dev</title>
  <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>✨</text></svg>">
  <link rel="stylesheet" href="assets/css/style.css">
  <link rel="stylesheet" href="assets/css/profile.css">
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
    <a href="api/logout.php" class="btn-logout">🚪 Sign Out</a>
  </div>
</nav>

<!-- Profile Hero -->
<div class="profile-hero">
  <div class="profile-hero-inner">
    <div class="profile-avatar-big" id="avatarPreview"
         style="background:<?= htmlspecialchars($user['avatar_color']) ?>">
      <?= htmlspecialchars($initial) ?>
    </div>
    <div class="profile-hero-info">
      <h1 class="animated-title profile-name-title"><?= htmlspecialchars($user['full_name'] ?: $user['username']) ?></h1>
      <p class="profile-handle">@<?= htmlspecialchars($user['username']) ?></p>
      <span class="profile-role-badge"><?= strtoupper(htmlspecialchars($user['role'])) ?></span>
    </div>
  </div>
  <!-- Stats row -->
  <div class="profile-stats">
    <div class="stat-item">
      <span class="stat-value"><?= date('M Y', strtotime($user['created_at'])) ?></span>
      <span class="stat-label">Member Since</span>
    </div>
    <div class="stat-divider"></div>
    <div class="stat-item">
      <span class="stat-value"><?= $loginCount ?></span>
      <span class="stat-label">Total Logins</span>
    </div>
    <div class="stat-divider"></div>
    <div class="stat-item">
      <span class="stat-value"><?= $charCount ?></span>
      <span class="stat-label">Characters Explored</span>
    </div>
    <div class="stat-divider"></div>
    <div class="stat-item">
      <span class="stat-value"><?= strtoupper(htmlspecialchars($user['role'])) ?></span>
      <span class="stat-label">Account Role</span>
    </div>
  </div>
</div>

<!-- Main Content -->
<div class="profile-content">

  <?php if ($success): ?>
  <div class="profile-alert success">✨ <?= htmlspecialchars($success) ?></div>
  <?php endif; ?>
  <?php if ($error): ?>
  <div class="profile-alert error">✦ <?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <div class="profile-grid">

    <!-- ── Edit Profile ── -->
    <div class="profile-card-section">
      <div class="section-header">
        <span class="section-icon">👤</span>
        <h2>Edit Profile</h2>
      </div>
      <form method="POST" action="profile.php" class="profile-form">
        <input type="hidden" name="action" value="update_profile">

        <div class="form-group">
          <label class="form-label">Full Name</label>
          <div class="input-wrapper">
            <span class="input-icon">✦</span>
            <input type="text" name="full_name" class="form-input"
                   value="<?= htmlspecialchars($user['full_name'] ?? '') ?>"
                   placeholder="Your full name">
            <div class="input-glow"></div>
          </div>
        </div>

        <div class="form-group">
          <label class="form-label">Username</label>
          <div class="input-wrapper">
            <span class="input-icon">@</span>
            <input type="text" class="form-input" value="<?= htmlspecialchars($user['username']) ?>" disabled
                   title="Username cannot be changed">
            <div class="input-glow"></div>
          </div>
          <p style="font-size:0.72rem;color:var(--text-muted);margin-top:4px">Username cannot be changed.</p>
        </div>

        <div class="form-group">
          <label class="form-label">Email Address</label>
          <div class="input-wrapper">
            <span class="input-icon">📧</span>
            <input type="email" name="email" class="form-input"
                   value="<?= htmlspecialchars($user['email']) ?>"
                   required placeholder="your@email.com">
            <div class="input-glow"></div>
          </div>
        </div>

        <!-- Avatar Color Picker -->
        <div class="form-group">
          <label class="form-label">Avatar Color</label>
          <div class="color-grid">
            <?php foreach ($colors as $c): ?>
            <label class="color-swatch-label">
              <input type="radio" name="avatar_color" value="<?= $c ?>"
                     <?= $user['avatar_color'] === $c ? 'checked' : '' ?>>
              <span class="color-swatch" style="background:<?= $c ?>"
                    onclick="document.getElementById('avatarPreview').style.background='<?= $c ?>'"></span>
            </label>
            <?php endforeach; ?>
          </div>
        </div>

        <button type="submit" class="btn-magic" style="margin-top:0.5rem">
          <div class="sparkles"><span></span><span></span><span></span></div>
          ✨ Save Changes
        </button>
      </form>
    </div>

    <!-- ── Change Password ── -->
    <div class="profile-card-section">
      <div class="section-header">
        <span class="section-icon">🔒</span>
        <h2>Change Password</h2>
      </div>
      <form method="POST" action="profile.php" class="profile-form">
        <input type="hidden" name="action" value="change_password">

        <div class="form-group">
          <label class="form-label">Current Password</label>
          <div class="input-wrapper">
            <span class="input-icon">🔑</span>
            <input type="password" name="current_password" class="form-input"
                   placeholder="Enter current password" required>
            <button type="button" class="pwd-toggle" aria-label="Toggle">👁️</button>
            <div class="input-glow"></div>
          </div>
        </div>

        <div class="form-group">
          <label class="form-label">New Password</label>
          <div class="input-wrapper">
            <span class="input-icon">🔒</span>
            <input type="password" name="new_password" id="newPwd" class="form-input"
                   placeholder="Min 8 chars, 1 uppercase, 1 number" required minlength="8">
            <button type="button" class="pwd-toggle" aria-label="Toggle">👁️</button>
            <div class="input-glow"></div>
          </div>
          <div class="pwd-strength"><div id="pwdStrengthBar" class="pwd-strength-bar"></div></div>
          <p id="pwdHint" class="pwd-hint"></p>
        </div>

        <div class="form-group">
          <label class="form-label">Confirm New Password</label>
          <div class="input-wrapper">
            <span class="input-icon">🔒</span>
            <input type="password" name="confirm_password" class="form-input"
                   placeholder="Repeat new password" required>
            <button type="button" class="pwd-toggle" aria-label="Toggle">👁️</button>
            <div class="input-glow"></div>
          </div>
        </div>

        <button type="submit" class="btn-magic" style="margin-top:0.5rem">
          <div class="sparkles"><span></span><span></span><span></span></div>
          🔒 Update Password
        </button>
      </form>

      <!-- Account Info box -->
      <div class="account-info">
        <div class="section-header" style="margin-bottom:1rem">
          <span class="section-icon">ℹ️</span>
          <h2>Account Info</h2>
        </div>
        <div class="info-row"><span>User ID</span><strong>#<?= $user['id'] ?></strong></div>
        <div class="info-row"><span>Username</span><strong>@<?= htmlspecialchars($user['username']) ?></strong></div>
        <div class="info-row"><span>Email</span><strong><?= htmlspecialchars($user['email']) ?></strong></div>
        <div class="info-row"><span>Role</span><strong><?= strtoupper(htmlspecialchars($user['role'])) ?></strong></div>
        <div class="info-row"><span>Joined</span><strong><?= date('F j, Y', strtotime($user['created_at'])) ?></strong></div>
        <div class="info-row">
          <span>Status</span>
          <strong style="color:#32CD32">● Active</strong>
        </div>
      </div>
    </div>

  </div><!-- /profile-grid -->

  <!-- Back to Characters button -->
  <div style="text-align:center;margin-top:2rem;padding-bottom:3rem">
    <a href="dashboard.php" class="btn-magic" style="display:inline-flex;align-items:center;gap:0.5rem;text-decoration:none;width:auto;padding:0.8rem 2rem">
      <div class="sparkles"><span></span><span></span><span></span></div>
      🏰 Back to Characters
    </a>
  </div>

</div><!-- /profile-content -->

<script src="assets/js/main.js"></script>
<script>
// Color swatch radio sync with avatar preview
document.querySelectorAll('input[name="avatar_color"]').forEach(radio => {
  radio.addEventListener('change', () => {
    document.getElementById('avatarPreview').style.background = radio.value;
  });
});
</script>
</body>
</html>
