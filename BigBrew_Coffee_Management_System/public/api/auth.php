<?php
/**
 * public/api/auth.php
 * Authentication API for BigBrew Coffee Management System
 * PHP version: 7.4+ / 8.x
 */

declare(strict_types=1);
header('Content-Type: application/json');
session_start();

require_once __DIR__ . '/../../src/db.php';
$pdo = get_db();

$method = $_SERVER['REQUEST_METHOD'];

// --- LOGIN (POST) ---
if ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $username = trim($input['username'] ?? '');
    $password = trim($input['password'] ?? '');

    if ($username === '' || $password === '') {
        echo json_encode(['error' => 'Username and password are required.']);
        exit;
    }

    try {
        $stmt = $pdo->prepare("SELECT id, username, password_hash, role FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            $_SESSION['user'] = [
                'id' => $user['id'],
                'username' => $user['username'],
                'role' => $user['role']
            ];
            echo json_encode([
                'success' => true,
                'username' => $user['username'],
                'role' => $user['role']
            ]);
        } else {
            echo json_encode(['error' => 'Invalid username or password.']);
        }
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Connection error. Please try again.']);
    }
    exit;
}

// --- SESSION CHECK (GET) ---
if ($method === 'GET') {
    if (isset($_SESSION['user'])) {
        echo json_encode(['logged_in' => true, 'user' => $_SESSION['user']]);
    } else {
        echo json_encode(['logged_in' => false]);
    }
    exit;
}

// --- LOGOUT (DELETE) ---
if ($method === 'DELETE') {
    session_destroy();
    echo json_encode(['success' => true]);
    exit;
}

http_response_code(405);
echo json_encode(['error' => 'Method not allowed']);
