<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../includes/response.php';
require_once __DIR__ . '/../../includes/helpers.php';

setAPIHeaders();
requireMethod('POST');
requireAuth();

$db = DB::connect();
$uid = currentUserId();

$name        = trim($_POST['name']          ?? '');
$dept        = trim($_POST['department']    ?? '');
$bio         = trim($_POST['bio']           ?? '');
$skillsRaw   = $_POST['skills']             ?? '';
$interestsRaw= $_POST['interests']          ?? '';
$year        = trim($_POST['academic_year'] ?? '');
$isPrivate   = isset($_POST['is_private'])  ? (int)$_POST['is_private'] : 0;

if (!$name) sendError('Name is required.', 422);

// ── Avatar upload ────────────────────────────────────────────
$avatarPath = null;
if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
    $uploadDir = __DIR__ . '/../../uploads/avatars/';
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
    $ext = strtolower(pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg','jpeg','png','gif','webp'])) sendError('Invalid image format.', 422);
    $newName = 'avatar_' . $uid . '_' . time() . '.' . $ext;
    if (move_uploaded_file($_FILES['avatar']['tmp_name'], $uploadDir . $newName)) {
        $avatarPath = '/uiu-portal/uploads/avatars/' . $newName;
    }
}

// ── Cover photo upload ───────────────────────────────────────
$coverPath = null;
if (isset($_FILES['cover_photo']) && $_FILES['cover_photo']['error'] === UPLOAD_ERR_OK) {
    $uploadDir = __DIR__ . '/../../uploads/covers/';
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
    $ext = strtolower(pathinfo($_FILES['cover_photo']['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg','jpeg','png','gif','webp'])) sendError('Invalid cover image format.', 422);
    $newName = 'cover_' . $uid . '_' . time() . '.' . $ext;
    if (move_uploaded_file($_FILES['cover_photo']['tmp_name'], $uploadDir . $newName)) {
        $coverPath = '/uiu-portal/uploads/covers/' . $newName;
    }
}

// ── Build UPDATE query dynamically ──────────────────────────
$fields = ['name=?', 'department=?', 'bio=?', 'academic_year=?', 'is_private=?'];
$params = [$name, $dept, $bio, $year ?: null, $isPrivate];

if ($avatarPath) { $fields[] = 'avatar_path=?'; $params[] = $avatarPath; }
if ($coverPath)  { $fields[] = 'cover_photo=?';  $params[] = $coverPath; }
$params[] = $uid;

$db->prepare('UPDATE users SET ' . implode(',', $fields) . ' WHERE id=?')
   ->execute($params);

// ── Skills ───────────────────────────────────────────────────
$db->prepare("DELETE FROM user_skills WHERE user_id=?")->execute([$uid]);
if ($skillsRaw) {
    $skills = array_filter(array_map('trim', explode(',', $skillsRaw)));
    if (!empty($skills)) {
        $ins = $db->prepare("INSERT INTO user_skills (user_id, skill) VALUES (?,?)");
        foreach ($skills as $sk) $ins->execute([$uid, $sk]);
    }
}

// ── Interests ────────────────────────────────────────────────
$db->prepare("DELETE FROM user_interests WHERE user_id=?")->execute([$uid]);
if ($interestsRaw) {
    $interests = array_filter(array_map('trim', explode(',', $interestsRaw)));
    if (!empty($interests)) {
        $ins = $db->prepare("INSERT INTO user_interests (user_id, interest) VALUES (?,?)");
        foreach ($interests as $i) $ins->execute([$uid, $i]);
    }
}

// ── Return fresh user data ───────────────────────────────────
$stmt = $db->prepare(
    "SELECT id, name, email, department, academic_year, role, bio,
            avatar_path, cover_photo, initials, color, reputation_points,
            online_status, is_private
     FROM users WHERE id=?"
);
$stmt->execute([$uid]);
$user = $stmt->fetch();

$s = $db->prepare("SELECT skill FROM user_skills WHERE user_id=?");
$s->execute([$uid]);
$user['skills'] = $s->fetchAll(PDO::FETCH_COLUMN);

$i = $db->prepare("SELECT interest FROM user_interests WHERE user_id=?");
$i->execute([$uid]);
$user['interests'] = $i->fetchAll(PDO::FETCH_COLUMN);

sendJSON($user);
