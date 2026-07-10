<?php
declare(strict_types=1);

require __DIR__ . '/../backend/cors.php';
require __DIR__ . '/../backend/pdo_conn.php';
require __DIR__ . '/../backend/require_login.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method Not Allowed']);
    exit;
}

$orderId = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;
$userId = $_SESSION['user_id'];

if (!$orderId) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Order ID required']);
    exit;
}

try {
    // Get order details (only for order owner or admin)
    $stmt = $conn->prepare('
        SELECT 
            o.order_id, o.order_number, o.customer_name, o.delivery_address,
            o.order_status, o.estimated_delivery_time, o.actual_delivery_time,
            o.total_amount, o.created_at, r.name as restaurant_name
        FROM orders o
        JOIN restaurants r ON o.restaurant_id = r.restaurant_id
        WHERE o.order_id = ? AND o.user_id = ?
    ');
    $stmt->execute([$orderId, $userId]);
    $order = $stmt->fetch();

    if (!$order) {
        http_response_code(404);
        echo json_encode(['ok' => false, 'error' => 'Order not found']);
        exit;
    }

    // Get order items
    $itemsStmt = $conn->prepare('
        SELECT oi.food_id, f.name, oi.quantity, oi.unit_price, (oi.quantity * oi.unit_price) as total
        FROM order_items oi
        JOIN foods f ON oi.food_id = f.food_id
        WHERE oi.order_id = ?
    ');
    $itemsStmt->execute([$orderId]);
    $items = $itemsStmt->fetchAll();

    $order['items'] = $items;

    http_response_code(200);
    echo json_encode([
        'ok' => true,
        'order' => $order
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Failed to fetch order']);
}
?>