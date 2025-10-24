<?php
/**
 * public/setup.php
 * Run once to create admin/clerk accounts with proper hashed passwords.
 * Then remove or restrict access to this file.
 */

require_once __DIR__ . '/../src/db.php';
$pdo = get_db();

try {
    // create admin and clerk users
    $users = [
        ['username' => 'admin', 'password' => 'Admin@123', 'role' => 'admin'],
        ['username' => 'clerk', 'password' => 'Clerk@123', 'role' => 'clerk']
    ];

    $check = $pdo->prepare("SELECT id FROM users WHERE username = ?");
    $insert = $pdo->prepare("INSERT INTO users (username, password_hash, role, created_at)
                             VALUES (?, ?, ?, NOW())");

    foreach ($users as $u) {
        $check->execute([$u['username']]);
        if (!$check->fetch()) {
            $hash = password_hash($u['password'], PASSWORD_DEFAULT);
            $insert->execute([$u['username'], $hash, $u['role']]);
            echo "✅ Created user: {$u['username']}<br>";
        } else {
            echo "ℹ️ User '{$u['username']}' already exists.<br>";
        }
    }

    echo "<hr><b>Setup complete.</b><br>Now you can log in with:<br>
          <b>admin / Admin@123</b><br>
          <b>clerk / Clerk@123</b><br><br>
          Please delete or rename this file after running.";
} catch (Exception $e) {
    echo "❌ Error: " . htmlspecialchars($e->getMessage());
}
