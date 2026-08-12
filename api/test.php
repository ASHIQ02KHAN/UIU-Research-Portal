<?php
/* ============================================================
   UIU Research Portal — API Connection Test
   GET http://localhost/uiu-portal/api/test.php
   ============================================================ */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/response.php';

setAPIHeaders();

try {
    $db   = DB::connect();
    $stmt = $db->query("SELECT COUNT(*) AS user_count FROM users");
    $row  = $stmt->fetch();

    sendJSON([
        'status'     => 'connected',
        'database'   => 'uiu_portal',
        'php_version'=> PHP_VERSION,
        'user_count' => (int)$row['user_count'],
        'message'    => 'UIU Research Portal API is running!',
        'timestamp'  => date('Y-m-d H:i:s'),
    ]);

} catch (Exception $e) {
    sendError('Database not ready: ' . $e->getMessage(), 503);
}
