<?php
declare(strict_types=1);

require __DIR__ . '/../../backend/cors.php';
require __DIR__ . '/../../backend/pdo_conn.php';

session_start();

if (empty($_SESSION['admin_id'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method Not Allowed']);
    exit;
}

try {
    // Get dashboard statistics
    $totalOrdersStmt = $conn->prepare('SELECT COUNT(*) as count FROM orders');
    $totalOrdersStmt->execute();
    $totalOrders = $totalOrdersStmt->fetch()['count'] ?? 0;

    $totalRevenueStmt = $conn->prepare('SELECT SUM(total_amount) as total FROM orders WHERE payment_status = "completed"');
    $totalRevenueStmt->execute();
    $totalRevenue = $totalRevenueStmt->fetch()['total'] ?? 0;

    $totalUsersStmt = $conn->prepare('SELECT COUNT(*) as count FROM users WHERE is_active = 1');
    $totalUsersStmt->execute();
    $totalUsers = $totalUsersStmt->fetch()['count'] ?? 0;

    $totalRestaurantsStmt = $conn->prepare('SELECT COUNT(*) as count FROM restaurants WHERE is_active = 1');
    $totalRestaurantsStmt->execute();
    $totalRestaurants = $totalRestaurantsStmt->fetch()['count'] ?? 0;

    $pendingOrdersStmt = $conn->prepare('SELECT COUNT(*) as count FROM orders WHERE order_status = "pending"');
    $pendingOrdersStmt->execute();
    $pendingOrders = $pendingOrdersStmt->fetch()['count'] ?? 0;

    // Get recent orders
    $recentStmt = $conn->prepare('
        SELECT o.order_id, o.order_number, o.customer_name, o.total_amount, o.order_status, o.created_at,
               r.name as restaurant_name
        FROM orders o
        JOIN restaurants r ON o.restaurant_id = r.restaurant_id
        ORDER BY o.created_at DESC
        LIMIT 10
    ');
    $recentStmt->execute();
    $recentOrders = $recentStmt->fetchAll();

    echo json_encode([
        'ok' => true,
        'stats' => [
            'total_orders' => (int)$totalOrders,
            'total_revenue' => (float)$totalRevenue,
            'total_users' => (int)$totalUsers,
            'total_restaurants' => (int)$totalRestaurants,
            'pending_orders' => (int)$pendingOrders
        ],
        'recent_orders' => $recentOrders
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Failed to fetch dashboard data']);
}
?>
