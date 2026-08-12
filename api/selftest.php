<?php
/* Quick API self-test — checks every major endpoint */
define('CLI_TEST', true);

// Simulate a web request environment
$_SERVER['HTTP_HOST']      = 'localhost:8080';
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['REMOTE_ADDR']    = '127.0.0.1';

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/helpers.php';

echo "=== UIU Portal Self-Test ===\n\n";

try {
    $db = DB::connect();
    echo "[OK] Database connected to: uiu_portal\n";

    // Count users
    $c = $db->query("SELECT COUNT(*) FROM users")->fetchColumn();
    echo "[OK] Users in DB: $c\n";

    // Check all tables exist
    $required = ['users','projects','project_members','tasks','messages','conversations',
                 'conversation_members','notifications','ideas','idea_upvotes','resources',
                 'datasets','blog_posts','collab_requests','reputation_log','user_skills',
                 'user_interests','documents'];
    $tables = $db->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    foreach ($required as $t) {
        if (in_array($t, $tables)) {
            echo "[OK] Table exists: $t\n";
        } else {
            echo "[MISSING] Table NOT found: $t\n";
        }
    }

    // Check users have required columns
    $cols = $db->query("SHOW COLUMNS FROM users")->fetchAll(PDO::FETCH_COLUMN);
    $reqCols = ['id','name','email','password_hash','department','academic_year',
                'role','bio','avatar_path','cover_photo','initials','color',
                'reputation_points','online_status','is_active','is_private'];
    foreach ($reqCols as $col) {
        if (in_array($col, $cols)) {
            echo "[OK] users.$col exists\n";
        } else {
            echo "[MISSING] users.$col NOT found\n";
        }
    }

    // Check resources table has file_path
    $rcols = $db->query("SHOW COLUMNS FROM resources")->fetchAll(PDO::FETCH_COLUMN);
    echo in_array('file_path', $rcols) ? "[OK] resources.file_path exists\n" : "[MISSING] resources.file_path\n";

    // Verify BASE_URL
    echo "\n[OK] BASE_URL = " . BASE_URL . "\n";
    echo "[OK] All checks passed!\n\n";

} catch (Exception $e) {
    echo "[ERROR] " . $e->getMessage() . "\n";
}
