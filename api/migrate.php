<?php
/* Add missing columns to datasets table if they don't exist */
$_SERVER['HTTP_HOST'] = 'localhost:8080';
require_once __DIR__ . '/../config/db.php';
$db = DB::connect();

$cols = array_column($db->query('SHOW COLUMNS FROM datasets')->fetchAll(), 'Field');

$added = [];
if (!in_array('file_path', $cols)) {
    $db->exec("ALTER TABLE datasets ADD COLUMN file_path VARCHAR(512) NULL AFTER version");
    $added[] = 'file_path';
}
if (!in_array('file_size', $cols)) {
    $db->exec("ALTER TABLE datasets ADD COLUMN file_size BIGINT NULL AFTER file_path");
    $added[] = 'file_size';
}

echo json_encode([
    'success' => true,
    'added'   => $added,
    'message' => empty($added) ? 'All columns already exist.' : 'Added: ' . implode(', ', $added)
]);
