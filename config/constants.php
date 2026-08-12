<?php
/* ============================================================
   UIU Research Portal — Application Constants
   ============================================================ */

// ── Environment ──────────────────────────────────────────────
date_default_timezone_set('Asia/Dhaka');
define('DEBUG_MODE', true);           // Set to false in production

// ── Base URL (auto-detect: works on both port 80 and 8080) ──
$_protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$_host     = $_SERVER['HTTP_HOST'] ?? 'localhost';
define('BASE_URL', $_protocol . '://' . $_host . '/uiu-portal');

// ── File Upload Settings ─────────────────────────────────────
define('UPLOAD_ROOT',    __DIR__ . '/../uploads');       // absolute path
define('UPLOAD_RESOURCES', UPLOAD_ROOT . '/resources/');
define('UPLOAD_DATASETS',  UPLOAD_ROOT . '/datasets/');
define('UPLOAD_AVATARS',   UPLOAD_ROOT . '/avatars/');
define('MAX_FILE_SIZE', 50 * 1024 * 1024);              // 50 MB

// ── Allowed MIME Types ───────────────────────────────────────
define('ALLOWED_RESOURCE_TYPES', [
    'application/pdf',
    'application/msword',
    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'text/plain',
]);

define('ALLOWED_DATASET_TYPES', [
    'text/csv',
    'application/zip',
    'application/x-zip-compressed',
    'text/x-python',
    'application/json',
    'application/octet-stream', // .ipynb, .pkl, etc.
]);

// ── Session Settings ─────────────────────────────────────────
define('SESSION_NAME', 'uiu_portal_session');
define('SESSION_LIFETIME', 60 * 60 * 24 * 7);  // 7 days

// ── Reputation Points ────────────────────────────────────────
define('REP_PROJECT_COMPLETE', 500);
define('REP_RESOURCE_SHARE',   50);
define('REP_BLOG_PUBLISHED',   100);
define('REP_IDEA_UPVOTED_50',  75);
define('REP_DATASET_DL_100',   100);
define('REP_PEER_HELP',        25);

// ── UIU Email Domains ─────────────────────────────────────────
define('ALLOWED_EMAIL_DOMAINS', ['uiu.ac.bd', 'uiu.edu.bd']);

// ── Pagination ───────────────────────────────────────────────
define('DEFAULT_PER_PAGE', 20);

// ── CORS (allow all localhost variants) ──────────────────────
define('ALLOWED_ORIGINS', [
    'http://localhost',
    'http://localhost:80',
    'http://localhost:8080',
    'http://127.0.0.1',
    'http://127.0.0.1:80',
    'http://127.0.0.1:8080',
]);
