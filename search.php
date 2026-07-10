<?php
declare(strict_types=1);

require __DIR__ . '/../backend/cors.php';
require __DIR__ . '/../backend/pdo_conn.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method Not Allowed']);
    exit;
}

$query = isset($_GET['q']) ? trim((string)$_GET['q']) : '';
$restaurantId = isset($_GET['restaurant_id']) ? (int)$_GET['restaurant_id'] : null;

if (strlen($query) < 2) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Search query too short']);
    exit;
}

try {
    $searchTerm = '%' . $query . '%';
    
    if ($restaurantId) {
        $stmt = $conn->prepare('
            SELECT f.food_id, f.name, f.description, f.price, f.discount_price,
                   f.image, f.rating, f.restaurant_id, r.name as restaurant_name,
                   c.name as category, "food" as result_type
            FROM foods f
            JOIN restaurants r ON f.restaurant_id = r.restaurant_id
            LEFT JOIN categories c ON f.category_id = c.category_id
            WHERE f.restaurant_id = ?
            AND f.name LIKE ?
            AND f.availability = 1 AND r.is_active = 1
            ORDER BY
                CASE
                    WHEN f.name LIKE ? THEN 0
                    ELSE 1
                END,
                f.rating DESC
            LIMIT 20
        ');
        $stmt->execute([
            $restaurantId,
            $searchTerm,
            $searchTerm
        ]);

        $results = $stmt->fetchAll();
    } else {
        $foodStmt = $conn->prepare('
            SELECT f.food_id, f.name, f.description, f.price, f.discount_price,
                   f.image, f.rating, f.restaurant_id, r.name as restaurant_name,
                   c.name as category, "food" as result_type, r.city
            FROM foods f
            JOIN restaurants r ON f.restaurant_id = r.restaurant_id
            LEFT JOIN categories c ON f.category_id = c.category_id
            WHERE f.name LIKE ?
            AND f.availability = 1 AND r.is_active = 1
            ORDER BY
                CASE
                    WHEN f.name LIKE ? THEN 0
                    ELSE 1
                END,
                f.rating DESC,
                r.name
            LIMIT 20
        ');
        $foodStmt->execute([
            $searchTerm,
            $searchTerm
        ]);

        $restaurantStmt = $conn->prepare('
            SELECT restaurant_id, name as restaurant_name, description, city,
                   delivery_fee, delivery_time_min, delivery_time_max,
                   logo_image, cover_image, rating, total_reviews,
                   "restaurant" as result_type
            FROM restaurants
            WHERE name LIKE ? AND is_active = 1
            ORDER BY
                CASE
                    WHEN name LIKE ? THEN 0
                    ELSE 1
                END,
                rating DESC,
                name
            LIMIT 20
        ');
        $restaurantStmt->execute([
            $searchTerm,
            $searchTerm
        ]);

        $results = array_merge($foodStmt->fetchAll(), $restaurantStmt->fetchAll());
        $results = array_slice($results, 0, 20);
    }

    http_response_code(200);
    echo json_encode([
        'ok' => true,
        'data' => $results,
        'count' => count($results)
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Search failed']);
}
?>
