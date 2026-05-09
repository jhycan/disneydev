<?php
// ============================================
// api/user.php — Current User Info API
// ============================================

require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    jsonResponse(false, 'Unauthorized', [], 401);
}

$user = getCurrentUser();
if (!$user) {
    jsonResponse(false, 'User not found', [], 404);
}

// Remove sensitive fields
unset($user['password']);

jsonResponse(true, 'User data retrieved.', ['user' => $user]);
