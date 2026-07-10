<?php
declare(strict_types=1);

require __DIR__ . '/../backend/cors.php';
require __DIR__ . '/../backend/pdo_conn.php';
require __DIR__ . '/../backend/require_login.php';

$userId = $_SESSION['user_id'];
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    // Get reviews for a food item
    $foodId = isset($_GET['food_id']) ? (int)$_GET['food_id'] : null;

    if (!$foodId) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Food ID required']);
        exit;
    }

    try {
        $stmt = $conn->prepare('
            SELECT r.review_id, r.rating, r.comment, r.created_at, u.name as user_name
            FROM reviews r
            JOIN users u ON r.user_id = u.user_id
            WHERE r.food_id = ?
            ORDER BY r.created_at DESC
            LIMIT 50
        ');
        $stmt->execute([$foodId]);
        $reviews = $stmt->fetchAll();

        echo json_encode(['ok' => true, 'data' => $reviews, 'count' => count($reviews)]);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['ok' => false, 'error' => 'Failed to fetch reviews']);
    }
    exit;
}

if ($method === 'POST') {
    // Add review
    $data = json_decode(file_get_contents('php://input'), true);
    $foodId = $data['food_id'] ?? null;
    $restaurantId = $data['restaurant_id'] ?? null;
    $rating = $data['rating'] ?? null;
    $comment = $data['comment'] ?? '';
    $orderId = $data['order_id'] ?? null;

    if (!$foodId || !$restaurantId || !$rating) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Food ID, restaurant ID, and rating are required']);
        exit;
    }

    if ($rating < 1 || $rating > 5) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Rating must be between 1 and 5']);
        exit;
    }

    try {
        $stmt = $conn->prepare('
            INSERT INTO reviews (user_id, food_id, restaurant_id, order_id, rating, comment)
            VALUES (?, ?, ?, ?, ?, ?)
        ');
        $stmt->execute([$userId, $foodId, $restaurantId, $orderId, $rating, $comment]);

        http_response_code(201);
        echo json_encode(['ok' => true, 'message' => 'Review added successfully']);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['ok' => false, 'error' => 'Failed to add review']);
    }
    exit;
}

http_response_code(405);
echo json_encode(['ok' => false, 'error' => 'Method Not Allowed']);
?>
