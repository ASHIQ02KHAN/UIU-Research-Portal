<?php
/* ============================================================
   GET /api/reputation/index.php
   Returns current user's reputation history, score, and the global leaderboard.
   ============================================================ */

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../includes/response.php';
require_once __DIR__ . '/../../includes/helpers.php';

setAPIHeaders();
requireAuth();

$db  = DB::connect();
$uid = currentUserId();

// 1. My Reputation Summary
$stmt = $db->prepare("SELECT COALESCE(SUM(points), 0) FROM reputation_log WHERE user_id=?");
$stmt->execute([$uid]);
$myTotalPoints = (int)$stmt->fetchColumn();

// Points this week
$stmt = $db->prepare("SELECT COALESCE(SUM(points), 0) FROM reputation_log WHERE user_id=? AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)");
$stmt->execute([$uid]);
$myWeeklyPoints = (int)$stmt->fetchColumn();

// 2. Points History (Last 50)
$stmt = $db->prepare(
    "SELECT action, points, created_at
     FROM reputation_log
     WHERE user_id=?
     ORDER BY created_at DESC LIMIT 50"
);
$stmt->execute([$uid]);
$history = $stmt->fetchAll();

foreach ($history as &$h) {
    $h['date'] = timeAgo($h['created_at']);
}
unset($h);

// 3. Global Leaderboard
// Calculate total points for all users
$stmt = $db->prepare(
    "SELECT u.id, u.name, u.initials, u.color, u.department,
            COALESCE(SUM(r.points), 0) as total_points
     FROM users u
     LEFT JOIN reputation_log r ON u.id = r.user_id
     GROUP BY u.id
     ORDER BY total_points DESC, u.id ASC"
);
$stmt->execute();
$leaderboard = $stmt->fetchAll();

$myRank = 0;
$totalUsers = count($leaderboard);

foreach ($leaderboard as $index => &$entry) {
    $entry['rank'] = $index + 1;
    $entry['total_points'] = (int)$entry['total_points'];
    $entry['change'] = 'same'; // Static for now, could be dynamic if we tracked previous week ranks
    
    if ($entry['id'] == $uid) {
        $myRank = $entry['rank'];
    }
}
unset($entry);

$topPercent = $totalUsers > 0 ? round(($myRank / $totalUsers) * 100) : 100;
if ($topPercent < 1) $topPercent = 1;

sendJSON([
    'my_stats' => [
        'total_points'  => $myTotalPoints,
        'weekly_points' => $myWeeklyPoints,
        'rank'          => $myRank,
        'top_percent'   => $topPercent
    ],
    'history'     => $history,
    'leaderboard' => $leaderboard
]);
