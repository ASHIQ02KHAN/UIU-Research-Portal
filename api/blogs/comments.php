<?php
/* ============================================================
   POST /api/blogs/comments.php  — add a comment to a blog post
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

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendError('Method not allowed.', 405);
}

$body   = getJSONBody();
$pid    = (int)($body['post_id'] ?? 0);
$content = trim($body['content'] ?? '');

if (!$pid)    sendError('post_id is required.', 422);
if (!$content) sendError('comment content is required.', 422);
if (mb_strlen($content) > 2000) sendError('Comment too long (max 2000 chars).', 422);

// Verify post exists
$chk = $db->prepare("SELECT id FROM blog_posts WHERE id = ?");
$chk->execute([$pid]);
if (!$chk->fetch()) sendError('Post not found.', 404);

// Insert comment
$stmt = $db->prepare(
    "INSERT INTO blog_comments (post_id, author_id, content) VALUES (?, ?, ?)"
);
$stmt->execute([$pid, $uid, $content]);
$commentId = (int)$db->lastInsertId();

// Update comment count
$db->prepare("UPDATE blog_posts SET comment_count = comment_count + 1 WHERE id = ?")
   ->execute([$pid]);

// Add small reputation for engagement
addReputation($db, $uid, 'blog_comment', 5);

// Return the new comment with user info
$u = $db->prepare("SELECT name, initials, color FROM users WHERE id = ?");
$u->execute([$uid]);
$user = $u->fetch();

sendJSON([
    'id'       => $commentId,
    'content'  => $content,
    'author'   => $user['name'],
    'initials' => $user['initials'],
    'color'    => $user['color'],
    'time_ago' => 'Just now',
], 201);
