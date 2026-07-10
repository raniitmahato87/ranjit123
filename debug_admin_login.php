<?php
declare(strict_types=1);

require __DIR__ . '/../backend/conn.php';

header('Content-Type: text/plain; charset=utf-8');

$email = 'admin@foodhub.com';

try {
    $stmt = $conn->prepare('SELECT admin_id, email, role, is_active, password FROM admin_users WHERE email = ? LIMIT 1');
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $admin = $stmt->get_result()->fetch_assoc();

    if (!$admin) {
        echo "NOT_FOUND";
        exit;
    }

    echo "FOUND\n";
    echo "admin_id=" . (int)$admin['admin_id'] . "\n";
    echo "role=" . (string)$admin['role'] . "\n";
    echo "is_active=" . (int)$admin['is_active'] . "\n";

    $storedHash = (string)$admin['password'];
    echo "hash_prefix=" . substr($storedHash, 0, 12) . "\n";

    $check = password_verify('Admin123!', $storedHash);
    echo 'password_verify(Admin123!)=' . ($check ? 'true' : 'false') . "\n";

} catch (Throwable $e) {
    http_response_code(500);
    echo 'ERROR: ' . $e->getMessage();
}

