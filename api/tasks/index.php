<?php
/* ============================================================
   GET  /api/tasks/index.php?project_id=X  — list tasks
   POST /api/tasks/index.php               — create task
   PUT  /api/tasks/index.php               — update task status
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

/* ── PUT: Move task to new status (Kanban drag) ──────────── */
if ($_SERVER['REQUEST_METHOD'] === 'PUT') {
    $body      = getJSONBody();
    $taskId    = (int)($body['id']     ?? 0);
    $newStatus = trim($body['status']  ?? '');

    $allowed = ['todo', 'in_progress', 'done'];
    if (!in_array($newStatus, $allowed)) sendError('Invalid status.', 422);
    if (!$taskId) sendError('Task ID required.', 422);

    // Verify membership
    $check = $db->prepare(
        "SELECT t.id FROM tasks t
         JOIN project_members pm ON t.project_id = pm.project_id
         WHERE t.id = ? AND pm.user_id = ?"
    );
    $check->execute([$taskId, $uid]);
    if (!$check->fetch()) sendError('Task not found or access denied.', 404);

    $db->prepare("UPDATE tasks SET status = ?, updated_at = NOW() WHERE id = ?")
       ->execute([$newStatus, $taskId]);

    // Update project progress
    $proj = $db->prepare("SELECT project_id FROM tasks WHERE id = ?");
    $proj->execute([$taskId]);
    $projectId = (int)$proj->fetchColumn();
    if ($projectId) {
        $totStmt = $db->prepare("SELECT COUNT(*) FROM tasks WHERE project_id = ?");
        $totStmt->execute([$projectId]);
        $total = (int)$totStmt->fetchColumn();
        $doneStmt = $db->prepare("SELECT COUNT(*) FROM tasks WHERE project_id = ? AND status = 'done'");
        $doneStmt->execute([$projectId]);
        $done = (int)$doneStmt->fetchColumn();
        $progress = $total > 0 ? round(($done / $total) * 100) : 0;
        $db->prepare("UPDATE projects SET progress = ? WHERE id = ?")->execute([$progress, $projectId]);
    }

    sendJSON(['id' => $taskId, 'status' => $newStatus, 'message' => 'Task updated.']);
}

/* ── POST: Create task ───────────────────────────────────── */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $body      = getJSONBody();
    $projectId = (int)($body['project_id'] ?? 0);
    $title     = trim($body['title']       ?? '');
    $priority  = trim($body['priority']    ?? 'medium');
    $assignee  = (int)($body['assignee_id'] ?? $uid);
    $dueDate   = trim($body['due_date']    ?? '');

    if (!$title)     sendError('Task title is required.', 422);
    if (!$projectId) sendError('Project ID is required.', 422);

    // Verify user is member of this project
    $mem = $db->prepare("SELECT 1 FROM project_members WHERE project_id=? AND user_id=?");
    $mem->execute([$projectId, $uid]);
    if (!$mem->fetch()) sendError('You are not a member of this project.', 403);

    $stmt = $db->prepare(
        "INSERT INTO tasks (project_id, title, status, priority, assignee_id, due_date, created_by)
         VALUES (?, ?, 'todo', ?, ?, ?, ?)"
    );
    $stmt->execute([$projectId, $title, $priority, $assignee ?: null,
        $dueDate ?: null, $uid]);
    $taskId = (int)$db->lastInsertId();

    // Notify assignee if different from creator
    if ($assignee && $assignee !== $uid) {
        createNotification($db, $assignee, 'project',
            "You have been assigned a new task: \"$title\"",
            BASE_URL . "/projects/workspace.html?id=$projectId");
    }

    $stmt = $db->prepare(
        "SELECT t.*, u.name AS assignee_name, u.initials AS assignee_initials, u.color AS assignee_color
         FROM tasks t LEFT JOIN users u ON t.assignee_id = u.id WHERE t.id = ?"
    );
    $stmt->execute([$taskId]);
    sendJSON($stmt->fetch(), 201);
}

/* ── GET: List tasks for a project ───────────────────────── */
$projectId = (int)($_GET['project_id'] ?? 0);
if (!$projectId) sendError('project_id is required.', 422);

// Verify membership
$mem = $db->prepare("SELECT 1 FROM project_members WHERE project_id=? AND user_id=?");
$mem->execute([$projectId, $uid]);
if (!$mem->fetch()) sendError('Access denied.', 403);

$stmt = $db->prepare(
    "SELECT t.id, t.title, t.status, t.priority, t.due_date, t.description,
            u.name AS assignee_name, u.initials AS assignee_initials,
            u.color AS assignee_color, u.id AS assignee_id
     FROM tasks t
     LEFT JOIN users u ON t.assignee_id = u.id
     WHERE t.project_id = ?
     ORDER BY FIELD(t.priority,'high','medium','low'), t.due_date ASC"
);
$stmt->execute([$projectId]);
$all = $stmt->fetchAll();

// Group by status
$grouped = ['todo' => [], 'in_progress' => [], 'done' => []];
foreach ($all as $task) {
    $grouped[$task['status']][] = $task;
}

sendJSON(['tasks' => $grouped, 'total' => count($all)]);
