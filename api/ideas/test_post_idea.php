<?php
$_SERVER['REQUEST_METHOD'] = 'POST';
$_SERVER['HTTP_HOST'] = 'localhost:8080';
require_once __DIR__ . '/../../config/db.php';

// Mock auth session
session_start();
$_SESSION['user_id'] = 1;

// Mock JSON input
$body = [
    'title' => 'Test Idea ' . time(),
    'description' => 'Test description',
    'domain' => 'NLP',
    'skills' => ['python', 'ML']
];

// Re-route getJSONBody
function getJSONBody() {
    global $body;
    return $body;
}

try {
    ob_start();
    include __DIR__ . '/index.php';
    $output = ob_get_clean();
    echo "OUTPUT:\n" . $output . "\n";
} catch (Exception $e) {
    echo "EXCEPTION: " . $e->getMessage() . "\n";
}
