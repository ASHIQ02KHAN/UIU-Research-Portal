<?php
/* ============================================================
   GET  /api/resources/index.php  — list resources
   POST /api/resources/index.php  — create resource (metadata only)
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

/* ── POST: Create resource (metadata + optional file) ───────── */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Support both FormData (with file) and JSON (metadata only)
    $isFormData = !empty($_FILES) || !empty($_POST);

    if ($isFormData) {
        $title    = trim($_POST['title']    ?? '');
        $type     = trim($_POST['type']     ?? 'PDF');
        $category = trim($_POST['category'] ?? 'General');
        $tagsRaw  = $_POST['tags'] ?? '[]';
        $tags     = is_array($tagsRaw) ? $tagsRaw : (json_decode($tagsRaw, true) ?: []);
        $projId   = !empty($_POST['project_id']) ? (int)$_POST['project_id'] : null;
    } else {
        $body     = getJSONBody();
        $title    = trim($body['title']    ?? '');
        $type     = trim($body['type']     ?? 'PDF');
        $category = trim($body['category'] ?? 'General');
        $tags     = $body['tags'] ?? [];
        $projId   = !empty($body['project_id']) ? (int)$body['project_id'] : null;
    }

    if (!$title) sendError('Resource title is required.', 422);

    // Handle optional file upload
    $filePath = null;
    $fileSize = null;
    if (isset($_FILES['file']) && $_FILES['file']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = __DIR__ . '/../../uploads/resources/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
        $origName = basename($_FILES['file']['name']);
        $ext      = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        $allowed  = ['pdf','doc','docx','ppt','pptx','txt','md','zip','xlsx'];
        if (!in_array($ext, $allowed)) sendError('File type not allowed.', 422);
        $newName  = 'res_' . $uid . '_' . time() . '.' . $ext;
        if (move_uploaded_file($_FILES['file']['tmp_name'], $uploadDir . $newName)) {
            $filePath = '/uiu-portal/uploads/resources/' . $newName;
            $fileSize = $_FILES['file']['size'];
        }
    }

    $stmt = $db->prepare(
        "INSERT INTO resources (title, type, category, uploaded_by, project_id, file_path, file_size, download_count, rating)
         VALUES (?, ?, ?, ?, ?, ?, ?, 0, 0)"
    );
    $stmt->execute([$title, $type, $category, $uid, $projId, $filePath, $fileSize]);
    $rid = (int)$db->lastInsertId();

    // Tags
    if (!empty($tags) && is_array($tags)) {
        $ts = $db->prepare("INSERT INTO resource_tags (resource_id, tag) VALUES (?,?)");
        foreach (array_slice($tags, 0, 10) as $tag) {
            if (trim($tag)) $ts->execute([$rid, trim($tag)]);
        }
    }

    // Reputation
    addReputation($db, $uid, 'upload_resource', 20);
    createNotification($db, $uid, 'resource', "Resource \"$title\" uploaded!", BASE_URL . '/resources/index.html');

    $stmt = $db->prepare("SELECT * FROM resources WHERE id = ?");
    $stmt->execute([$rid]);
    sendJSON($stmt->fetch(), 201);
}

/* ── GET: List resources ─────────────────────────────────── */
$search   = trim($_GET['search']   ?? '');
$category = trim($_GET['category'] ?? '');
$type     = trim($_GET['type']     ?? '');
$sort     = trim($_GET['sort']     ?? 'downloads'); // downloads | newest | rating
$pag      = getPagination(12);

$where  = ['1=1'];
$params = [];

if ($search !== '') {
    $where[]  = '(r.title LIKE ? OR r.category LIKE ? OR u.name LIKE ?)';
    $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%";
}
if ($category !== '' && $category !== 'all') {
    $where[]  = 'r.category = ?'; $params[] = $category;
}
if ($type !== '') {
    $where[]  = 'r.type = ?'; $params[] = $type;
}

$whereSQL = implode(' AND ', $where);
$orderSQL = match($sort) {
    'newest'  => 'r.created_at DESC',
    'rating'  => 'r.rating DESC',
    default   => 'r.download_count DESC',
};

$countStmt = $db->prepare(
    "SELECT COUNT(*) FROM resources r LEFT JOIN users u ON r.uploaded_by = u.id WHERE $whereSQL"
);
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();

$listStmt = $db->prepare(
    "SELECT r.id, r.title, r.type, r.category, r.download_count, r.rating,
            r.file_path, r.file_size, r.created_at,
            u.name AS author, u.initials AS author_initials, u.color AS author_color
     FROM resources r
     LEFT JOIN users u ON r.uploaded_by = u.id
     WHERE $whereSQL
     ORDER BY $orderSQL LIMIT ? OFFSET ?"
);
$listStmt->execute(array_merge($params, [$pag['per_page'], $pag['offset']]));
$resources = $listStmt->fetchAll();

foreach ($resources as &$r) {
    $ts = $db->prepare("SELECT tag FROM resource_tags WHERE resource_id = ?");
    $ts->execute([$r['id']]);
    $r['tags'] = $ts->fetchAll(PDO::FETCH_COLUMN);
    // file_size may be an int (bytes) or a human-readable string from seed data
    $fs = $r['file_size'] ?? null;
    $r['size'] = $fs ? (is_numeric($fs) ? formatFileSize((int)$fs) : $fs) : 'N/A';
    $r['time_ago'] = timeAgo($r['created_at']);
}
unset($r);

// Stats row
$statsStmt = $db->query(
    "SELECT COUNT(*) AS total,
            COALESCE(SUM(download_count),0) AS total_downloads,
            COUNT(DISTINCT uploaded_by) AS contributors
     FROM resources"
);
$stats = $statsStmt->fetch();

sendJSON([
    'items'       => $resources,
    'total'       => $total,
    'page'        => $pag['page'],
    'per_page'    => $pag['per_page'],
    'stats'       => $stats,
]);
