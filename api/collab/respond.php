<?php
/* ============================================================
   POST /api/collab/respond.php
   Body: { id: collab_request_id, action: 'accepted'|'declined' }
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

$body   = getJSONBody();
$rid    = (int)($body['id']     ?? 0);
$action = trim($body['action']  ?? '');

if (!$rid)   sendError('Request ID required.', 422);
if (!in_array($action, ['accepted', 'declined'])) sendError('Action must be accepted or declined.', 422);

// Verify this request is for the current user
$stmt = $db->prepare("SELECT cr.*, u.name AS from_name, u.initials, u.color FROM collab_requests cr JOIN users u ON cr.from_user_id = u.id WHERE cr.id = ? AND cr.to_user_id = ? AND cr.status = 'pending'");
$stmt->execute([$rid, $uid]);
$req = $stmt->fetch();
if (!$req) sendError('Collaboration request not found or already handled.', 404);

// Update status
$db->prepare("UPDATE collab_requests SET status = ?, responded_at = NOW() WHERE id = ?")
   ->execute([$action, $rid]);

// Notify the requester
$msg = $action === 'accepted'
    ? (currentUser()['name'] ?? 'Someone') . ' accepted your collaboration request!'
    : (currentUser()['name'] ?? 'Someone') . ' declined your collaboration request.';

createNotification($db, $req['from_user_id'], 'collab', $msg, BASE_URL . '/messages/index.html');

// If accepted: open a DM conversation between both users
if ($action === 'accepted') {
    // Check if DM already exists
    $existingDM = $db->prepare(
        "SELECT c.id FROM conversations c
         JOIN conversation_members cm1 ON cm1.conversation_id = c.id AND cm1.user_id = ?
         JOIN conversation_members cm2 ON cm2.conversation_id = c.id AND cm2.user_id = ?
         WHERE c.type = 'dm' LIMIT 1"
    );
    $existingDM->execute([$uid, $req['from_user_id']]);
    if (!$existingDM->fetch()) {
        $db->prepare("INSERT INTO conversations (type, name, created_by) VALUES ('dm', '', ?)")
           ->execute([$uid]);
        $cid = (int)$db->lastInsertId();
        $db->prepare("INSERT INTO conversation_members (conversation_id, user_id) VALUES (?,?)")->execute([$cid, $uid]);
        $db->prepare("INSERT INTO conversation_members (conversation_id, user_id) VALUES (?,?)")->execute([$cid, $req['from_user_id']]);
    }
    addReputation($db, $uid, 'collab_accepted', 10);
}

sendJSON(['action' => $action, 'request_id' => $rid]);
