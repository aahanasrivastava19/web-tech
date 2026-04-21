<?php
// backend/db.php
header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Authorization, Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

try {
    // MySQL Database Configuration
    $host = '127.0.0.1'; // Localhost
    $dbname = 'campus_connect'; // Database name in phpMyAdmin
    $user = 'root'; // Default XAMPP username
    $pass = ''; // Default XAMPP password is empty

    // Note: Make sure to create a database named "campus_connect" in your phpMyAdmin first!
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Create Tables using MySQL Syntax
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(255) NOT NULL,
            email VARCHAR(255) UNIQUE NOT NULL,
            password VARCHAR(255) NOT NULL,
            role VARCHAR(50) NOT NULL
        );
        CREATE TABLE IF NOT EXISTS products (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(255) NOT NULL,
            price DECIMAL(10, 2) NOT NULL,
            category VARCHAR(100) NOT NULL,
            seller_id INT NOT NULL,
            seller_name VARCHAR(255) NOT NULL,
            rating DECIMAL(3, 2) DEFAULT 4.5,
            status VARCHAR(50) DEFAULT 'active'
        );
        CREATE TABLE IF NOT EXISTS posts (
            id INT AUTO_INCREMENT PRIMARY KEY,
            content TEXT NOT NULL,
            author_id INT NOT NULL,
            author_name VARCHAR(255) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        );
        CREATE TABLE IF NOT EXISTS likes (
            id INT AUTO_INCREMENT PRIMARY KEY,
            post_id INT NOT NULL,
            user_id INT NOT NULL,
            UNIQUE KEY unique_like (post_id, user_id)
        );
        CREATE TABLE IF NOT EXISTS comments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            post_id INT NOT NULL,
            user_id INT NOT NULL,
            user_name VARCHAR(255) NOT NULL,
            content TEXT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        );
        CREATE TABLE IF NOT EXISTS orders (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            product_id INT NOT NULL,
            status VARCHAR(50) DEFAULT 'pending',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        );
    ");

    /* 
    // Commented out: Original SQLite Configuration
    $dbDir = __DIR__ . '/data';
    if (!is_dir($dbDir)) {
        mkdir($dbDir, 0777, true);
    }
    
    $pdo = new PDO('sqlite:' . $dbDir . '/campus_connect.sqlite');
    // ...
    */
} catch (PDOException $e) {
    echo json_encode(['error' => 'Database connection failed: ' . $e->getMessage()]);
    exit();
}

/**
 * Validates a pseudo-JWT/auth token.
 * For this simple app, we simulate auth by passing the user ID via headers.
 * Real apps should use robust JWTs.
 */
function getAuthUser() {
    $headers = apache_request_headers();
    $auth = isset($headers['Authorization']) ? $headers['Authorization'] : '';
    // Format: Bearer {user_id}
    if (preg_match('/Bearer\s(\d+)/', $auth, $matches)) {
        return (int)$matches[1];
    }
    return null;
}
