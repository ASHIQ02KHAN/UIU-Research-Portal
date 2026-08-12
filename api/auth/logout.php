<?php
/* ============================================================
   POST /api/auth/logout.php
   Destroys the session and redirects to login page.
   ============================================================ */

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../includes/response.php';

setAPIHeaders();

// Update online status to offline before destroying session
if (isLoggedIn()) {
    try {
        $db = DB::connect();
        $db->prepare("UPDATE users SET online_status = 'offline' WHERE id = ?")
           ->execute([currentUserId()]);
    } catch (Exception $e) {
        // silently fail — still log out
    }
}

logoutUser();

// If it's an AJAX call, return JSON. Otherwise redirect.
$isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) &&
          strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

if ($isAjax || str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')) {
    sendJSON(['message' => 'Logged out successfully.', 'redirect' => BASE_URL . '/auth/login.html']);
} else {
    header('Location: ' . BASE_URL . '/auth/login.html');
    exit;
}
