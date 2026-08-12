<?php
/* ============================================================
   POST /api/auth/register.php
   Body: { name, email, password, department, academic_year, bio, skills[], interests[] }
   Response: { success, data: { user, redirect } }
   ============================================================ */

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../includes/response.php';
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../includes/helpers.php';

setAPIHeaders();
requireMethod('POST');

// ── Read input ───────────────────────────────────────────────
$body        = getJSONBody();
$name        = trim($body['name']          ?? $_POST['name']          ?? '');
$email       = strtolower(trim($body['email']         ?? $_POST['email']         ?? ''));
$password    = trim($body['password']      ?? $_POST['password']      ?? '');
$department  = trim($body['department']    ?? $_POST['department']    ?? '');
$year        = trim($body['academic_year'] ?? $_POST['academic_year'] ?? '');
$bio         = trim($body['bio']           ?? $_POST['bio']           ?? '');
$skills      = $body['skills']    ?? [];
$interests   = $body['interests'] ?? [];

// ── Validation ───────────────────────────────────────────────
$errors = [];
if (empty($name))     $errors['name']     = 'Full name is required.';
if (strlen($name) > 100) $errors['name']  = 'Name too long (max 100 chars).';
if (empty($email))    $errors['email']    = 'Email is required.';
if (empty($password)) $errors['password'] = 'Password is required.';
if (strlen($password) < 8) $errors['password'] = 'Password must be at least 8 characters.';

if (!isValidUIUEmail($email)) {
    $errors['email'] = 'Only UIU email addresses are allowed (@uiu.ac.bd or @uiu.edu.bd).';
}

if (!empty($errors)) {
    sendError('Validation failed.', 422, $errors);
}

// ── Check duplicate email ────────────────────────────────────
$db   = DB::connect();
$stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
$stmt->execute([$email]);
if ($stmt->fetch()) {
    sendError('This email is already registered. Please sign in.', 409);
}

// ── Hash password ────────────────────────────────────────────
$hash     = password_hash($password, PASSWORD_BCRYPT, ['cost' => 10]);
$initials = getInitials($name);

// ── Assign a color ──────────────────────────────────────────
$colors = ['accent', 'purple', 'green', 'orange', 'teal'];

// ── Insert user ──────────────────────────────────────────────
$stmt = $db->prepare(
    "INSERT INTO users (name, email, password_hash, department, academic_year, bio, initials, color, role)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
);
$stmt->execute([
    $name, $email, $hash, $department, $year, $bio, $initials,
    $colors[array_rand($colors)],
    'Undergraduate Student',
]);
$userId = (int)$db->lastInsertId();

// ── Insert skills ────────────────────────────────────────────
if (!empty($skills) && is_array($skills)) {
    $skillStmt = $db->prepare("INSERT INTO user_skills (user_id, skill) VALUES (?, ?)");
    foreach (array_slice($skills, 0, 20) as $skill) {
        $s = trim((string)$skill);
        if ($s !== '') $skillStmt->execute([$userId, $s]);
    }
}

// ── Insert interests ─────────────────────────────────────────
if (!empty($interests) && is_array($interests)) {
    $intStmt = $db->prepare("INSERT INTO user_interests (user_id, interest) VALUES (?, ?)");
    foreach (array_slice($interests, 0, 20) as $interest) {
        $i = trim((string)$interest);
        if ($i !== '') $intStmt->execute([$userId, $i]);
    }
}

// ── Create welcome notification ──────────────────────────────
createNotification(
    $db, $userId, 'system',
    'Welcome to UIU Research Portal! Complete your profile to start collaborating.',
    BASE_URL . '/profile/index.html'
);

// ── Fetch the created user (clean) ──────────────────────────
$stmt = $db->prepare(
    "SELECT id, name, email, department, academic_year, role, bio,
            avatar_path, initials, color, reputation_points, online_status
     FROM users WHERE id = ?"
);
$stmt->execute([$userId]);
$user = $stmt->fetch();
$user['skills']    = $skills;
$user['interests'] = $interests;
$user['unread_notifications'] = 1;

// ── Start session ────────────────────────────────────────────
loginUser($user);

sendJSON([
    'user'     => $user,
    'redirect' => BASE_URL . '/dashboard/index.html',
    'message'  => 'Account created! Welcome, ' . $name . '!',
], 201);
