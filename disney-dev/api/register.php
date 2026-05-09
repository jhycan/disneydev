<?php
ob_start();
// ============================================ — Registration API
// ============================================

require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: ' . SITE_URL);
header('Access-Control-Allow-Methods: POST');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Method not allowed', [], 405);
}

$input      = json_decode(file_get_contents('php://input'), true) ?? $_POST;
$username   = sanitize($input['username'] ?? '');
$email      = sanitize($input['email'] ?? '');
$password   = $input['password'] ?? '';
$full_name  = sanitize($input['full_name'] ?? '');
$confirm    = $input['confirm_password'] ?? '';

// --- Validation ---
$errors = [];

if (empty($username) || strlen($username) < 3) {
    $errors[] = 'Username must be at least 3 characters.';
} elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
    $errors[] = 'Username can only contain letters, numbers and underscores.';
} elseif (strlen($username) > 50) {
    $errors[] = 'Username cannot exceed 50 characters.';
}

if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Please provide a valid email address.';
}

if (empty($password) || strlen($password) < 8) {
    $errors[] = 'Password must be at least 8 characters.';
} elseif (!preg_match('/[A-Z]/', $password)) {
    $errors[] = 'Password must contain at least one uppercase letter.';
} elseif (!preg_match('/[0-9]/', $password)) {
    $errors[] = 'Password must contain at least one number.';
}

if ($password !== $confirm) {
    $errors[] = 'Passwords do not match.';
}

if (!empty($errors)) {
    jsonResponse(false, implode(' ', $errors), ['errors' => $errors], 422);
}

// --- Check uniqueness ---
try {
    $pdo = getDBConnection();

    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
    $stmt->execute([$username, $email]);
    $existing = $stmt->fetch();

    if ($existing) {
        // Check which one conflicts
        $stmtU = $pdo->prepare("SELECT id FROM users WHERE username = ?");
        $stmtU->execute([$username]);
        if ($stmtU->fetch()) {
            jsonResponse(false, 'Username is already taken. Please choose another.', [], 409);
        }
        jsonResponse(false, 'An account with this email already exists.', [], 409);
    }

    // --- Create user ---
    $hashed        = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
    $avatar_colors = ['#FFD700', '#FF69B4', '#00CED1', '#9370DB', '#FF6347', '#32CD32'];
    $color         = $avatar_colors[array_rand($avatar_colors)];

    $stmt = $pdo->prepare(
        "INSERT INTO users (username, email, password, full_name, avatar_color) VALUES (?, ?, ?, ?, ?)"
    );
    $stmt->execute([$username, $email, $hashed, $full_name ?: $username, $color]);
    $userId = (int) $pdo->lastInsertId();

    logActivity($userId, 'registered');

    jsonResponse(true, 'Account created successfully! Welcome to disney.dev ✨', [
        'user_id'  => $userId,
        'username' => $username,
    ], 201);

} catch (PDOException $e) {
    jsonResponse(false, 'Registration failed. Please try again.', [], 500);
}
