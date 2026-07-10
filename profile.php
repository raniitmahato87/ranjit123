<?php
declare(strict_types=1);

require __DIR__ . '/../backend/cors.php';
require __DIR__ . '/../backend/pdo_conn.php';
require __DIR__ . '/../backend/require_login.php';

$userId = $_SESSION['user_id'];
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    // Get user profile
    try {
        $stmt = $conn->prepare('
            SELECT user_id, name, email_id, phone, address, city, postal_code, profile_image
            FROM users
            WHERE user_id = ?
        ');
        $stmt->execute([$userId]);
        $user = $stmt->fetch();

        if (!$user) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'error' => 'User not found']);
            exit;
        }

        echo json_encode(['ok' => true, 'data' => $user]);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['ok' => false, 'error' => 'Failed to fetch profile']);
    }
    exit;
}

if ($method === 'PUT') {
    // Update profile
    $data = json_decode(file_get_contents('php://input'), true);

    $name = $data['name'] ?? null;
    $phone = $data['phone'] ?? null;
    $address = $data['address'] ?? null;
    $city = $data['city'] ?? null;
    $postalCode = $data['postal_code'] ?? null;

    if (!$name) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Name is required']);
        exit;
    }

    try {
        $stmt = $conn->prepare('
            UPDATE users
            SET name = ?, phone = ?, address = ?, city = ?, postal_code = ?, updated_at = NOW()
            WHERE user_id = ?
        ');
        $stmt->execute([$name, $phone, $address, $city, $postalCode, $userId]);

        $_SESSION['user_name'] = $name;

        echo json_encode(['ok' => true, 'message' => 'Profile updated successfully']);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['ok' => false, 'error' => 'Failed to update profile']);
    }
    exit;
}

http_response_code(405);
echo json_encode(['ok' => false, 'error' => 'Method Not Allowed']);
?>
