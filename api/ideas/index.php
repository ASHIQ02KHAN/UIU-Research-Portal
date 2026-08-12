<?php
/* ============================================================
   GET  /api/ideas/index.php  — list ideas
   POST /api/ideas/index.php  — create idea
   PUT  /api/ideas/index.php  — upvote/un-upvote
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

/* ── PUT: Upvote toggle ────────────────────────────────────── */
if ($_SERVER['REQUEST_METHOD'] === 'PUT') {
    $body = getJSONBody();
    $iid  = (int)($body['idea_id'] ?? 0);
    if (!$iid) sendError('idea_id required.', 422);

    $check = $db->prepare("SELECT id FROM idea_upvotes WHERE idea_id=? AND user_id=?");
    $check->execute([$iid, $uid]);
    if ($check->fetch()) {
        $db->prepare("DELETE FROM idea_upvotes WHERE idea_id=? AND user_id=?")->execute([$iid, $uid]);
        $db->prepare("UPDATE ideas SET upvote_count = GREATEST(upvote_count-1,0) WHERE id=?")->execute([$iid]);
        sendJSON(['upvoted' => false]);
    } else {
        $db->prepare("INSERT INTO idea_upvotes (idea_id,user_id) VALUES (?,?)")->execute([$iid, $uid]);
        $db->prepare("UPDATE ideas SET upvote_count = upvote_count+1 WHERE id=?")->execute([$iid]);
        sendJSON(['upvoted' => true]);
    }
}

/* ── POST: Create idea ─────────────────────────────────────── */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $body     = getJSONBody();
    $title    = trim($body['title']       ?? '');
    $desc     = trim($body['description'] ?? '');
    $domain   = trim($body['domain']      ?? 'General');
    $skills   = $body['skills'] ?? [];

    if (!$title) sendError('Title is required.', 422);

    $stmt = $db->prepare(
        "INSERT INTO ideas (title, description, domain, author_id, upvote_count, status)
         VALUES (?, ?, ?, ?, 0, 'Open')"
    );
    $stmt->execute([$title, $desc, $domain, $uid]);
    $iid = (int)$db->lastInsertId();

    // Skills
    if (!empty($skills)) {
        $ss = $db->prepare("INSERT INTO idea_skills (idea_id, skill) VALUES (?,?)");
        foreach (array_slice($skills, 0, 10) as $sk) {
            if (trim($sk)) $ss->execute([$iid, trim($sk)]);
        }
    }

    addReputation($db, $uid, 'post_idea', 15);
    createNotification($db, $uid, 'idea', "Idea \"$title\" posted!", BASE_URL . '/ideas/index.html');
    sendJSON(['id' => $iid, 'title' => $title], 201);
}

/* ── GET: List ideas ──────────────────────────────────────── */
$search = trim($_GET['search'] ?? '');
$sort   = trim($_GET['sort']   ?? 'trending');  // trending | new | open
$pag    = getPagination(20);

$where  = ['1=1'];
$params = [];

if ($search !== '') {
    $where[]  = '(i.title LIKE ? OR i.description LIKE ? OR i.domain LIKE ?)';
    $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%";
}
if ($sort === 'open') {
    $where[] = "i.status = 'Open'";
}

$whereSQL = implode(' AND ', $where);
$orderSQL = match($sort) {
    'new'  => 'i.created_at DESC',
    'open' => 'i.upvote_count DESC',
    default => 'i.upvote_count DESC, i.created_at DESC',  // trending
};

$countStmt = $db->prepare(
    "SELECT COUNT(*) FROM ideas i WHERE $whereSQL"
);
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();

$listStmt = $db->prepare(
    "SELECT i.id, i.title, i.description, i.domain, i.status,
            i.upvote_count, i.created_at,
            u.id AS author_id, u.name AS author, u.initials AS author_initials, u.color AS author_color
     FROM ideas i
     LEFT JOIN users u ON i.author_id = u.id
     WHERE $whereSQL
     ORDER BY $orderSQL LIMIT ? OFFSET ?"
);
$listStmt->execute(array_merge($params, [$pag['per_page'], $pag['offset']]));
$ideas = $listStmt->fetchAll();

foreach ($ideas as &$idea) {
    // Skills
    $ss = $db->prepare("SELECT skill FROM idea_skills WHERE idea_id = ?");
    $ss->execute([$idea['id']]);
    $idea['skills'] = $ss->fetchAll(PDO::FETCH_COLUMN);
    // Is upvoted?
    $uv = $db->prepare("SELECT 1 FROM idea_upvotes WHERE idea_id=? AND user_id=?");
    $uv->execute([$idea['id'], $uid]);
    $idea['is_upvoted'] = (bool)$uv->fetch();
    $idea['comment_count'] = 0; // placeholder — no comments table yet
    $idea['time_ago'] = timeAgo($idea['created_at']);
}
unset($idea);

// Stats
$statsStmt = $db->query(
    "SELECT COUNT(*) AS total_ideas,
            COALESCE(SUM(upvote_count),0) AS total_upvotes,
            COALESCE(SUM(CASE WHEN status='In Progress' THEN 1 ELSE 0 END),0) AS turned_projects
     FROM ideas"
);
$stats = $statsStmt->fetch();

sendJSON([
    'items'  => $ideas,
    'total'  => $total,
    'page'   => $pag['page'],
    'stats'  => $stats,
]);
