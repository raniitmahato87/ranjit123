<?php
declare(strict_types=1);

require __DIR__ . '/../backend/cors.php';

session_start();

$isLoggedIn = isset($_SESSION['user_id']);

http_response_code(200);
echo json_encode([
    'ok' => true,
    'logged_in' => $isLoggedIn,
    'user_id' => $isLoggedIn ? (int)$_SESSION['user_id'] : null,
    'user_name' => $isLoggedIn ? (string)$_SESSION['user_name'] : null
]);
?>
