<?php
declare(strict_types=1);

require __DIR__ . '/../backend/cors.php';
require __DIR__ . '/../backend/pdo_conn.php';
require __DIR__ . '/../backend/require_login.php';

$userId = $_SESSION['user_id'];
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    // Get cart items
    try {
        $stmt = $conn->prepare('
            SELECT c.cart_id, c.food_id, c.quantity, c.restaurant_id,
                   f.name, f.price, f.discount_price, f.image,
                   r.name as restaurant_name
            FROM cart c
            JOIN foods f ON c.food_id = f.food_id
            JOIN restaurants r ON c.restaurant_id = r.restaurant_id
            WHERE c.user_id = ?
            ORDER BY c.restaurant_id, f.name
        ');
        $stmt->execute([$userId]);
        $items = $stmt->fetchAll();

        // Group by restaurant
        $cartByRestaurant = [];
        foreach ($items as $item) {
            $restId = $item['restaurant_id'];
            if (!isset($cartByRestaurant[$restId])) {
                $cartByRestaurant[$restId] = [
                    'restaurant_id' => $restId,
                    'restaurant_name' => $item['restaurant_name'],
                    'items' => []
                ];
            }
            $cartByRestaurant[$restId]['items'][] = $item;
        }

        echo json_encode([
            'ok' => true,
            'data' => array_values($cartByRestaurant),
            'count' => count($items)
        ]);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['ok' => false, 'error' => 'Failed to fetch cart']);
    }
    exit;
}

if ($method === 'POST') {
    // Add item to cart
    $data = json_decode(file_get_contents('php://input'), true);
    $foodId = $data['food_id'] ?? null;
    $restaurantId = $data['restaurant_id'] ?? null;
    $quantity = $data['quantity'] ?? 1;

    if (!$foodId || !$restaurantId || $quantity < 1) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Invalid data']);
        exit;
    }

    try {
        $stmt = $conn->prepare('
            INSERT INTO cart (user_id, restaurant_id, food_id, quantity)
            VALUES (?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE quantity = quantity + ?
        ');
        $stmt->execute([$userId, $restaurantId, $foodId, $quantity, $quantity]);

        http_response_code(201);
        echo json_encode(['ok' => true, 'message' => 'Item added to cart']);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['ok' => false, 'error' => 'Failed to add item']);
    }
    exit;
}

if ($method === 'PUT') {
    // Update cart item
    $data = json_decode(file_get_contents('php://input'), true);
    $cartId = $data['cart_id'] ?? null;
    $quantity = $data['quantity'] ?? 1;

    if (!$cartId || $quantity < 0) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Invalid data']);
        exit;
    }

    try {
        if ($quantity === 0) {
            $stmt = $conn->prepare('DELETE FROM cart WHERE cart_id = ? AND user_id = ?');
        } else {
            $stmt = $conn->prepare('UPDATE cart SET quantity = ? WHERE cart_id = ? AND user_id = ?');
            $stmt->bindParam(1, $quantity);
            $stmt->bindParam(2, $cartId);
            $stmt->bindParam(3, $userId);
        }

        if ($quantity === 0) {
            $stmt->execute([$cartId, $userId]);
            echo json_encode(['ok' => true, 'message' => 'Item removed from cart']);
        } else {
            $stmt->execute();
            echo json_encode(['ok' => true, 'message' => 'Cart updated']);
        }
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['ok' => false, 'error' => 'Failed to update cart']);
    }
    exit;
}

if ($method === 'DELETE') {
    // Clear cart
    try {
        $stmt = $conn->prepare('DELETE FROM cart WHERE user_id = ?');
        $stmt->execute([$userId]);

        echo json_encode(['ok' => true, 'message' => 'Cart cleared']);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['ok' => false, 'error' => 'Failed to clear cart']);
    }
    exit;
}

http_response_code(405);
echo json_encode(['ok' => false, 'error' => 'Method Not Allowed']);
?>
