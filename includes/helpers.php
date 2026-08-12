<?php
/* ============================================================
   UIU Research Portal — Shared Helper Functions
   ============================================================ */

require_once __DIR__ . '/../config/constants.php';

/**
 * Validate that an email belongs to UIU domains.
 */
function isValidUIUEmail(string $email): bool {
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return false;
    $domain = strtolower(substr($email, strpos($email, '@') + 1));
    return in_array($domain, ALLOWED_EMAIL_DOMAINS, true);
}

/**
 * Generate a secure random UUID v4 (for file naming).
 */
function generateUUID(): string {
    $data = random_bytes(16);
    $data[6] = chr(ord($data[6]) & 0x0f | 0x40);
    $data[8] = chr(ord($data[8]) & 0x3f | 0x80);
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
}

/**
 * Format file size in bytes to human-readable string.
 */
function formatFileSize(int $bytes): string {
    $units = ['B', 'KB', 'MB', 'GB'];
    $i = 0;
    while ($bytes >= 1024 && $i < count($units) - 1) {
        $bytes /= 1024;
        $i++;
    }
    return round($bytes, 1) . ' ' . $units[$i];
}

/**
 * Format a datetime string for display (e.g. "3 hours ago").
 */
function timeAgo(string $datetime): string {
    $diff = time() - strtotime($datetime);
    if ($diff < 0)      return 'just now';
    if ($diff < 60)     return $diff . ' sec ago';
    if ($diff < 3600)   return floor($diff / 60) . ' min ago';
    if ($diff < 86400)  return floor($diff / 3600) . ' hours ago';
    if ($diff < 604800) return floor($diff / 86400) . ' days ago';
    return date('M j, Y', strtotime($datetime));
}

/**
 * Safely handle file upload for resources/datasets.
 * Returns ['path' => ..., 'size' => ..., 'name' => ...] or throws on error.
 */
function handleFileUpload(array $file, string $destDir, array $allowedMimes): array {
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('File upload error code: ' . $file['error']);
    }
    if ($file['size'] > MAX_FILE_SIZE) {
        throw new RuntimeException('File exceeds maximum size of ' . formatFileSize(MAX_FILE_SIZE) . '.');
    }
    $finfo    = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if (!in_array($mimeType, $allowedMimes, true)) {
        throw new RuntimeException('File type not allowed: ' . $mimeType);
    }

    $ext      = pathinfo($file['name'], PATHINFO_EXTENSION);
    $uuid     = generateUUID();
    $filename = $uuid . '.' . strtolower($ext);
    $destPath = rtrim($destDir, '/') . '/' . $filename;

    if (!is_dir($destDir)) {
        mkdir($destDir, 0755, true);
    }
    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        throw new RuntimeException('Failed to move uploaded file.');
    }

    return [
        'path' => $destPath,
        'name' => $file['name'],
        'size' => formatFileSize($file['size']),
        'uuid' => $uuid,
    ];
}

/**
 * Get user initials from full name (e.g. "Rafsan Ahmed" → "RA").
 */
function getInitials(string $name): string {
    $words = explode(' ', trim($name));
    $initials = '';
    foreach (array_slice($words, 0, 2) as $word) {
        $initials .= strtoupper($word[0] ?? '');
    }
    return $initials ?: 'U';
}

/**
 * Add reputation points to a user and log the action.
 */
function addReputation(PDO $db, int $userId, string $action, int $points): void {
    $stmt = $db->prepare("UPDATE users SET reputation_points = reputation_points + ? WHERE id = ?");
    $stmt->execute([$points, $userId]);

    $log = $db->prepare("INSERT INTO reputation_log (user_id, action, points) VALUES (?, ?, ?)");
    $log->execute([$userId, $action, $points]);
}

/**
 * Create a notification for a user.
 */
function createNotification(PDO $db, int $userId, string $type, string $message, string $link = ''): void {
    $stmt = $db->prepare(
        "INSERT INTO notifications (user_id, type, message, link) VALUES (?, ?, ?, ?)"
    );
    $stmt->execute([$userId, $type, $message, $link]);
}

/**
 * Paginate a query: returns [offset, limit, page].
 */
function getPagination(int $defaultPerPage = 0): array {
    $page    = max(1, (int)($_GET['page'] ?? 1));
    $default = $defaultPerPage > 0 ? $defaultPerPage : DEFAULT_PER_PAGE;
    $perPage = min(100, max(1, (int)($_GET['per_page'] ?? $default)));
    $offset  = ($page - 1) * $perPage;
    return ['page' => $page, 'per_page' => $perPage, 'offset' => $offset];
}
