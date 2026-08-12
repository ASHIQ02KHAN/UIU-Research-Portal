<?php
/* ============================================================
   GET  /api/datasets/index.php        — list datasets
   POST /api/datasets/index.php        — create dataset
   POST /api/datasets/star.php (alt)   — star a dataset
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

/* ── POST: Create or Star ─────────────────────────────────── */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $isFormData = !empty($_FILES) || !empty($_POST);

    if ($isFormData) {
        // Check for star action in POST
        $starId = (int)($_POST['star_id'] ?? 0);
    } else {
        $body   = getJSONBody();
        $starId = (int)($body['star_id'] ?? 0);
    }

    // Star action
    if ($starId) {
        $check = $db->prepare("SELECT id FROM dataset_stars WHERE dataset_id=? AND user_id=?");
        $check->execute([$starId, $uid]);
        if ($check->fetch()) {
            $db->prepare("DELETE FROM dataset_stars WHERE dataset_id=? AND user_id=?")->execute([$starId, $uid]);
            $db->prepare("UPDATE datasets SET star_count = GREATEST(star_count-1,0) WHERE id=?")->execute([$starId]);
            sendJSON(['starred' => false]);
        } else {
            $db->prepare("INSERT INTO dataset_stars (dataset_id,user_id) VALUES (?,?)")->execute([$starId,$uid]);
            $db->prepare("UPDATE datasets SET star_count = star_count+1 WHERE id=?")->execute([$starId]);
            sendJSON(['starred' => true]);
        }
    }

    // Create dataset — support FormData or JSON
    if ($isFormData) {
        $title   = trim($_POST['title']       ?? '');
        $desc    = trim($_POST['description'] ?? '');
        $type    = trim($_POST['type']        ?? 'Dataset');
        $license = trim($_POST['license']     ?? 'CC BY 4.0');
        $tagsRaw = $_POST['tags'] ?? '[]';
        $tags    = is_array($tagsRaw) ? $tagsRaw : (json_decode($tagsRaw, true) ?: []);
    } else {
        $title   = trim($body['title']       ?? '');
        $desc    = trim($body['description'] ?? '');
        $type    = trim($body['type']        ?? 'Dataset');
        $license = trim($body['license']     ?? 'CC BY 4.0');
        $tags    = $body['tags'] ?? [];
    }

    if (!$title) sendError('Title is required.', 422);

    // Handle optional file upload
    $filePath = null; $fileSize = null;
    if (isset($_FILES['file']) && $_FILES['file']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = __DIR__ . '/../../uploads/datasets/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
        $origName = basename($_FILES['file']['name']);
        $ext      = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        $allowed  = ['csv','zip','json','py','ipynb','pkl','xlsx','txt','tsv','gz'];
        if (!in_array($ext, $allowed)) sendError('File type not allowed. Use CSV, ZIP, JSON, PY, etc.', 422);
        $newName  = 'ds_' . $uid . '_' . time() . '.' . $ext;
        if (move_uploaded_file($_FILES['file']['tmp_name'], $uploadDir . $newName)) {
            $filePath = '/uiu-portal/uploads/datasets/' . $newName;
            $fileSize = $_FILES['file']['size'];
        }
    }

    $stmt = $db->prepare(
        "INSERT INTO datasets (title, description, type, license, uploaded_by, download_count, star_count, version, file_size, file_path)
         VALUES (?, ?, ?, ?, ?, 0, 0, 'v1.0', ?, ?)"
    );
    $stmt->execute([$title, $desc, $type, $license, $uid, $fileSize, $filePath]);
    $did = (int)$db->lastInsertId();

    // Tags
    if (!empty($tags)) {
        $ts = $db->prepare("INSERT INTO dataset_tags (dataset_id, tag) VALUES (?,?)");
        foreach (array_slice($tags, 0, 10) as $tag) {
            if (trim($tag)) $ts->execute([$did, trim($tag)]);
        }
    }

    addReputation($db, $uid, 'upload_dataset', 30);
    createNotification($db, $uid, 'resource', "Dataset \"$title\" uploaded!", BASE_URL . '/datasets/index.html');

    $stmt = $db->prepare("SELECT * FROM datasets WHERE id = ?");
    $stmt->execute([$did]);
    sendJSON($stmt->fetch(), 201);
}

/* ── GET: List datasets ──────────────────────────────────── */
$search = trim($_GET['search'] ?? '');
$type   = trim($_GET['type']   ?? '');
$pag    = getPagination(12);

$where  = ['1=1'];
$params = [];

if ($search !== '') {
    $where[]  = '(d.title LIKE ? OR d.description LIKE ? OR u.name LIKE ?)';
    $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%";
}
if ($type !== '' && $type !== 'all') {
    $where[]  = 'd.type = ?'; $params[] = $type;
}

$whereSQL = implode(' AND ', $where);

$countStmt = $db->prepare(
    "SELECT COUNT(*) FROM datasets d LEFT JOIN users u ON d.uploaded_by = u.id WHERE $whereSQL"
);
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();

$listStmt = $db->prepare(
    "SELECT d.id, d.title, d.description, d.type, d.license, d.version,
            d.download_count, d.star_count AS stars, d.file_size, d.created_at,
            u.name AS author, u.initials AS author_initials, u.color AS author_color
     FROM datasets d
     LEFT JOIN users u ON d.uploaded_by = u.id
     WHERE $whereSQL
     ORDER BY d.star_count DESC, d.download_count DESC
     LIMIT ? OFFSET ?"
);
$listStmt->execute(array_merge($params, [$pag['per_page'], $pag['offset']]));
$datasets = $listStmt->fetchAll();

foreach ($datasets as &$d) {
    $ts = $db->prepare("SELECT tag FROM dataset_tags WHERE dataset_id = ?");
    $ts->execute([$d['id']]);
    $d['tags'] = $ts->fetchAll(PDO::FETCH_COLUMN);
    // file_size may be stored as a human-readable string (e.g. "45 MB") or null
    $fs = $d['file_size'] ?? null;
    $d['size'] = $fs ? (is_numeric($fs) ? formatFileSize((int)$fs) : $fs) : 'N/A';
    $d['time_ago'] = timeAgo($d['created_at']);

    // Is starred by current user?
    $st = $db->prepare("SELECT 1 FROM dataset_stars WHERE dataset_id=? AND user_id=?");
    $st->execute([$d['id'], $uid]);
    $d['is_starred'] = (bool)$st->fetch();
}
unset($d);

// Stats
$statsStmt = $db->query(
    "SELECT COUNT(*) AS total,
            COALESCE(SUM(download_count),0) AS total_downloads,
            COALESCE(SUM(star_count),0) AS total_stars,
            0 AS total_gb
     FROM datasets"
);
$stats = $statsStmt->fetch();

sendJSONPaginated($datasets, $total, $pag['page'], $pag['per_page'], ['stats' => $stats]);
