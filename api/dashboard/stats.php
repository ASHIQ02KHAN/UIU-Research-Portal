<?php
/* ============================================================
   GET /api/dashboard/stats.php
   Returns all data needed to hydrate the dashboard in one call.
   Requires active session.
   ============================================================ */

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../includes/response.php';
require_once __DIR__ . '/../../includes/helpers.php';

setAPIHeaders();
requireMethod('GET');
requireAuth();

$uid = currentUserId();
$db  = DB::connect();

// ── 1. User stat counts ───────────────────────────────────────
$stmt = $db->prepare(
    "SELECT
       (SELECT COUNT(*) FROM project_members pm
        JOIN projects p ON pm.project_id = p.id
        WHERE pm.user_id = ? AND p.status = 'completed') AS completed_projects,
       (SELECT COUNT(*) FROM project_members pm
        JOIN projects p ON pm.project_id = p.id
        WHERE pm.user_id = ? AND p.status = 'active') AS ongoing_projects,
       (SELECT COALESCE(COUNT(*),0) FROM resources WHERE uploaded_by = ?) AS total_contributions,
       (SELECT reputation_points FROM users WHERE id = ?) AS reputation_points,
       (SELECT COUNT(*) FROM resources WHERE uploaded_by = ?) AS resources_shared,
       (SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0) AS unread_notifications,
       (SELECT COUNT(*) FROM messages m
        JOIN conversation_members cm ON m.conversation_id = cm.conversation_id
        WHERE cm.user_id = ? AND m.sender_id != ?) AS unread_messages,
       (SELECT COUNT(*) FROM collab_requests WHERE to_user_id = ? AND status = 'pending') AS collab_requests,
       (SELECT COUNT(*) FROM tasks t
        JOIN projects p ON t.project_id = p.id
        JOIN project_members pm ON p.id = pm.project_id
        WHERE pm.user_id = ? AND t.status IN ('todo','in_progress')) AS pending_tasks"
);
$stmt->execute([$uid,$uid,$uid,$uid,$uid,$uid,$uid,$uid,$uid,$uid]);
$stats = $stmt->fetch();

// ── 2. Active Projects (user is member) ──────────────────────
$stmt = $db->prepare(
    "SELECT p.id, p.title, p.domain, p.progress, p.deadline, p.status,
            (SELECT COUNT(*) FROM project_members WHERE project_id = p.id) AS member_count
     FROM projects p
     JOIN project_members pm ON p.id = pm.project_id
     WHERE pm.user_id = ? AND p.status = 'active'
     ORDER BY p.deadline ASC LIMIT 5"
);
$stmt->execute([$uid]);
$activeProjects = $stmt->fetchAll();

// For each project, fetch member avatars
foreach ($activeProjects as &$proj) {
    $mem = $db->prepare(
        "SELECT u.initials, u.color FROM users u
         JOIN project_members pm ON u.id = pm.user_id
         WHERE pm.project_id = ? LIMIT 4"
    );
    $mem->execute([$proj['id']]);
    $proj['members'] = $mem->fetchAll();
    $proj['deadline_fmt'] = $proj['deadline']
        ? date('M j', strtotime($proj['deadline'])) : 'No deadline';
}
unset($proj);

// ── 3. Upcoming task deadlines ───────────────────────────────
$stmt = $db->prepare(
    "SELECT t.title, t.due_date, p.title AS project_title
     FROM tasks t
     JOIN projects p ON t.project_id = p.id
     WHERE t.assignee_id = ? AND t.status != 'done' AND t.due_date >= CURDATE()
     ORDER BY t.due_date ASC LIMIT 5"
);
$stmt->execute([$uid]);
$deadlines = $stmt->fetchAll();
foreach ($deadlines as &$d) {
    $d['day'] = date('j',  strtotime($d['due_date']));
    $d['mon'] = date('M',  strtotime($d['due_date']));
}
unset($d);

// ── 4. Recent notifications (activity feed) ─────────────────
$stmt = $db->prepare(
    "SELECT id, type, message, link, is_read, created_at
     FROM notifications WHERE user_id = ?
     ORDER BY created_at DESC LIMIT 8"
);
$stmt->execute([$uid]);
$activity = $stmt->fetchAll();
foreach ($activity as &$a) {
    $a['time_ago'] = timeAgo($a['created_at']);
}
unset($a);

// ── 5. Pending collaboration requests ────────────────────────
$stmt = $db->prepare(
    "SELECT cr.id, cr.message, u.name, u.initials, u.color,
            u.department, u.academic_year
     FROM collab_requests cr
     JOIN users u ON cr.from_user_id = u.id
     WHERE cr.to_user_id = ? AND cr.status = 'pending'
     LIMIT 3"
);
$stmt->execute([$uid]);
$collabRequests = $stmt->fetchAll();

// ── 6. User rank on leaderboard ─────────────────────────────
$stmt = $db->prepare(
    "SELECT COUNT(*) + 1 AS rank FROM users
     WHERE reputation_points > (SELECT reputation_points FROM users WHERE id = ?)"
);
$stmt->execute([$uid]);
$rankRow = $stmt->fetch();

sendJSON([
    'stats'          => array_map('intval', $stats),
    'rank'           => (int)$rankRow['rank'],
    'active_projects'=> $activeProjects,
    'deadlines'      => $deadlines,
    'activity'       => $activity,
    'collab_requests'=> $collabRequests,
]);
