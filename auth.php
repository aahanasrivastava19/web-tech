<?php
// backend/auth.php
require_once 'db.php';

$action = isset($_GET['action']) ? $_GET['action'] : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);

    if ($action === 'signup') {
        $name = $input['name'] ?? '';
        $email = $input['email'] ?? '';
        $password = $input['password'] ?? '';
        $role = $input['role'] ?? 'student';

        if (!$name || !$email || !$password) {
            echo json_encode(['error' => 'Missing required fields.']);
            exit();
        }

        $hashed = password_hash($password, PASSWORD_BCRYPT);
        
        try {
            $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
            $stmt->execute([$name, $email, $hashed, $role]);
            
            $userId = $pdo->lastInsertId();
            
            echo json_encode([
                'message' => 'User created',
                'user' => [
                    'id' => $userId,
                    'name' => $name,
                    'email' => $email,
                    'role' => $role
                ],
                'token' => $userId // Token is just user ID for demo purposes
            ]);
        } catch (PDOException $e) {
            if (strpos($e->getMessage(), 'UNIQUE') !== false) {
                echo json_encode(['error' => 'Email already exists.']);
            } else {
                echo json_encode(['error' => 'Database error.']);
            }
        }
        exit();
    } elseif ($action === 'login') {
        $email = $input['email'] ?? '';
        $password = $input['password'] ?? '';

        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user['password'])) {
            unset($user['password']);
            echo json_encode([
                'message' => 'Login successful',
                'user' => $user,
                'token' => $user['id']
            ]);
        } else {
            echo json_encode(['error' => 'Invalid email or password.']);
        }
        exit();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && $action === 'me') {
    $userId = getAuthUser();
    if (!$userId) {
        echo json_encode(['error' => 'Unauthorized']);
        exit();
    }

    $stmt = $pdo->prepare("SELECT id, name, email, role FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {
        echo json_encode(['user' => $user]);
    } else {
        echo json_encode(['error' => 'User not found']);
    }
    exit();
}

echo json_encode(['error' => 'Invalid endpoint']);
