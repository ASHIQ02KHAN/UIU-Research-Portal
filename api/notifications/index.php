<?php
/* ============================================================
   GET /api/notifications/index.php   — list + unread count
   PUT /api/notifications/index.php   — mark read (single or all)
   ============================================================ */

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../includes/response.php';
require_once __DIR__ . '/../../includes/helpers.php';

setAPIHeaders();
requireAuth();

$db  = DB::connect();
$uid = currentUserId();

/* ── PUT: Mark notification(s) as read ────────────────────── */
if ($_SERVER['REQUEST_METHOD'] === 'PUT') {
    $body = getJSONBody();
    $nid  = (int)($body['notification_id'] ?? 0);
    $all  = (bool)($body['mark_all'] ?? false);

    if ($all) {
        $db->prepare("UPDATE notifications SET is_read=1 WHERE user_id=?")->execute([$uid]);
        sendJSON(['marked' => 'all']);
    } elseif ($nid) {
        $db->prepare("UPDATE notifications SET is_read=1 WHERE id=? AND user_id=?")->execute([$nid, $uid]);
        sendJSON(['marked' => $nid]);
    } else {
        sendError('notification_id or mark_all required.', 422);
    }
}

/* ── GET: List notifications ──────────────────────────────── */
$onlyUnread = isset($_GET['unread']) && $_GET['unread'] === '1';
$limit      = min((int)($_GET['limit'] ?? 30), 100);

$where  = $onlyUnread ? 'WHERE n.user_id=? AND n.is_read=0' : 'WHERE n.user_id=?';
$stmt   = $db->prepare(
    "SELECT n.id, n.type, n.message, n.link, n.is_read, n.created_at
     FROM notifications n
     $where
     ORDER BY n.created_at DESC
     LIMIT ?"
);
$stmt->execute([$uid, $limit]);
$notifications = $stmt->fetchAll();

foreach ($notifications as &$n) {
    $n['time_ago'] = timeAgo($n['created_at']);
    $n['is_read']  = (bool)$n['is_read'];
}
unset($n);

// Unread count
$unreadStmt = $db->prepare("SELECT COUNT(*) FROM notifications WHERE user_id=? AND is_read=0");
$unreadStmt->execute([$uid]);
$unreadCount = (int)$unreadStmt->fetchColumn();

sendJSON([
    'notifications' => $notifications,
    'unread_count'  => $unreadCount,
    'total'         => count($notifications),
]);
