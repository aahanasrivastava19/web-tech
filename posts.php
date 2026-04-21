<?php
// backend/posts.php
require_once 'db.php';

$method = $_SERVER['REQUEST_METHOD'];
$action = isset($_GET['action']) ? $_GET['action'] : '';

if ($method === 'GET') {
    if ($action === 'get') {
        $stmt = $pdo->query("SELECT * FROM posts ORDER BY id DESC");
        $posts = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Fetch comments and likes for each post
        foreach ($posts as &$post) {
            $cStmt = $pdo->prepare("SELECT * FROM comments WHERE post_id = ? ORDER BY id ASC");
            $cStmt->execute([$post['id']]);
            $post['comments'] = $cStmt->fetchAll(PDO::FETCH_ASSOC);

            $lStmt = $pdo->prepare("SELECT COUNT(*) as cnt FROM likes WHERE post_id = ?");
            $lStmt->execute([$post['id']]);
            $post['likes'] = $lStmt->fetch(PDO::FETCH_ASSOC)['cnt'];
        }
        
        echo json_encode(['posts' => $posts]);
    }
    exit();
}

$userId = getAuthUser();
if (!$userId) {
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

$stmt = $pdo->prepare("SELECT name FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    echo json_encode(['error' => 'User not found']);
    exit();
}

$input = json_decode(file_get_contents('php://input'), true);

if ($method === 'POST') {
    if ($action === 'create') {
        $content = $input['content'] ?? '';
        if (!$content) {
            echo json_encode(['error' => 'Content is required']);
            exit();
        }

        $stmt = $pdo->prepare("INSERT INTO posts (content, author_id, author_name) VALUES (?, ?, ?)");
        $stmt->execute([$content, $userId, $user['name']]);
        
        echo json_encode(['message' => 'Post created', 'id' => $pdo->lastInsertId()]);
        
    } elseif ($action === 'comment') {
        $postId = $input['post_id'] ?? null;
        $content = $input['content'] ?? '';

        if (!$postId || !$content) {
            echo json_encode(['error' => 'Invalid data']);
            exit();
        }

        $stmt = $pdo->prepare("INSERT INTO comments (post_id, user_id, user_name, content) VALUES (?, ?, ?, ?)");
        $stmt->execute([$postId, $userId, $user['name'], $content]);
        
        echo json_encode(['message' => 'Comment added']);

    } elseif ($action === 'like') {
        $postId = $input['post_id'] ?? null;
        if (!$postId) exit();

        try {
            $stmt = $pdo->prepare("INSERT INTO likes (post_id, user_id) VALUES (?, ?)");
            $stmt->execute([$postId, $userId]);
            echo json_encode(['message' => 'Post liked']);
        } catch (PDOException $e) {
            if (strpos($e->getMessage(), 'UNIQUE') !== false) {
                // User already liked it, so let's unlike
                $stmt = $pdo->prepare("DELETE FROM likes WHERE post_id = ? AND user_id = ?");
                $stmt->execute([$postId, $userId]);
                echo json_encode(['message' => 'Post unliked']);
            } else {
                echo json_encode(['error' => 'Database error']);
            }
        }
    }
    exit();
}

echo json_encode(['error' => 'Invalid endpoint']);
