<?php
/* ============================================================
   UIU Research Portal — Database Connection (PDO Singleton)
   ============================================================ */

class DB {
    private static ?PDO $instance = null;

    public static function connect(): PDO {
        if (self::$instance === null) {
            $host    = 'localhost';
            $dbname  = 'uiu_portal';
            $user    = 'root';
            $pass    = '';          // XAMPP default: empty password
            $charset = 'utf8mb4';

            $dsn = "mysql:host={$host};dbname={$dbname};charset={$charset}";

            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];

            try {
                self::$instance = new PDO($dsn, $user, $pass, $options);
            } catch (PDOException $e) {
                if (ob_get_length()) ob_clean();
                http_response_code(500);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode([
                    'success' => false,
                    'message' => 'Database connection failed. Is MySQL running in XAMPP?',
                    'debug'   => (defined('DEBUG_MODE') && DEBUG_MODE) ? $e->getMessage() : null
                ]);
                exit;
            }
        }
        return self::$instance;
    }

    // Prevent instantiation / cloning
    private function __construct() {}
    private function __clone() {}
}
