// Placeholder for public/api/products.php
<?php
// public/api/products.php
header('Content-Type: application/json; charset=utf-8');
session_start();
require_once __DIR__ . '/../../src/db.php';

$pdo = get_db();

// helper: require auth
if (empty($_SESSION['user'])) {
    http_response_code(401);
    echo json_encode(['error'=>'Unauthorized']);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $stmt = $pdo->query('SELECT * FROM products ORDER BY id ASC');
    $products = $stmt->fetchAll();
    echo json_encode(['products'=>$products]);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

// Only admin can write
if (($_SESSION['user']['role'] ?? '') !== 'admin') {
    http_response_code(403);
    echo json_encode(['error'=>'Admin role required']);
    exit;
}

if ($method === 'POST') {
    // create
    $name = trim($input['name'] ?? '');
    $category = trim($input['category'] ?? '');
    $price = floatval($input['base_price'] ?? 0);
    $desc = trim($input['description'] ?? '');
    $is_active = isset($input['is_active']) ? (int)$input['is_active'] : 1;

    if ($name === '' || $category === '') {
        http_response_code(400);
        echo json_encode(['error'=>'Name and category required']);
        exit;
    }

    $stmt = $pdo->prepare('INSERT INTO products (name, category, base_price, description, is_active) VALUES (?, ?, ?, ?, ?)');
    $stmt->execute([$name, $category, $price, $desc, $is_active]);
    echo json_encode(['success'=>true, 'id'=>$pdo->lastInsertId()]);
    exit;
}

if ($method === 'PUT') {
    $id = intval($input['id'] ?? 0);
    if (!$id) { http_response_code(400); echo json_encode(['error'=>'Invalid id']); exit; }
    $name = trim($input['name'] ?? '');
    $category = trim($input['category'] ?? '');
    $price = floatval($input['base_price'] ?? 0);
    $desc = trim($input['description'] ?? '');
    $is_active = isset($input['is_active']) ? (int)$input['is_active'] : 1;

    $stmt = $pdo->prepare('UPDATE products SET name=?, category=?, base_price=?, description=?, is_active=? WHERE id=?');
    $stmt->execute([$name, $category, $price, $desc, $is_active, $id]);
    echo json_encode(['success'=>true]);
    exit;
}

if ($method === 'DELETE') {
    $id = intval($input['id'] ?? 0);
    if (!$id) { http_response_code(400); echo json_encode(['error'=>'Invalid id']); exit; }
    $stmt = $pdo->prepare('DELETE FROM products WHERE id=?');
    $stmt->execute([$id]);
    echo json_encode(['success'=>true]);
    exit;
}

http_response_code(405);
echo json_encode(['error'=>'Method not allowed']);
exit;
