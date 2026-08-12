<?php
/* ============================================================
   POST /api/collab/send.php
   Body: { to_user_id, message }
   Send a collaboration request to another user
   ============================================================ */

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/constants.php';
require_once __DIR__ . '/../../includes/auth_check.php';
require_once __DIR__ . '/../../includes/response.php';
require_once __DIR__ . '/../../includes/helpers.php';

setAPIHeaders();
requireMethod('POST');
requireAuth();

$db  = DB::connect();
$uid = currentUserId();

$body      = getJSONBody();
$toUserId  = (int)($body['to_user_id'] ?? 0);
$message   = trim($body['message'] ?? '');

if (!$toUserId)       sendError('to_user_id is required.', 422);
if ($toUserId === $uid) sendError('Cannot send request to yourself.', 422);

// Check target exists
$target = $db->prepare("SELECT id, name FROM users WHERE id = ? AND is_active = 1");
$target->execute([$toUserId]);
$targetUser = $target->fetch();
if (!$targetUser) sendError('User not found.', 404);

// Check for existing pending request
$existing = $db->prepare(
    "SELECT id FROM collab_requests WHERE from_user_id = ? AND to_user_id = ? AND status = 'pending'"
);
$existing->execute([$uid, $toUserId]);
if ($existing->fetch()) sendError('You already have a pending request to this user.', 409);

// Insert request
$db->prepare(
    "INSERT INTO collab_requests (from_user_id, to_user_id, message) VALUES (?, ?, ?)"
)->execute([$uid, $toUserId, $message]);

$reqId = (int)$db->lastInsertId();
$me    = currentUser();

// Notify the target user
createNotification(
    $db, $toUserId, 'collab',
    ($me['name'] ?? 'Someone') . ' sent you a collaboration request!',
    BASE_URL . '/dashboard/index.html'
);

addReputation($db, $uid, 'collab_sent', 5);

sendJSON(['id' => $reqId, 'message' => 'Collaboration request sent!'], 201);
