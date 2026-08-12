<?php
/* ============================================================
   GET /api/users/index.php  — list all users (collaborators)
   GET /api/users/index.php?id=X — single user profile
   ============================================================ */

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../includes/response.php';
require_once __DIR__ . '/../../includes/helpers.php';

setAPIHeaders();
requireMethod('GET');
requireAuth();

$db  = DB::connect();
$uid = currentUserId();

// ── Single user profile ──────────────────────────────────────
if (!empty($_GET['id'])) {
    $targetId = (int)$_GET['id'];
    $stmt = $db->prepare(
        "SELECT id, name, email, department, academic_year, role, bio,
                avatar_path, initials, color, reputation_points, online_status, created_at
         FROM users WHERE id = ? AND is_active = 1"
    );
    $stmt->execute([$targetId]);
    $user = $stmt->fetch();
    if (!$user) sendError('User not found.', 404);

    // Skills
    $s = $db->prepare("SELECT skill FROM user_skills WHERE user_id = ?");
    $s->execute([$targetId]);
    $user['skills'] = $s->fetchAll(PDO::FETCH_COLUMN);

    // Interests
    $i = $db->prepare("SELECT interest FROM user_interests WHERE user_id = ?");
    $i->execute([$targetId]);
    $user['interests'] = $i->fetchAll(PDO::FETCH_COLUMN);

    // Projects they are in
    $p = $db->prepare(
        "SELECT p.id, p.title, p.domain, p.status, pm.role
         FROM projects p JOIN project_members pm ON p.id = pm.project_id
         WHERE pm.user_id = ? ORDER BY p.created_at DESC LIMIT 6"
    );
    $p->execute([$targetId]);
    $user['projects'] = $p->fetchAll();

    // Badges
    $b = $db->prepare(
        "SELECT b.name, b.icon, b.color, b.description, ub.earned_at
         FROM badges b JOIN user_badges ub ON b.id = ub.badge_id
         WHERE ub.user_id = ?"
    );
    $b->execute([$targetId]);
    $user['badges'] = $b->fetchAll();

    // Stats
    $st = $db->prepare(
        "SELECT
           (SELECT COUNT(*) FROM project_members pm JOIN projects p ON pm.project_id=p.id
            WHERE pm.user_id = ? AND p.status='completed') AS completed_projects,
           (SELECT COUNT(*) FROM resources WHERE uploaded_by = ?) AS resources_shared,
           (SELECT COUNT(*) FROM blog_posts WHERE author_id = ?) AS blogs_written"
    );
    $st->execute([$targetId, $targetId, $targetId]);
    $user['profile_stats'] = $st->fetch();

    sendJSON($user);
}

// ── List all users (collaborators page) ──────────────────────
$search = trim($_GET['search'] ?? '');
$dept   = trim($_GET['department'] ?? '');
$year   = trim($_GET['year'] ?? '');
$status = trim($_GET['status'] ?? '');
$pag    = getPagination();

$where  = ['u.is_active = 1', 'u.id != ?'];
$params = [$uid];

if ($search !== '') {
    $where[]  = '(u.name LIKE ? OR u.department LIKE ? OR u.role LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if ($dept !== '') {
    $where[]  = 'u.department = ?';
    $params[] = $dept;
}
if ($year !== '') {
    $where[]  = 'u.academic_year = ?';
    $params[] = $year;
}
if ($status !== '') {
    $where[]  = 'u.online_status = ?';
    $params[] = $status;
}

$whereSQL = implode(' AND ', $where);

// Total count
$countStmt = $db->prepare("SELECT COUNT(*) FROM users u WHERE $whereSQL");
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();

// Fetch users
$listStmt = $db->prepare(
    "SELECT u.id, u.name, u.department, u.academic_year, u.role,
            u.initials, u.color, u.reputation_points, u.online_status, u.bio
     FROM users u
     WHERE $whereSQL
     ORDER BY u.reputation_points DESC
     LIMIT ? OFFSET ?"
);
$listParams = array_merge($params, [$pag['per_page'], $pag['offset']]);
$listStmt->execute($listParams);
$users = $listStmt->fetchAll();

// Attach skills to each user
foreach ($users as &$u) {
    $sk = $db->prepare("SELECT skill FROM user_skills WHERE user_id = ? LIMIT 5");
    $sk->execute([$u['id']]);
    $u['skills'] = $sk->fetchAll(PDO::FETCH_COLUMN);
}
unset($u);

sendJSONPaginated($users, $total, $pag['page'], $pag['per_page']);
