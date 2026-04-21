<?php
// backend/products.php
require_once 'db.php';

$method = $_SERVER['REQUEST_METHOD'];
$action = isset($_GET['action']) ? $_GET['action'] : '';
$productId = isset($_GET['id']) ? (int)$_GET['id'] : null;

// GET endpoints
if ($method === 'GET') {
    if ($productId) {
        $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
        $stmt->execute([$productId]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($product) {
            echo json_encode(['product' => $product]);
        } else {
            echo json_encode(['error' => 'Product not found']);
        }
    } else {
        $stmt = $pdo->query("SELECT * FROM products ORDER BY id DESC");
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['products' => $products]);
    }
    exit();
}

$userId = getAuthUser();
if (!$userId) {
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

$stmt = $pdo->prepare("SELECT name, role FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user || !in_array($user['role'], ['vendor', 'admin'])) {
    echo json_encode(['error' => 'Must be a vendor to manage products']);
    exit();
}

if ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    
    $name = $input['name'] ?? '';
    $price = $input['price'] ?? 0;
    $category = $input['category'] ?? '';

    if (!$name || !$price || !$category) {
        echo json_encode(['error' => 'Missing fields']);
        exit();
    }

    $stmt = $pdo->prepare("INSERT INTO products (name, price, category, seller_id, seller_name) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$name, $price, $category, $userId, $user['name']]);
    
    echo json_encode(['message' => 'Product created', 'id' => $pdo->lastInsertId()]);
    exit();
}

if ($method === 'DELETE' && $productId) {
    $stmt = $pdo->prepare("DELETE FROM products WHERE id = ? AND seller_id = ?");
    $stmt->execute([$productId, $userId]);
    echo json_encode(['message' => 'Product deleted']);
    exit();
}

echo json_encode(['error' => 'Invalid endpoint']);
