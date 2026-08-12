<?php
/* ============================================================
   UIU Research Portal — JSON Response Helpers
   ============================================================ */

/**
 * Send a successful JSON response and exit.
 */
function sendJSON(mixed $data, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => true, 'data' => $data], JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Send a paginated JSON response and exit.
 */
function sendJSONPaginated(array $items, int $total, int $page, int $perPage, array $extra = []): void {
    http_response_code(200);
    header('Content-Type: application/json; charset=utf-8');
    $payload = [
        'success'    => true,
        'data'       => array_merge([
            'items'       => $items,
            'total'       => $total,
            'page'        => $page,
            'per_page'    => $perPage,
            'total_pages' => (int) ceil($total / max(1, $perPage)),
        ], $extra)
    ];
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Send an error JSON response and exit.
 */
function sendError(string $message, int $code = 400, ?array $errors = null): void {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    $payload = ['success' => false, 'message' => $message];
    if ($errors) $payload['errors'] = $errors;
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Set CORS and JSON headers for all API responses.
 */
function setAPIHeaders(): void {
    header('Content-Type: application/json; charset=utf-8');

    // Reflect the specific request origin (required for credentials: 'include')
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    $allowed = defined('ALLOWED_ORIGINS') ? ALLOWED_ORIGINS : [];

    if (in_array($origin, $allowed, true)) {
        header('Access-Control-Allow-Origin: ' . $origin);
        header('Access-Control-Allow-Credentials: true');
    } else {
        // Same-host requests (no Origin header) — allow based on server host
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        header('Access-Control-Allow-Origin: http://' . $host);
        header('Access-Control-Allow-Credentials: true');
    }

    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization, X-CSRF-Token');
    header('Vary: Origin');

    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
        http_response_code(204);
        exit;
    }
}


/**
 * Get JSON body from request (for PUT/POST with JSON payload).
 */
function getJSONBody(): array {
    $raw = file_get_contents('php://input');
    if (empty($raw)) return [];
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
}



/**
 * Require a specific HTTP method. Sends 405 if wrong.
 */
function requireMethod(string ...$methods): void {
    if (!in_array($_SERVER['REQUEST_METHOD'], $methods, true)) {
        sendError('Method not allowed.', 405);
    }
}

/**
 * Sanitize string output to prevent XSS.
 */
function clean(mixed $value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

/**
 * Get a required POST/JSON field or send error.
 */
function requireField(array $data, string $field, string $label = ''): mixed {
    if (!isset($data[$field]) || trim((string)$data[$field]) === '') {
        sendError(($label ?: $field) . ' is required.', 422);
    }
    return $data[$field];
}
