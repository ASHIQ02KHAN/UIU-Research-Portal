<?php
$baseUrl = 'http://localhost:8080/uiu-portal/api';
$cookieFile = tempnam(sys_get_temp_dir(), 'uiu_cookie_');

function curlRequest($url, $method = 'GET', $data = null, $headers = []) {
    global $cookieFile;
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
    curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    
    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        if ($data) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
            $headers[] = 'Content-Type: application/json';
        }
    }
    if (!empty($headers)) curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return ['code' => $httpCode, 'body' => $response, 'json' => json_decode($response, true)];
}

// Login
$loginData = json_encode(['email' => 'rafsan.ahmed@uiu.ac.bd', 'password' => 'password']);
curlRequest("$baseUrl/auth/login.php", 'POST', $loginData);

// Test Post Idea
echo "POSTING IDEA...\n";
$ideaData = json_encode([
    'title' => 'E2E Test Idea',
    'description' => 'E2E description content',
    'domain' => 'NLP',
    'skills' => ['python', 'ML']
]);
$res = curlRequest("$baseUrl/ideas/index.php", 'POST', $ideaData);
print_r($res);

// Test Create Project
echo "\nCREATING PROJECT...\n";
$projectData = json_encode([
    'title' => 'E2E Test Project',
    'description' => 'E2E project description content',
    'domain' => 'AI / Machine Learning',
    'visibility' => 'private',
    'deadline' => '2026-07-01',
    'max_members' => 5
]);
$res2 = curlRequest("$baseUrl/projects/index.php", 'POST', $projectData);
print_r($res2);

@unlink($cookieFile);
