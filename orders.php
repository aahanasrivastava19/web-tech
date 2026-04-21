<?php
// backend/orders.php
require_once 'db.php';

$method = $_SERVER['REQUEST_METHOD'];

$userId = getAuthUser();
if (!$userId) {
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

if ($method === 'GET') {
    // Return user's orders, joining with product info
    $stmt = $pdo->prepare("
        SELECT o.id, o.status, o.created_at, p.name, p.price, p.seller_name 
        FROM orders o 
        JOIN products p ON o.product_id = p.id 
        WHERE o.user_id = ? 
        ORDER BY o.id DESC
    ");
    $stmt->execute([$userId]);
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['orders' => $orders]);
    exit();
}

if ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $productId = $input['product_id'] ?? null;

    if (!$productId) {
        echo json_encode(['error' => 'Product ID required']);
        exit();
    }

    $stmt = $pdo->prepare("INSERT INTO orders (user_id, product_id) VALUES (?, ?)");
    $stmt->execute([$userId, $productId]);
    
    echo json_encode(['message' => 'Order placed successfully', 'id' => $pdo->lastInsertId()]);
    exit();
}

echo json_encode(['error' => 'Invalid endpoint']);
