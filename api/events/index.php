<?php
/* ============================================================
   GET  /api/events/index.php  — list events
   POST /api/events/index.php  — create event
   POST /api/events/index.php?register=1  — register for event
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

/* ── POST: Create or Register ──────────────────────────────── */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $body = getJSONBody();

    // Register for event
    if (isset($body['register_id'])) {
        $eid = (int)$body['register_id'];
        $check = $db->prepare("SELECT id FROM event_registrations WHERE event_id=? AND user_id=?");
        $check->execute([$eid, $uid]);
        if ($check->fetch()) {
            sendError('Already registered for this event.', 409);
        }
        // Check capacity
        $ev = $db->prepare("SELECT max_participants, current_participants FROM events WHERE id=?");
        $ev->execute([$eid]);
        $event = $ev->fetch();
        if ($event && $event['max_participants'] && $event['current_participants'] >= $event['max_participants']) {
            sendError('Event is full.', 422);
        }
        $db->prepare("INSERT INTO event_registrations (event_id,user_id) VALUES (?,?)")->execute([$eid, $uid]);
        $db->prepare("UPDATE events SET current_participants = current_participants+1 WHERE id=?")->execute([$eid]);
        sendJSON(['registered' => true]);
    }

    // Create event
    $title    = trim($body['title']       ?? '');
    $desc     = trim($body['description'] ?? '');
    $type     = trim($body['type']        ?? 'Workshop');
    $location = trim($body['location']    ?? '');
    $date     = trim($body['date']        ?? '');
    $maxPart  = (int)($body['max_participants'] ?? 100);
    $prize    = trim($body['prize'] ?? '');
    $tags     = $body['tags'] ?? [];

    if (!$title) sendError('Event title is required.', 422);
    if (!$date)  sendError('Event date is required.', 422);

    // organizer is stored as VARCHAR (organizer name directly)
    $orgName = currentUser()['name'] ?? 'UIU';
    $stmt = $db->prepare(
        "INSERT INTO events (title, description, type, location, event_date, max_participants,
                             current_participants, prize, organizer, status)
         VALUES (?, ?, ?, ?, ?, ?, 0, ?, ?, 'open')"
    );
    $stmt->execute([$title, $desc, $type, $location, $date, $maxPart, $prize, $orgName]);
    $eid = (int)$db->lastInsertId();

    // Tags
    if (!empty($tags)) {
        $ts = $db->prepare("INSERT INTO event_tags (event_id, tag) VALUES (?,?)");
        foreach (array_slice($tags, 0, 8) as $tag) {
            if (trim($tag)) $ts->execute([$eid, trim($tag)]);
        }
    }

    addReputation($db, $uid, 'post_event', 25);
    sendJSON(['id' => $eid, 'title' => $title], 201);
}

/* ── GET: List events ─────────────────────────────────────── */
$type = trim($_GET['type'] ?? '');
$sort = trim($_GET['sort'] ?? 'upcoming');
$pag  = getPagination(12);

$where  = ['1=1'];
$params = [];

if ($type !== '' && $type !== 'all') {
    $where[]  = 'e.type = ?'; $params[] = $type;
}
if ($sort === 'upcoming') {
    $where[] = 'e.event_date >= CURDATE()';
}

$whereSQL = implode(' AND ', $where);
$orderSQL = 'e.event_date ASC';

$countStmt = $db->prepare("SELECT COUNT(*) FROM events e WHERE $whereSQL");
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();

$listStmt = $db->prepare(
    "SELECT e.id, e.title, e.description, e.type, e.location,
            e.event_date, e.max_participants, e.current_participants AS participant_count,
            e.prize, e.created_at, e.organizer
     FROM events e
     WHERE $whereSQL
     ORDER BY $orderSQL LIMIT ? OFFSET ?"
);
$listStmt->execute(array_merge($params, [$pag['per_page'], $pag['offset']]));
$events = $listStmt->fetchAll();

foreach ($events as &$ev) {
    $ts = $db->prepare("SELECT tag FROM event_tags WHERE event_id = ?");
    $ts->execute([$ev['id']]);
    $ev['tags'] = $ts->fetchAll(PDO::FETCH_COLUMN);

    // Is registered?
    $reg = $db->prepare("SELECT 1 FROM event_registrations WHERE event_id=? AND user_id=?");
    $reg->execute([$ev['id'], $uid]);
    $ev['is_registered'] = (bool)$reg->fetch();

    // Spots filled %
    $ev['fill_pct'] = $ev['max_participants']
        ? round($ev['participant_count'] / $ev['max_participants'] * 100)
        : 0;

    // Countdown seconds
    $ev['days_left'] = max(0, (int)ceil((strtotime($ev['event_date']) - time()) / 86400));
    $ev['time_ago']  = timeAgo($ev['created_at']);
}
unset($ev);

// Featured = soonest upcoming
$featStmt = $db->prepare(
    "SELECT e.id, e.title, e.description, e.type, e.location, e.event_date,
            e.max_participants, e.current_participants AS participant_count, e.prize
     FROM events e
     WHERE e.event_date >= CURDATE()
     ORDER BY e.event_date ASC LIMIT 1"
);
$featStmt->execute();
$featured = $featStmt->fetch();

sendJSON([
    'items'    => $events,
    'total'    => $total,
    'featured' => $featured,
]);
