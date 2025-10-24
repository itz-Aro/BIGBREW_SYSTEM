<?php
session_start();
require_once __DIR__ . '/../../src/db.php';

// Only allow DELETE requests
if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
    http_response_code(405);
    echo 'Method not allowed';
    exit;
}

// Get product ID from request body
parse_str(file_get_contents("php://input"), $data);
$id = $data['id'] ?? null;

if (!$id) {
    http_response_code(400);
    echo 'Invalid product ID';
    exit;
}

$pdo = get_db();

try {
    $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
    $stmt->execute([$id]);
    echo 'Product deleted successfully';
} catch (Exception $e) {
    http_response_code(500);
    echo 'Error deleting product: ' . $e->getMessage();
}
