<?php
// Utility script (run once in browser) to reset admin password to Admin123!
// WARNING: This is not for production.
// Access: /CollegeProject/FoodHubNepal/admin/reset_admin_password_runtime.php?secret=YOUR_SECRET

declare(strict_types=1);

require __DIR__ . '/../backend/pdo_conn.php';

$secret = $_GET['secret'] ?? '';
if ($secret !== 'reset123') {
    http_response_code(403);
    echo 'Forbidden';
    exit;
}

$password = 'Admin123!';
$hash = password_hash($password, PASSWORD_BCRYPT);

$stmt = $conn->prepare('UPDATE admin_users SET password = ?, is_active = 1 WHERE email = ?');
$stmt->execute([$hash, 'admin@foodhub.com']);

echo 'Admin password reset done for admin@foodhub.com with password: Admin123!';

