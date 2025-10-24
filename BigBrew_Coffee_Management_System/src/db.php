<?php
/**
 * src/db.php
 * BigBrew Coffee Management System
 * PDO Database Connection Factory
 *
 * PHP Version: 7.4+ (works on PHP 8)
 *
 * Make sure your MySQL server is running (Apache + MySQL in XAMPP)
 * and that you imported /sql/schema.sql first.
 */

declare(strict_types=1);

// === Database Configuration ===
// For XAMPP (default local setup)
define('DB_DSN', 'mysql:host=127.0.0.1;dbname=bigbrew_db;charset=utf8mb4');
define('DB_USER', 'root');     // Default XAMPP user
define('DB_PASS', '');         // Leave blank unless you set a MySQL password

/**
 * Returns a shared PDO connection instance.
 * All PHP files (API, admin, etc.) should call get_db().
 *
 * Example:
 *   $pdo = get_db();
 *   $stmt = $pdo->prepare('SELECT * FROM users');
 *   $stmt->execute();
 *   $rows = $stmt->fetchAll();
 *
 * @return PDO
 */
function get_db(): PDO {
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,          // Throw exceptions on errors
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,     // Return associative arrays
        PDO::ATTR_EMULATE_PREPARES => false,                  // Use native prepared statements
    ];

    try {
        $pdo = new PDO(DB_DSN, DB_USER, DB_PASS, $options);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Database connection failed: ' . $e->getMessage()]);
        exit;
    }

    return $pdo;
}
