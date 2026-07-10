<?php
declare(strict_types=1);
require __DIR__ . '/../backend/pdo_conn.php';

header('Content-Type: text/plain; charset=utf-8');

// Prints first 5 users for debugging
$stmt = $conn->query('SELECT user_id, name, email_id, phone, is_active FROM users ORDER BY user_id DESC LIMIT 5');
$rows = $stmt->fetchAll();

foreach ($rows as $r) {
    echo 'user_id='.(int)$r['user_id']."\n";
    echo 'email_id='.(string)$r['email_id']."\n";
    echo 'phone='.(string)$r['phone']."\n";
    echo 'is_active='.(int)$r['is_active']."\n";
    echo "----\n";
}

