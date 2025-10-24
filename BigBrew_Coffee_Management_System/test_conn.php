<?php
/**
 * test_conn.php
 * Test your database connection for BigBrew Coffee Management System
 */

require_once __DIR__ . '/src/db.php';

header('Content-Type: text/plain; charset=utf-8');

echo "🔍 Testing database connection...\n\n";

try {
    $pdo = get_db();

    echo "✅ Connected successfully!\n";
    echo "DSN: " . DB_DSN . "\n";
    echo "User: " . DB_USER . "\n\n";

    // Optional: check if the "users" table exists
    $stmt = $pdo->query("SHOW TABLES LIKE 'users'");
    if ($stmt->rowCount() > 0) {
        echo "🗃️  'users' table found.\n";

        // Check if admin user exists
        $check = $pdo->query("SELECT username FROM users WHERE username='admin'");
        if ($check->rowCount() > 0) {
            echo "👤 Admin account exists.\n";
        } else {
            echo "⚠️  Admin account NOT found — you need to insert one.\n";
        }
    } else {
        echo "⚠️  'users' table not found in database.\n";
        echo "➡️  Please import sql/schema.sql into your database.\n";
    }
} catch (PDOException $e) {
    echo "❌ Connection failed: " . $e->getMessage() . "\n";
}
?>
