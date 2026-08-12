<?php
/* ============================================================
   UIU Research Portal — Session Guard (Auth Middleware)
   ============================================================ */

require_once __DIR__ . '/../config/constants.php';

/**
 * Start the app session safely.
 */
function startAppSession(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_name(SESSION_NAME);
        session_set_cookie_params([
            'lifetime' => SESSION_LIFETIME,
            'path'     => '/',
            'secure'   => false,   // set true when using HTTPS
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

/**
 * Returns true if the user is logged in.
 */
function isLoggedIn(): bool {
    startAppSession();
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Returns the current logged-in user's ID or null.
 */
function currentUserId(): ?int {
    return isLoggedIn() ? (int)$_SESSION['user_id'] : null;
}

/**
 * Returns the current session user data array or null.
 */
function currentUser(): ?array {
    return isLoggedIn() ? $_SESSION['user'] ?? null : null;
}

/**
 * Guard: redirects to login page if not authenticated.
 * Use this at the top of any page that requires login.
 * 
 * @param string $redirectTo — path relative to XAMPP root (e.g., '/uiu-portal/auth/login.html')
 */
function requireLogin(string $redirectTo = '/uiu-portal/auth/login.html'): void {
    if (!isLoggedIn()) {
        header('Location: ' . $redirectTo);
        exit;
    }
}

/**
 * API Guard: sends 401 JSON if not authenticated.
 * Use at the top of all API endpoints.
 */
function requireAuth(): void {
    startAppSession();
    if (!isLoggedIn()) {
        http_response_code(401);
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Unauthorized. Please log in.', 'code' => 401]);
        exit;
    }
}


/**
 * Log a user into the session after successful authentication.
 */
function loginUser(array $user): void {
    startAppSession();
    session_regenerate_id(true);   // prevent session fixation
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user']    = $user;
}

/**
 * Destroy the session and log the user out.
 */
function logoutUser(): void {
    startAppSession();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params['path'], $params['domain'],
            $params['secure'], $params['httponly']
        );
    }
    session_destroy();
}

/**
 * Generate a CSRF token and store in session.
 */
function generateCSRF(): string {
    startAppSession();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF token from POST or header.
 */
function verifyCSRF(): void {
    startAppSession();
    $token = $_POST['csrf_token']
          ?? $_SERVER['HTTP_X_CSRF_TOKEN']
          ?? '';
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Invalid CSRF token.']);
        exit;
    }
}
