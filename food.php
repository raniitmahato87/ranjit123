<?php
declare(strict_types=1);

require __DIR__ . '/../backend/cors.php';
require __DIR__ . '/../backend/pdo_conn.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method Not Allowed']);
    exit;
}

$restaurantId = isset($_GET['restaurant_id']) ? (int)$_GET['restaurant_id'] : null;
$categoryId = isset($_GET['category_id']) ? (int)$_GET['category_id'] : null;
$foodId = isset($_GET['food_id']) ? (int)$_GET['food_id'] : null;

try {
    // Get specific food
    if ($foodId) {
        $stmt = $conn->prepare('
            SELECT f.*, r.name as restaurant_name, c.name as category
            FROM foods f
            JOIN restaurants r ON f.restaurant_id = r.restaurant_id
            LEFT JOIN categories c ON f.category_id = c.category_id
            WHERE f.food_id = ? AND f.availability = 1
        ');
        $stmt->execute([$foodId]);
        $food = $stmt->fetch();

        if (!$food) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'error' => 'Food not found']);
            exit;
        }

        echo json_encode(['ok' => true, 'data' => $food]);
        exit;
    }

    // Get foods by category
    if ($categoryId) {
        $stmt = $conn->prepare('
            SELECT f.food_id, f.restaurant_id, f.name, f.description, f.price, f.discount_price,
                   f.image, f.rating, f.is_vegetarian, f.is_vegan, f.is_spicy
            FROM foods f
            WHERE f.category_id = ? AND f.availability = 1
            ORDER BY f.rating DESC
        ');
        $stmt->execute([$categoryId]);
        $foods = $stmt->fetchAll();

        echo json_encode(['ok' => true, 'data' => $foods, 'count' => count($foods)]);
        exit;
    }

    // Get all foods by restaurant or all available
    if ($restaurantId) {
        $stmt = $conn->prepare('
            SELECT f.food_id, f.restaurant_id, f.name, f.description, f.price, f.discount_price,
                   f.image, f.rating, f.is_vegetarian, f.is_vegan, f.is_spicy,
                   c.name as category
            FROM foods f
            LEFT JOIN categories c ON f.category_id = c.category_id
            WHERE f.restaurant_id = ? AND f.availability = 1
            ORDER BY c.display_order, f.rating DESC
        ');
        $stmt->execute([$restaurantId]);
    } else {
        $stmt = $conn->prepare('
            SELECT f.food_id, f.restaurant_id, f.name, f.description, f.price, f.discount_price,
                   f.image, f.rating, f.is_vegetarian, f.is_vegan, f.is_spicy,
                   r.name as restaurant_name, c.name as category
            FROM foods f
            JOIN restaurants r ON f.restaurant_id = r.restaurant_id
            LEFT JOIN categories c ON f.category_id = c.category_id
            WHERE f.availability = 1 AND r.is_active = 1
            ORDER BY f.updated_at DESC, f.food_id DESC
        ');
        $stmt->execute([]);
    }

    $foods = $stmt->fetchAll();

    http_response_code(200);
    echo json_encode([
        'ok' => true,
        'data' => $foods,
        'count' => count($foods)
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Failed to fetch foods']);
}
?>
