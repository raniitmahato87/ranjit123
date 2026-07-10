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

$userId = $_SESSION['user_id'];
$status = isset($_GET['status']) ? trim((string)$_GET['status']) : null;
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 20;
$offset = isset($_GET['offset']) ? (int)$_GET['offset'] : 0;

try {
    if ($status) {
        $stmt = $conn->prepare('
            SELECT o.order_id, o.order_number, o.restaurant_id, r.name as restaurant_name,
                   o.customer_name, o.total_amount, o.order_status, o.payment_status,
                   o.created_at, o.estimated_delivery_time
            FROM orders o
            JOIN restaurants r ON o.restaurant_id = r.restaurant_id
            WHERE o.user_id = ? AND o.order_status = ?
            ORDER BY o.created_at DESC
            LIMIT ? OFFSET ?
        ');
        $stmt->execute([$userId, $status, $limit, $offset]);
    } else {
        $stmt = $conn->prepare('
            SELECT o.order_id, o.order_number, o.restaurant_id, r.name as restaurant_name,
                   o.customer_name, o.total_amount, o.order_status, o.payment_status,
                   o.created_at, o.estimated_delivery_time
            FROM orders o
            JOIN restaurants r ON o.restaurant_id = r.restaurant_id
            WHERE o.user_id = ?
            ORDER BY o.created_at DESC
            LIMIT ? OFFSET ?
        ');
        $stmt->execute([$userId, $limit, $offset]);
    }

    $orders = $stmt->fetchAll();

    // Get total count
    $countStmt = $conn->prepare('SELECT COUNT(*) as total FROM orders WHERE user_id = ?');
    $countStmt->execute([$userId]);
    $countResult = $countStmt->fetch();
    $totalOrders = $countResult['total'] ?? 0;

    echo json_encode([
        'ok' => true,
        'data' => $orders,
        'count' => count($orders),
        'total' => $totalOrders,
        'limit' => $limit,
        'offset' => $offset
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Failed to fetch orders']);
}
?>
