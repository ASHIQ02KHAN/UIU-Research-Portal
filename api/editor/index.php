<?php
/* ============================================================
   GET  /api/editor/index.php   — load latest document
   POST /api/editor/index.php   — save/update document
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

/* ── POST: Save / create document ──────────────────────────── */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $body      = getJSONBody();
    $id        = !empty($body['id']) ? (int)$body['id'] : null;
    $title     = trim($body['title']     ?? 'Untitled Document');
    $content   = $body['content']   ?? '';
    $wordCount = (int)($body['word_count'] ?? 0);

    if ($id) {
        // Update existing — verify ownership
        $own = $db->prepare("SELECT id FROM documents WHERE id = ? AND user_id = ?");
        $own->execute([$id, $uid]);
        if (!$own->fetch()) sendError('Document not found.', 404);

        $db->prepare("UPDATE documents SET title=?, content=?, word_count=?, updated_at=NOW() WHERE id=?")
           ->execute([$title, $content, $wordCount, $id]);
    } else {
        // Create new
        $db->prepare("INSERT INTO documents (user_id, title, content, word_count) VALUES (?,?,?,?)")
           ->execute([$uid, $title, $content, $wordCount]);
        $id = (int)$db->lastInsertId();
    }

    $stmt = $db->prepare("SELECT id, title, word_count, created_at, updated_at FROM documents WHERE id=?");
    $stmt->execute([$id]);
    sendJSON($stmt->fetch(), 200);
}

/* ── GET: Load most recent document for user ──────────────── */
$stmt = $db->prepare(
    "SELECT id, title, content, word_count, created_at, updated_at
     FROM documents WHERE user_id = ?
     ORDER BY updated_at DESC LIMIT 1"
);
$stmt->execute([$uid]);
$doc = $stmt->fetch();

if (!$doc) {
    // Return empty response — no doc yet
    sendJSON(null);
}

sendJSON($doc);
