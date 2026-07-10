<?php
declare(strict_types=1);

require __DIR__ . '/../backend/cors.php';
require __DIR__ . '/../backend/pdo_conn.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method Not Allowed']);
    exit;
}

$restaurantId = isset($_GET['id']) ? (int)$_GET['id'] : null;
$city = isset($_GET['city']) ? trim((string)$_GET['city']) : null;

try {
    if ($restaurantId) {
        // Get single restaurant with categories and foods
        $restStmt = $conn->prepare('
            SELECT * FROM restaurants
            WHERE restaurant_id = ? AND is_active = 1
        ');
        $restStmt->execute([$restaurantId]);
        $restaurant = $restStmt->fetch();

        if (!$restaurant) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'error' => 'Restaurant not found']);
            exit;
        }

        // Get categories
        $catStmt = $conn->prepare('
            SELECT category_id, name
            FROM categories
            WHERE restaurant_id = ?
            ORDER BY display_order
        ');
        $catStmt->execute([$restaurantId]);
        $categories = $catStmt->fetchAll();

        // Get foods
        $foodStmt = $conn->prepare('
            SELECT food_id, name, description, price, discount_price, image,
                   is_vegetarian, is_vegan, is_spicy, rating, category_id
            FROM foods
            WHERE restaurant_id = ? AND availability = 1
            ORDER BY category_id
        ');
        $foodStmt->execute([$restaurantId]);
        $foods = $foodStmt->fetchAll();

        // Get reviews
        $reviewStmt = $conn->prepare('
            SELECT r.rating, COUNT(*) as count
            FROM reviews r
            WHERE r.restaurant_id = ?
            GROUP BY r.rating
        ');
        $reviewStmt->execute([$restaurantId]);
        $reviewStats = $reviewStmt->fetchAll();

        $restaurant['categories'] = $categories;
        $restaurant['foods'] = $foods;
        $restaurant['review_stats'] = $reviewStats;

        echo json_encode(['ok' => true, 'data' => $restaurant]);
        exit;
    }

    // Get all restaurants
    if ($city) {
        $stmt = $conn->prepare('
            SELECT restaurant_id, name, description, logo_image, cover_image, delivery_fee,
                   delivery_time_min, delivery_time_max, rating, total_reviews, city
            FROM restaurants
            WHERE is_active = 1 AND city = ?
            ORDER BY rating DESC
        ');
        $stmt->execute([$city]);
    } else {
        $stmt = $conn->prepare('
            SELECT restaurant_id, name, description, logo_image, cover_image, delivery_fee,
                   delivery_time_min, delivery_time_max, rating, total_reviews, city
            FROM restaurants
            WHERE is_active = 1
            ORDER BY rating DESC
            LIMIT 50
        ');
        $stmt->execute([]);
    }

    $restaurants = $stmt->fetchAll();

    echo json_encode([
        'ok' => true,
        'data' => $restaurants,
        'count' => count($restaurants)
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Failed to fetch restaurants']);
}
?>
