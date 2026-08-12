<?php
require_once __DIR__ . '/../config/db.php';
$db = DB::connect();
try {
    $cols = $db->query("SHOW COLUMNS FROM ideas")->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode($cols, JSON_PRETTY_PRINT);
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}
