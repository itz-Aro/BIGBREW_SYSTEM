<?php
require_once __DIR__ . '/../../src/db.php';
header('Content-Type: application/json');

try {
    $pdo = get_db();
    $data = json_decode(file_get_contents('php://input'), true);

    if (!$data || empty($data['cart']) || !isset($data['total'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid request']);
        exit;
    }

    $stmt = $pdo->prepare("INSERT INTO sales (total_amount, items) VALUES (?, ?)");
    $stmt->execute([
        $data['total'],
        json_encode($data['cart'], JSON_UNESCAPED_UNICODE)
    ]);

    echo json_encode(['success' => true, 'message' => 'Sale recorded successfully']);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
