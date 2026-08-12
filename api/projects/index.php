<?php
/* ============================================================
   GET  /api/projects/index.php         — list projects
   POST /api/projects/index.php         — create project
   ============================================================ */

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../includes/response.php';
require_once __DIR__ . '/../../includes/helpers.php';

setAPIHeaders();
requireAuth();

$db  = DB::connect();
$uid = currentUserId();

/* ── POST: Create new project ─────────────────────────────── */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $body       = getJSONBody();
    $title      = trim($body['title']       ?? '');
    $desc       = trim($body['description'] ?? '');
    $domain     = trim($body['domain']      ?? 'General');
    $visibility = trim($body['visibility']  ?? 'private');
    $deadline   = trim($body['deadline']    ?? '');
    $maxMembers = (int)($body['max_members'] ?? 5);
    $tags       = $body['tags'] ?? [];

    if (empty($title)) sendError('Project title is required.', 422);

    $stmt = $db->prepare(
        "INSERT INTO projects (title, description, domain, visibility, deadline, max_members, created_by, status, progress)
         VALUES (?, ?, ?, ?, ?, ?, ?, 'active', 0)"
    );
    $stmt->execute([$title, $desc, $domain, $visibility,
        $deadline ?: null, $maxMembers, $uid]);
    $projectId = (int)$db->lastInsertId();

    // Auto-add creator as Lead
    $db->prepare("INSERT INTO project_members (project_id, user_id, role) VALUES (?,?,'lead')")
       ->execute([$projectId, $uid]);

    // Insert tags
    if (!empty($tags)) {
        $tagStmt = $db->prepare("INSERT INTO project_tags (project_id, tag) VALUES (?,?)");
        foreach (array_slice($tags, 0, 10) as $tag) {
            if (trim($tag)) $tagStmt->execute([$projectId, trim($tag)]);
        }
    }

    // Create project notification for creator
    createNotification($db, $uid, 'project',
        "Project \"$title\" created successfully!", BASE_URL . "/projects/workspace.html?id=$projectId");

    $stmt = $db->prepare("SELECT * FROM projects WHERE id = ?");
    $stmt->execute([$projectId]);
    sendJSON($stmt->fetch(), 201);
}

/* ── GET: List projects ───────────────────────────────────── */
$filter = trim($_GET['filter'] ?? 'mine'); // mine | all | active | completed
$search = trim($_GET['search'] ?? '');
$pag    = getPagination(12);

if ($filter === 'mine') {
    $where  = "pm.user_id = ?";
    $params = [$uid];
    $join   = "JOIN project_members pm ON p.id = pm.project_id";
} elseif ($filter === 'all') {
    $where  = "(p.visibility = 'public' OR pm2.user_id = ?)";
    $params = [$uid];
    $join   = "LEFT JOIN project_members pm2 ON p.id = pm2.project_id AND pm2.user_id = ?";
    $params = [$uid, $uid];
} else {
    // active | completed
    $where  = "pm.user_id = ? AND p.status = ?";
    $params = [$uid, $filter];
    $join   = "JOIN project_members pm ON p.id = pm.project_id";
}

if ($search !== '') {
    $where   .= " AND (p.title LIKE ? OR p.domain LIKE ? OR p.description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$countSQL = "SELECT COUNT(DISTINCT p.id) FROM projects p $join WHERE $where";
$countStmt = $db->prepare($countSQL);
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();

$listSQL = "SELECT DISTINCT p.id, p.title, p.description, p.domain, p.status,
            p.progress, p.visibility, p.deadline, p.max_members, p.created_at,
            u.name AS creator_name, u.initials AS creator_initials
            FROM projects p $join
            LEFT JOIN users u ON p.created_by = u.id
            WHERE $where
            ORDER BY p.created_at DESC LIMIT ? OFFSET ?";
$listStmt = $db->prepare($listSQL);
$listStmt->execute(array_merge($params, [$pag['per_page'], $pag['offset']]));
$projects = $listStmt->fetchAll();

foreach ($projects as &$proj) {
    // Tags
    $t = $db->prepare("SELECT tag FROM project_tags WHERE project_id = ?");
    $t->execute([$proj['id']]);
    $proj['tags'] = $t->fetchAll(PDO::FETCH_COLUMN);

    // Members (avatars)
    $m = $db->prepare(
        "SELECT u.id, u.name, u.initials, u.color, u.online_status, pm.role
         FROM users u JOIN project_members pm ON u.id = pm.user_id
         WHERE pm.project_id = ? LIMIT 6"
    );
    $m->execute([$proj['id']]);
    $proj['members'] = $m->fetchAll();

    // Task counts
    $tc = $db->prepare(
        "SELECT status, COUNT(*) AS cnt FROM tasks WHERE project_id = ? GROUP BY status"
    );
    $tc->execute([$proj['id']]);
    $taskCounts = ['todo' => 0, 'in_progress' => 0, 'done' => 0];
    foreach ($tc->fetchAll() as $row) $taskCounts[$row['status']] = (int)$row['cnt'];
    $proj['task_counts'] = $taskCounts;

    // File count
    $fc = $db->prepare("SELECT COUNT(*) FROM resources WHERE project_id = ?");
    $fc->execute([$proj['id']]);
    $proj['file_count'] = (int)$fc->fetchColumn();

    // Whether current user is member
    $mem = $db->prepare("SELECT role FROM project_members WHERE project_id = ? AND user_id = ?");
    $mem->execute([$proj['id'], $uid]);
    $memRow = $mem->fetch();
    $proj['user_role'] = $memRow ? $memRow['role'] : null;
}
unset($proj);

sendJSONPaginated($projects, $total, $pag['page'], $pag['per_page']);
