<?php
// ============================================
// api/logout.php — Logout
// ============================================

require_once __DIR__ . '/../includes/auth.php';

logoutUser();

// Clear remember token
if (isset($_COOKIE['remember_token'])) {
    try {
        $pdo = getDBConnection();
        $pdo->prepare("DELETE FROM user_sessions WHERE session_token = ?")->execute([$_COOKIE['remember_token']]);
    } catch (Exception $e) { }
    setcookie('remember_token', '', time() - 3600, '/');
}

header('Location: ' . SITE_URL . '/index.php?msg=logged_out');
exit;
