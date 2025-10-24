// Placeholder for public/api/orders.php
<?php
// public/api/orders.php
header('Content-Type: application/json; charset=utf-8');
session_start();
require_once __DIR__ . '/../../src/db.php';
$pdo = get_db();

if (empty($_SESSION['user'])) {
    http_response_code(401);
    echo json_encode(['error'=>'Unauthorized']);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    // list orders (optionally filter by status) or return details by id
    $id = isset($_GET['id']) ? intval($_GET['id']) : 0;
    if ($id) {
        $stmt = $pdo->prepare('SELECT * FROM orders WHERE id=?');
        $stmt->execute([$id]);
        $order = $stmt->fetch();
        if (!$order) { http_response_code(404); echo json_encode(['error'=>'Not found']); exit; }
        $items = $pdo->prepare('SELECT oi.*, p.name FROM order_items oi JOIN products p ON p.id=oi.product_id WHERE oi.order_id=?');
        $items->execute([$id]);
        $order['items'] = $items->fetchAll();
        echo json_encode(['order'=>$order]);
        exit;
    }

    $status = $_GET['status'] ?? null;
    if ($status) {
        $stmt = $pdo->prepare('SELECT * FROM orders WHERE status = ? ORDER BY created_at DESC');
        $stmt->execute([$status]);
    } else {
        $stmt = $pdo->query('SELECT * FROM orders ORDER BY created_at DESC LIMIT 200');
    }
    $orders = $stmt->fetchAll();

    // attach items
    foreach ($orders as &$o) {
        $items = $pdo->prepare('SELECT oi.*, p.name FROM order_items oi JOIN products p ON p.id=oi.product_id WHERE oi.order_id=?');
        $items->execute([$o['id']]);
        $o['items'] = $items->fetchAll();
    }
    echo json_encode(['orders'=>$orders]);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

// POST -> create order
if ($method === 'POST') {
    // required: items array
    $items = $input['items'] ?? null;
    $customer_id = isset($input['customer_id']) && $input['customer_id'] !== '' ? intval($input['customer_id']) : null;
    $discount = floatval($input['discount'] ?? 0);
    $tax = floatval($input['tax'] ?? 0);

    if (!is_array($items) || count($items) === 0) {
        http_response_code(400);
        echo json_encode(['error'=>'Items required']);
        exit;
    }

    // compute subtotal
    $subtotal = 0;
    foreach ($items as $it) {
        $pid = intval($it['product_id'] ?? 0);
        $qty = intval($it['qty'] ?? 1);
        if (!$pid || $qty < 1) { http_response_code(400); echo json_encode(['error'=>'Invalid item data']); exit; }
        $pstmt = $pdo->prepare('SELECT base_price, name FROM products WHERE id=?');
        $pstmt->execute([$pid]);
        $prod = $pstmt->fetch();
        if (!$prod) { http_response_code(400); echo json_encode(['error'=>'Product not found']); exit; }
        $price = floatval($prod['base_price']);
        // ignore modifiers pricing for simplicity (could be applied using modifier_ids)
        $subtotal += $price * $qty;
    }

    $total = max(0, $subtotal - $discount) * (1 + $tax);

    // create order_number
    $order_number = 'ORD-' . date('Ymd') . '-' . time();

    $pdo->beginTransaction();
    try {
        $ins = $pdo->prepare('INSERT INTO orders (order_number, customer_id, status, subtotal, discount, tax, total) VALUES (?, ?, ?, ?, ?, ?, ?)');
        $ins->execute([$order_number, $customer_id, 'pending', $subtotal, $discount, $tax, $total]);
        $order_id = $pdo->lastInsertId();

        $insItem = $pdo->prepare('INSERT INTO order_items (order_id, product_id, modifier_ids, qty, price) VALUES (?, ?, ?, ?, ?)');
        foreach ($items as $it) {
            $pid = intval($it['product_id']);
            $qty = intval($it['qty'] ?? 1);
            $pstmt = $pdo->prepare('SELECT base_price FROM products WHERE id=?');
            $pstmt->execute([$pid]); $prod = $pstmt->fetch();
            $price = floatval($prod['base_price']);
            $mod_ids = $it['modifier_ids'] ?? [];
            $insItem->execute([$order_id, $pid, json_encode($mod_ids), $qty, $price * $qty]);
        }

        $pdo->commit();
        echo json_encode(['success'=>true, 'order_id'=>$order_id, 'order_number'=>$order_number]);
    } catch (Exception $e) {
        $pdo->rollBack();
        http_response_code(500);
        echo json_encode(['error'=>'Failed to create order: ' . $e->getMessage()]);
    }
    exit;
}

// PATCH -> update status
if ($method === 'PATCH') {
    $order_id = intval($input['order_id'] ?? 0);
    $status = $input['status'] ?? null;
    $allowed = ['pending','preparing','ready','completed','cancelled'];
    if (!$order_id || !in_array($status, $allowed)) {
        http_response_code(400);
        echo json_encode(['error'=>'Invalid status or order_id']);
        exit;
    }
    $stmt = $pdo->prepare('UPDATE orders SET status=? WHERE id=?');
    $stmt->execute([$status, $order_id]);
    echo json_encode(['success'=>true]);
    exit;
}

http_response_code(405);
echo json_encode(['error'=>'Method not allowed']);
exit;
