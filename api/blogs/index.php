<?php
/* ============================================================
   GET  /api/blogs/index.php  — list blog posts
   POST /api/blogs/index.php  — create blog post
   PUT  /api/blogs/index.php  — like/unlike a post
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

/* ── PUT: Like / Unlike ────────────────────────────────────── */
if ($_SERVER['REQUEST_METHOD'] === 'PUT') {
    $body = getJSONBody();
    $pid  = (int)($body['post_id'] ?? 0);
    if (!$pid) sendError('post_id required.', 422);

    $check = $db->prepare("SELECT id FROM post_likes WHERE post_id=? AND user_id=?");
    $check->execute([$pid, $uid]);
    if ($check->fetch()) {
        $db->prepare("DELETE FROM post_likes WHERE post_id=? AND user_id=?")->execute([$pid, $uid]);
        $db->prepare("UPDATE blog_posts SET like_count = GREATEST(like_count-1,0) WHERE id=?")->execute([$pid]);
        sendJSON(['liked' => false]);
    } else {
        $db->prepare("INSERT INTO post_likes (post_id,user_id) VALUES (?,?)")->execute([$pid, $uid]);
        $db->prepare("UPDATE blog_posts SET like_count = like_count+1 WHERE id=?")->execute([$pid]);
        sendJSON(['liked' => true]);
    }
}

/* ── POST: Create blog post ────────────────────────────────── */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $body     = getJSONBody();
    $title    = trim($body['title']    ?? '');
    $content  = trim($body['content']  ?? '');
    $category = trim($body['category'] ?? 'Research Summary');
    $tags     = $body['tags'] ?? [];

    if (!$title)   sendError('Title is required.', 422);
    if (!$content) sendError('Content is required.', 422);

    // Estimate read time (avg 200 wpm)
    $wordCount = str_word_count(strip_tags($content));
    $readTime  = max(1, round($wordCount / 200)) . ' min read';

    $stmt = $db->prepare(
        "INSERT INTO blog_posts (title, content, category, author_id, read_time, like_count, comment_count)
         VALUES (?, ?, ?, ?, ?, 0, 0)"
    );
    $stmt->execute([$title, $content, $category, $uid, $readTime]);
    $postId = (int)$db->lastInsertId();

    // Tags
    if (!empty($tags)) {
        $ts = $db->prepare("INSERT INTO blog_tags (post_id, tag) VALUES (?,?)");
        foreach (array_slice($tags, 0, 8) as $tag) {
            if (trim($tag)) $ts->execute([$postId, trim($tag)]);
        }
    }

    addReputation($db, $uid, 'blog_publish', 50);
    createNotification($db, $uid, 'blog', "Blog post \"$title\" published!", BASE_URL . '/blog/index.html');

    sendJSON(['id' => $postId, 'title' => $title], 201);
}

/* ── GET: Single blog post by ?id=N ──────────────────────── */
if (isset($_GET['id']) && (int)$_GET['id'] > 0) {
    $pid = (int)$_GET['id'];

    $stmt = $db->prepare(
        "SELECT b.id, b.title, b.content, b.category, b.read_time,
                b.like_count, b.comment_count, b.published_at AS created_at,
                u.id AS author_id, u.name AS author, u.initials AS author_initials,
                u.color AS author_color, u.department AS author_dept, u.bio AS author_bio
         FROM blog_posts b
         LEFT JOIN users u ON b.author_id = u.id
         WHERE b.id = ?"
    );
    $stmt->execute([$pid]);
    $post = $stmt->fetch();
    if (!$post) sendError('Post not found.', 404);

    // Tags
    $ts = $db->prepare("SELECT tag FROM blog_tags WHERE post_id = ?");
    $ts->execute([$pid]);
    $post['tags'] = $ts->fetchAll(PDO::FETCH_COLUMN);

    // Liked?
    $lk = $db->prepare("SELECT 1 FROM post_likes WHERE post_id=? AND user_id=?");
    $lk->execute([$pid, $uid]);
    $post['is_liked'] = (bool)$lk->fetch();
    $post['time_ago'] = timeAgo($post['created_at']);

    // Author post count
    $ac = $db->prepare("SELECT COUNT(*) FROM blog_posts WHERE author_id=?");
    $ac->execute([$post['author_id']]);
    $post['author_post_count'] = (int)$ac->fetchColumn();

    // Comments
    $cs = $db->prepare(
        "SELECT c.id, c.content, c.created_at,
                u.name AS author, u.initials, u.color
         FROM blog_comments c
         LEFT JOIN users u ON c.author_id = u.id
         WHERE c.post_id = ?
         ORDER BY c.created_at DESC LIMIT 20"
    );
    $cs->execute([$pid]);
    $comments = $cs->fetchAll();
    foreach ($comments as &$c) { $c['time_ago'] = timeAgo($c['created_at']); }
    unset($c);
    $post['comments'] = $comments;

    // Related posts (same category, excluding this one)
    $rs = $db->prepare(
        "SELECT b.id, b.title, b.like_count, b.read_time, u.initials AS author_initials
         FROM blog_posts b
         LEFT JOIN users u ON b.author_id = u.id
         WHERE b.category = ? AND b.id != ?
         ORDER BY b.like_count DESC LIMIT 3"
    );
    $rs->execute([$post['category'], $pid]);
    $post['related'] = $rs->fetchAll();

    sendJSON($post);
}

/* ── GET: List blog posts ─────────────────────────────────── */
$search   = trim($_GET['search']   ?? '');
$category = trim($_GET['category'] ?? '');
$sort     = trim($_GET['sort']     ?? 'newest');  // newest | popular
$pag      = getPagination(12);

$where  = ['1=1'];
$params = [];

if ($search !== '') {
    $where[]  = '(b.title LIKE ? OR b.content LIKE ? OR u.name LIKE ?)';
    $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%";
}
if ($category !== '' && $category !== 'all') {
    $where[]  = 'b.category = ?'; $params[] = $category;
}

$whereSQL = implode(' AND ', $where);
$orderSQL = $sort === 'popular' ? 'b.like_count DESC' : 'b.published_at DESC';

$countStmt = $db->prepare(
    "SELECT COUNT(*) FROM blog_posts b LEFT JOIN users u ON b.author_id = u.id WHERE $whereSQL"
);
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();

$listStmt = $db->prepare(
    "SELECT b.id, b.title, b.content, b.category, b.read_time,
            b.like_count, b.comment_count, b.published_at AS created_at,
            u.id AS author_id, u.name AS author, u.initials AS author_initials, u.color AS author_color
     FROM blog_posts b
     LEFT JOIN users u ON b.author_id = u.id
     WHERE $whereSQL
     ORDER BY $orderSQL LIMIT ? OFFSET ?"
);
$listStmt->execute(array_merge($params, [$pag['per_page'], $pag['offset']]));
$posts = $listStmt->fetchAll();

foreach ($posts as &$p) {
    // Tags
    $ts = $db->prepare("SELECT tag FROM blog_tags WHERE post_id = ?");
    $ts->execute([$p['id']]);
    $p['tags'] = $ts->fetchAll(PDO::FETCH_COLUMN);
    // Excerpt
    $p['excerpt'] = mb_substr(strip_tags($p['content']), 0, 160) . '…';
    // Liked?
    $lk = $db->prepare("SELECT 1 FROM post_likes WHERE post_id=? AND user_id=?");
    $lk->execute([$p['id'], $uid]);
    $p['is_liked'] = (bool)$lk->fetch();
    $p['time_ago'] = timeAgo($p['created_at']);
    unset($p['content']); // don't send full content in list
}
unset($p);

// Featured = most liked
$featStmt = $db->prepare(
    "SELECT b.id, b.title, b.content, b.category, b.read_time, b.like_count, b.comment_count, b.published_at AS created_at,
            u.name AS author, u.initials AS author_initials, u.color AS author_color
     FROM blog_posts b
     LEFT JOIN users u ON b.author_id = u.id
     ORDER BY b.like_count DESC LIMIT 1"
);
$featStmt->execute();
$featured = $featStmt->fetch();
if ($featured) {
    $featured['excerpt'] = mb_substr(strip_tags($featured['content']), 0, 200) . '…';
    $ts = $db->prepare("SELECT tag FROM blog_tags WHERE post_id = ?");
    $ts->execute([$featured['id']]);
    $featured['tags'] = $ts->fetchAll(PDO::FETCH_COLUMN);
    $featured['time_ago'] = timeAgo($featured['created_at']);
    unset($featured['content']);
}

sendJSON([
    'items'    => $posts,
    'total'    => $total,
    'page'     => $pag['page'],
    'per_page' => $pag['per_page'],
    'featured' => $featured,
]);
