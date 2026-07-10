<?php
declare(strict_types=1);

require __DIR__ . '/../backend/cors.php';

session_start();

session_destroy();

http_response_code(200);
echo json_encode(['ok' => true, 'message' => 'Logged out successfully']);
?>
