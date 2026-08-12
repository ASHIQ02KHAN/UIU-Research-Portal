<?php
/* ============================================================
   POST /api/auth/login.php
   Body: { email, password }
   Response: { success, data: { user, redirect } }
   ============================================================ */

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../includes/response.php';
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../includes/helpers.php';

setAPIHeaders();
requireMethod('POST');

// ── Already logged in? ───────────────────────────────────────
if (isLoggedIn()) {
    sendJSON(['redirect' => BASE_URL . '/dashboard/index.html', 'already_logged_in' => true]);
}

// ── Read input ───────────────────────────────────────────────
$body     = getJSONBody();
$email    = strtolower(trim($body['email']    ?? $_POST['email']    ?? ''));
$password = trim($body['password'] ?? $_POST['password'] ?? '');

// ── Validate ─────────────────────────────────────────────────
if (empty($email))    sendError('Email is required.',    422);
if (empty($password)) sendError('Password is required.', 422);

if (!isValidUIUEmail($email)) {
    sendError('Only UIU email addresses are allowed (@uiu.ac.bd or @uiu.edu.bd).', 403);
}

// ── Connect to DB ─────────────────────────────────────────────
$db = DB::connect();

// ── Rate limiting: max 10 attempts per IP in 15 minutes ─────
// Skip rate limiting for localhost in debug mode
$ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
$isLocalhost = in_array($ip, ['127.0.0.1', '::1', 'localhost'], true);

if (!$isLocalhost || !DEBUG_MODE) {
    $stmt = $db->prepare(
        "SELECT COUNT(*) FROM login_attempts
         WHERE ip_address = ? AND attempted_at > NOW() - INTERVAL 15 MINUTE"
    );
    $stmt->execute([$ip]);
    if ((int)$stmt->fetchColumn() >= 10) {
        sendError('Too many login attempts. Please wait 15 minutes.', 429);
    }
}

// ── Log this attempt ─────────────────────────────────────────
$log = $db->prepare("INSERT INTO login_attempts (ip_address, email) VALUES (?, ?)");
$log->execute([$ip, $email]);

// ── Fetch user ───────────────────────────────────────────────
$stmt = $db->prepare(
    "SELECT id, name, email, password_hash, department, academic_year,
            role, bio, avatar_path, initials, color, reputation_points, online_status
     FROM users
     WHERE email = ? AND is_active = 1"
);
$stmt->execute([$email]);
$user = $stmt->fetch();

if (!$user || !password_verify($password, $user['password_hash'])) {
    sendError('Invalid email or password.', 401);
}

// ── Remove sensitive field ───────────────────────────────────
unset($user['password_hash']);

// ── Update online status ─────────────────────────────────────
$db->prepare("UPDATE users SET online_status = 'online' WHERE id = ?")->execute([$user['id']]);

// ── Load user's skills and interests ────────────────────────
$skills = $db->prepare("SELECT skill FROM user_skills WHERE user_id = ?");
$skills->execute([$user['id']]);
$user['skills'] = $skills->fetchAll(PDO::FETCH_COLUMN);

$interests = $db->prepare("SELECT interest FROM user_interests WHERE user_id = ?");
$interests->execute([$user['id']]);
$user['interests'] = $interests->fetchAll(PDO::FETCH_COLUMN);

// ── Unread notification count ────────────────────────────────
$notif = $db->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
$notif->execute([$user['id']]);
$user['unread_notifications'] = (int)$notif->fetchColumn();

// ── Start session ────────────────────────────────────────────
loginUser($user);

// ── Clear login attempts on success ─────────────────────────
$db->prepare("DELETE FROM login_attempts WHERE ip_address = ?")->execute([$ip]);

sendJSON([
    'user'     => $user,
    'redirect' => BASE_URL . '/dashboard/index.html',
    'message'  => 'Welcome back, ' . $user['name'] . '!',
]);
