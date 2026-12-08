<?php
// ============================================================
// config/db.php
// Connects PHP to the MySQL database using PDO.
// Usage in any page: $pdo = getDB();
// ============================================================

require_once __DIR__ . '/config.php';

/**
 * Returns a shared PDO database connection.
 */
function getDB() {
    static $pdo = null;

    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // Show SQL errors clearly
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // Return rows as ['col' => val]
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {

            error_log('Kopibara DB Error: ' . $e->getMessage());
        
            if (defined('APP_ENV') && APP_ENV === 'local') {
                die('Database connection failed: ' .
                    htmlspecialchars($e->getMessage()));
            }
        
            http_response_code(500);
            die('Database connection unavailable. Please try again later.');
        }
    }

    return $pdo;
}

// Optional wrapper kept so older code using Database::getConnection() still works
class Database {
    public static function getConnection() {
        return getDB();
    }
}
