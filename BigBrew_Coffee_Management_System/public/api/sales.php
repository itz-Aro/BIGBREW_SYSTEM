// Placeholder for public/api/sales.php
<?php
// public/api/sales.php
header('Content-Type: application/json; charset=utf-8');
session_start();
require_once __DIR__ . '/../../src/db.php';
$pdo = get_db();

if (empty($_SESSION['user'])) {
    http_response_code(401); echo json_encode(['error'=>'Unauthorized']); exit;
}

$date = $_GET['date'] ?? date('Y-m-d');

// validate date
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    http_response_code(400); echo json_encode(['error'=>'Invalid date']); exit;
}

// total orders and revenue
$stmt = $pdo->prepare("SELECT COUNT(*) AS cnt, COALESCE(SUM(total),0) AS revenue FROM orders WHERE DATE(created_at)=?");
$stmt->execute([$date]);
$stats = $stmt->fetch();

// top items
$stmt2 = $pdo->prepare("SELECT p.id, p.name, SUM(oi.qty) AS qty, SUM(oi.price) AS revenue
  FROM order_items oi
  JOIN orders o ON o.id = oi.order_id
  JOIN products p ON p.id = oi.product_id
  WHERE DATE(o.created_at)=?
  GROUP BY p.id ORDER BY qty DESC LIMIT 5");
$stmt2->execute([$date]);
$top = $stmt2->fetchAll();

echo json_encode([
  'total_orders' => (int)$stats['cnt'],
  'total_revenue' => (float)$stats['revenue'],
  'top_items' => $top
]);
exit;
