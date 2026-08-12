<?php
/* ============================================================
   GET /api/auth/me.php
   Returns the current logged-in user's session data.
   Used by frontend to check auth state on page load.
   ============================================================ */

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../includes/response.php';

setAPIHeaders();
requireMethod('GET');
requireAuth();

$userId = currentUserId();
$db     = DB::connect();

// ── Re-fetch fresh user data from DB ────────────────────────
$stmt = $db->prepare(
    "SELECT id, name, email, department, academic_year, role, bio,
            avatar_path, initials, color, reputation_points, online_status
     FROM users WHERE id = ? AND is_active = 1"
);
$stmt->execute([$userId]);
$user = $stmt->fetch();

if (!$user) {
    logoutUser();
    sendError('User not found. Please log in again.', 401);
}

// ── Skills & Interests ───────────────────────────────────────
$skills = $db->prepare("SELECT skill FROM user_skills WHERE user_id = ?");
$skills->execute([$userId]);
$user['skills'] = $skills->fetchAll(PDO::FETCH_COLUMN);

$interests = $db->prepare("SELECT interest FROM user_interests WHERE user_id = ?");
$interests->execute([$userId]);
$user['interests'] = $interests->fetchAll(PDO::FETCH_COLUMN);

// ── Unread notifications count ───────────────────────────────
$notif = $db->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
$notif->execute([$userId]);
$user['unread_notifications'] = (int)$notif->fetchColumn();

// ── Active projects count ────────────────────────────────────
$proj = $db->prepare(
    "SELECT COUNT(*) FROM project_members pm
     JOIN projects p ON pm.project_id = p.id
     WHERE pm.user_id = ? AND p.status = 'active'"
);
$proj->execute([$userId]);
$user['active_projects'] = (int)$proj->fetchColumn();

// ── Update session with fresh data ──────────────────────────
$_SESSION['user'] = $user;

sendJSON($user);
