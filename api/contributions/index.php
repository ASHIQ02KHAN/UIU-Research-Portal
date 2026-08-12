<?php
/* ============================================================
   GET /api/contributions/index.php
   Returns contribution stats for all users (or filtered by project)
   ============================================================ */

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../includes/response.php';
require_once __DIR__ . '/../../includes/helpers.php';

setAPIHeaders();
requireAuth();

$db        = DB::connect();
$projectId = isset($_GET['project_id']) ? (int)$_GET['project_id'] : 0;

/* ── Get user list ─────────────────────────────────────────── */
if ($projectId > 0) {
    $stmt = $db->prepare(
        "SELECT u.id, u.name, u.initials, u.color, u.department
         FROM users u JOIN project_members pm ON u.id = pm.user_id
         WHERE pm.project_id = ?"
    );
    $stmt->execute([$projectId]);
} else {
    $stmt = $db->prepare("SELECT id, name, initials, color, department FROM users ORDER BY id");
    $stmt->execute();
}
$users = $stmt->fetchAll();

$memberBreakdown  = [];
$totalEdits       = 0;
$totalUploads     = 0;
$totalTasks       = 0;
$totalComments    = 0;

foreach ($users as $u) {
    $uid = $u['id'];

    /* uploads = resources + datasets */
    $s1 = $db->prepare(
        "SELECT
           (SELECT COUNT(*) FROM resources WHERE uploaded_by = ?) +
           (SELECT COUNT(*) FROM datasets  WHERE uploaded_by = ?)"
    );
    $s1->execute([$uid, $uid]);
    $uploads = (int)$s1->fetchColumn();

    /* tasks assigned to this user */
    $s2 = $db->prepare("SELECT COUNT(*) FROM tasks WHERE assignee_id = ?");
    $s2->execute([$uid]);
    $tasks = (int)$s2->fetchColumn();

    /* posts/edits: blog + ideas authored */
    $s3 = $db->prepare(
        "SELECT
           (SELECT COUNT(*) FROM blog_posts WHERE author_id = ?) +
           (SELECT COUNT(*) FROM ideas       WHERE author_id = ?)"
    );
    $s3->execute([$uid, $uid]);
    $edits = (int)$s3->fetchColumn();

    /* interactions: post_likes + idea_upvotes + event_registrations */
    $s4 = $db->prepare(
        "SELECT
           (SELECT COUNT(*) FROM post_likes          WHERE user_id = ?) +
           (SELECT COUNT(*) FROM idea_upvotes        WHERE user_id = ?) +
           (SELECT COUNT(*) FROM event_registrations WHERE user_id = ?)"
    );
    $s4->execute([$uid, $uid, $uid]);
    $comments = (int)$s4->fetchColumn();

    /* composite score */
    $score = ($uploads * 10) + ($tasks * 5) + ($edits * 15) + ($comments * 2);

    $totalEdits    += $edits;
    $totalUploads  += $uploads;
    $totalTasks    += $tasks;
    $totalComments += $comments;

    $memberBreakdown[] = [
        'student'  => $u,
        'uploads'  => $uploads,
        'tasks'    => $tasks,
        'edits'    => $edits,
        'comments' => $comments,
        'score'    => $score,
    ];
}

usort($memberBreakdown, fn($a, $b) => $b['score'] <=> $a['score']);

$maxScore = max(1, $memberBreakdown[0]['score'] ?? 1);
foreach ($memberBreakdown as &$mb) {
    $mb['normalized_score'] = round(($mb['score'] / $maxScore) * 100);
}
unset($mb);

/* ── Timeline (recent activity across platform) ─────────────── */
$tlStmt = $db->query(
    "SELECT 'upload' AS type,
            CONCAT('Uploaded resource: ', r.title) AS action,
            r.created_at,
            u.name AS who
     FROM resources r JOIN users u ON u.id = r.uploaded_by
     UNION ALL
     SELECT 'task',
            CONCAT('Was assigned task: ', t.title),
            t.created_at,
            u.name
     FROM tasks t JOIN users u ON u.id = t.assignee_id
     UNION ALL
     SELECT 'edit',
            CONCAT('Published blog: ', b.title),
            b.published_at,
            u.name
     FROM blog_posts b JOIN users u ON u.id = b.author_id
     UNION ALL
     SELECT 'comment',
            CONCAT('Posted idea: ', i.title),
            i.created_at,
            u.name
     FROM ideas i JOIN users u ON u.id = i.author_id
     ORDER BY created_at DESC
     LIMIT 10"
);
$activities = $tlStmt->fetchAll();
foreach ($activities as &$act) {
    $act['time'] = timeAgo($act['created_at']);
}
unset($act);

/* ── Available projects for dropdown ─────────────────────────── */
$pStmt = $db->query("SELECT id, title FROM projects ORDER BY created_at DESC LIMIT 20");
$projectList = $pStmt->fetchAll();

sendJSON([
    'summary'  => [
        'total_edits'    => $totalEdits,
        'total_uploads'  => $totalUploads,
        'total_tasks'    => $totalTasks,
        'total_comments' => $totalComments,
    ],
    'members'  => $memberBreakdown,
    'timeline' => $activities,
    'projects' => $projectList,
]);
