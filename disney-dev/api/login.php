<?php
ob_start();
// ============================================ — Login API
// ============================================

require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Method not allowed', [], 405);
}

$input    = json_decode(file_get_contents('php://input'), true) ?? $_POST;
$login    = sanitize($input['login'] ?? '');    // username OR email
$password = $input['password'] ?? '';
$remember = !empty($input['remember']);

if (empty($login) || empty($password)) {
    jsonResponse(false, 'Please provide your username/email and password.', [], 422);
}

try {
    $pdo = getDBConnection();

    // Find by username or email
    $stmt = $pdo->prepare(
        "SELECT id, username, email, password, full_name, avatar_color, role, is_active
         FROM users WHERE username = ? OR email = ? LIMIT 1"
    );
    $stmt->execute([$login, $login]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password'])) {
        // Generic message to prevent user enumeration
        jsonResponse(false, 'Invalid credentials. Please check your username/email and password.', [], 401);
    }

    if (!$user['is_active']) {
        jsonResponse(false, 'Your account has been deactivated. Please contact support.', [], 403);
    }

    // Upgrade hash if needed
    if (password_needs_rehash($user['password'], PASSWORD_BCRYPT, ['cost' => 12])) {
        $newHash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
        $pdo->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([$newHash, $user['id']]);
    }

    loginUser((int) $user['id']);

    if ($remember) {
        $token   = generateToken();
        $expires = date('Y-m-d H:i:s', time() + (30 * 24 * 60 * 60));
        $pdo->prepare("INSERT INTO user_sessions (user_id, session_token, expires_at) VALUES (?, ?, ?)")
            ->execute([$user['id'], $token, $expires]);
        setcookie('remember_token', $token, time() + (30 * 24 * 60 * 60), '/', '', false, true);
    }

    jsonResponse(true, 'Welcome back, ' . $user['username'] . '! ✨', [
        'user'     => [
            'id'           => $user['id'],
            'username'     => $user['username'],
            'email'        => $user['email'],
            'full_name'    => $user['full_name'],
            'avatar_color' => $user['avatar_color'],
            'role'         => $user['role'],
        ],
        'redirect' => SITE_URL . '/dashboard.php',
    ]);

} catch (PDOException $e) {
    jsonResponse(false, 'Login failed. Please try again.', [], 500);
}
