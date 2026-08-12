<?php
/* ============================================================
   GET  /api/messages/index.php            — list conversations
   GET  /api/messages/index.php?convo_id=N — load thread
   POST /api/messages/index.php            — send message
   POST /api/messages/index.php (new_dm)   — start new DM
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
$me  = currentUser();

/* ── POST: Send message or start new DM ──────────────────── */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $body = getJSONBody();

    // Start a new DM with another user
    if (isset($body['new_dm_user_id'])) {
        $otherId = (int)$body['new_dm_user_id'];
        if ($otherId === $uid) sendError('Cannot message yourself.', 422);

        // Check if DM already exists between these two
        $existing = $db->prepare(
            "SELECT c.id FROM conversations c
             JOIN conversation_members cm1 ON cm1.conversation_id = c.id AND cm1.user_id = ?
             JOIN conversation_members cm2 ON cm2.conversation_id = c.id AND cm2.user_id = ?
             WHERE c.type = 'dm' LIMIT 1"
        );
        $existing->execute([$uid, $otherId]);
        $row = $existing->fetch();

        if ($row) {
            sendJSON(['conversation_id' => $row['id'], 'existing' => true]);
        }

        // Create new DM conversation
        $db->prepare(
            "INSERT INTO conversations (type, name, created_by) VALUES ('dm', '', ?)"
        )->execute([$uid]);
        $cid = (int)$db->lastInsertId();

        $db->prepare("INSERT INTO conversation_members (conversation_id, user_id) VALUES (?,?)")->execute([$cid, $uid]);
        $db->prepare("INSERT INTO conversation_members (conversation_id, user_id) VALUES (?,?)")->execute([$cid, $otherId]);

        // Optional: send initial message
        if (!empty($body['content'])) {
            $db->prepare(
                "INSERT INTO messages (conversation_id, sender_id, content) VALUES (?,?,?)"
            )->execute([$cid, $uid, trim($body['content'])]);
        }

        sendJSON(['conversation_id' => $cid, 'existing' => false], 201);
    }

    // Send message to existing conversation
    $cid     = (int)($body['conversation_id'] ?? 0);
    $content = trim($body['content'] ?? '');

    if (!$cid)     sendError('conversation_id required.', 422);
    if (!$content) sendError('Message content required.', 422);

    // Verify membership
    $check = $db->prepare("SELECT 1 FROM conversation_members WHERE conversation_id=? AND user_id=?");
    $check->execute([$cid, $uid]);
    if (!$check->fetch()) sendError('Not a member of this conversation.', 403);

    $stmt = $db->prepare(
        "INSERT INTO messages (conversation_id, sender_id, content) VALUES (?,?,?)"
    );
    $stmt->execute([$cid, $uid, $content]);
    $mid = (int)$db->lastInsertId();

    // Notify other members
    $members = $db->prepare(
        "SELECT user_id FROM conversation_members WHERE conversation_id=? AND user_id != ?"
    );
    $members->execute([$cid, $uid]);
    foreach ($members->fetchAll(PDO::FETCH_COLUMN) as $memberId) {
        createNotification(
            $db, $memberId, 'message',
            ($me['name'] ?? 'Someone') . ': ' . mb_substr($content, 0, 60),
            BASE_URL . '/messages/index.html'
        );
    }

    sendJSON([
        'id'              => $mid,
        'conversation_id' => $cid,
        'sender_id'       => $uid,
        'sender'          => $me['name'] ?? 'You',
        'sender_initials' => $me['initials'] ?? '?',
        'sender_color'    => $me['color'] ?? 'accent',
        'content'         => $content,
        'sent_at'         => date('Y-m-d H:i:s'),
        'time_fmt'        => date('g:i A'),
    ], 201);
}

/* ── GET: Load thread OR conversation list ──────────────── */
$convoId = (int)($_GET['convo_id'] ?? 0);

if ($convoId) {
    /* ---- Load messages in a conversation ---- */

    // Verify membership
    $check = $db->prepare("SELECT 1 FROM conversation_members WHERE conversation_id=? AND user_id=?");
    $check->execute([$convoId, $uid]);
    if (!$check->fetch()) sendError('Not a member of this conversation.', 403);

    $since  = (int)($_GET['since_id'] ?? 0); // for polling: only return msgs after this ID
    $limit  = min((int)($_GET['limit'] ?? 50), 100);

    $where  = $since ? 'WHERE m.conversation_id=? AND m.id > ?' : 'WHERE m.conversation_id=?';
    $params = $since ? [$convoId, $since] : [$convoId];

    $stmt = $db->prepare(
        "SELECT m.id, m.content, m.sent_at,
                u.id AS sender_id, u.name AS sender, u.initials AS sender_initials, u.color AS sender_color
         FROM messages m
         JOIN users u ON m.sender_id = u.id
         $where
         ORDER BY m.sent_at ASC, m.id ASC
         LIMIT ?"
    );
    $stmt->execute(array_merge($params, [$limit]));
    $messages = $stmt->fetchAll();

    foreach ($messages as &$msg) {
        $msg['is_mine']  = ($msg['sender_id'] == $uid);
        $msg['time_fmt'] = date('g:i A', strtotime($msg['sent_at']));
    }
    unset($msg);

    // Conversation info (other member for DMs)
    $convInfo = $db->prepare(
        "SELECT c.id, c.type, c.name FROM conversations c WHERE c.id=?"
    );
    $convInfo->execute([$convoId]);
    $convo = $convInfo->fetch();

    $members = $db->prepare(
        "SELECT u.id, u.name, u.initials, u.color
         FROM conversation_members cm
         JOIN users u ON cm.user_id = u.id
         WHERE cm.conversation_id=?"
    );
    $members->execute([$convoId]);
    $convo['members'] = $members->fetchAll();

    sendJSON([
        'conversation' => $convo,
        'messages'     => $messages,
    ]);
}

/* ---- List all conversations for current user ---- */
$convos = $db->prepare(
    "SELECT c.id, c.type, c.name, c.created_at,
            (SELECT m.content FROM messages m WHERE m.conversation_id = c.id ORDER BY m.sent_at DESC, m.id DESC LIMIT 1) AS last_message,
            (SELECT m.sent_at FROM messages m WHERE m.conversation_id = c.id ORDER BY m.sent_at DESC, m.id DESC LIMIT 1) AS last_sent_at
     FROM conversations c
     JOIN conversation_members cm ON cm.conversation_id = c.id
     WHERE cm.user_id = ?
     ORDER BY last_sent_at DESC, c.created_at DESC"
);
$convos->execute([$uid]);
$list = $convos->fetchAll();

foreach ($list as &$c) {
    // For DMs: get the other person's info
    if ($c['type'] === 'dm') {
        $other = $db->prepare(
            "SELECT u.id, u.name, u.initials, u.color
             FROM conversation_members cm
             JOIN users u ON cm.user_id = u.id
             WHERE cm.conversation_id = ? AND cm.user_id != ?
             LIMIT 1"
        );
        $other->execute([$c['id'], $uid]);
        $c['other_user'] = $other->fetch();
        $c['display_name']     = $c['other_user']['name']     ?? 'Unknown';
        $c['display_initials'] = $c['other_user']['initials'] ?? '?';
        $c['display_color']    = $c['other_user']['color']    ?? 'purple';
    } else {
        $c['display_name']     = $c['name'] ?: 'Group Chat';
        $c['display_initials'] = mb_substr(
            implode('', array_map(fn($w) => $w[0], explode(' ', $c['display_name']))),
            0, 2
        );
        $c['display_color'] = 'accent';
        // Member count
        $mc = $db->prepare("SELECT COUNT(*) FROM conversation_members WHERE conversation_id=?");
        $mc->execute([$c['id']]);
        $c['member_count'] = (int)$mc->fetchColumn();
    }

    $c['time_fmt']    = $c['last_sent_at'] ? timeAgo($c['last_sent_at']) : 'No messages';
    $c['last_preview'] = $c['last_message']
        ? mb_substr($c['last_message'], 0, 50) . (mb_strlen($c['last_message']) > 50 ? '…' : '')
        : 'No messages yet';
    $c['unread']      = 0; // unread tracking future enhancement
}
unset($c);

// Also return list of all users for "New Message" feature
$users = $db->prepare(
    "SELECT id, name, initials, color, department FROM users WHERE id != ? ORDER BY name LIMIT 50"
);
$users->execute([$uid]);

sendJSON([
    'conversations' => $list,
    'users'         => $users->fetchAll(),
]);
