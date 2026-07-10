<?php
declare(strict_types=1);

require __DIR__ . '/../backend/cors.php';
require __DIR__ . '/../backend/pdo_conn.php';

session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method Not Allowed']);
    exit;
}

$name = isset($_POST['name']) ? trim((string)$_POST['name']) : '';
$email = isset($_POST['email']) ? trim((string)$_POST['email']) : '';
$phone = isset($_POST['phone']) ? trim((string)$_POST['phone']) : '';
$password = isset($_POST['password']) ? (string)$_POST['password'] : '';
$confirmPassword = isset($_POST['confirm_password']) ? (string)$_POST['confirm_password'] : '';

// Validation
if (empty($name) || empty($email) || empty($password) || empty($confirmPassword)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'All fields are required']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Invalid email address', 'received_email' => $email]);
    exit;
}


if ($password !== $confirmPassword) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Passwords do not match']);
    exit;
}

if (strlen($password) < 6) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Password must be at least 6 characters']);
    exit;
}

if (strlen($phone) < 10 || !preg_match('/^\d{10,15}$/', $phone)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Invalid phone number']);
    exit;
}

try {
    // Check if email already exists
    $check = $conn->prepare('SELECT user_id FROM users WHERE email_id = ? LIMIT 1');
    $check->execute([$email]);
    if ($check->fetch()) {
        http_response_code(409);
        echo json_encode(['ok' => false, 'error' => 'Email already registered']);
        exit;
    }

    // Hash password
    $hashedPassword = password_hash($password, PASSWORD_BCRYPT);

    // Insert user
    $stmt = $conn->prepare('
        INSERT INTO users (name, email_id, phone, password, is_active) 
        VALUES (?, ?, ?, ?, 1)
    ');
    $stmt->execute([$name, $email, $phone, $hashedPassword]);

    $userId = $conn->lastInsertId();
    $_SESSION['user_id'] = (int)$userId;
    $_SESSION['user_name'] = $name;

    http_response_code(201);
    echo json_encode([
        'ok' => true,
        'message' => 'Signup successful',
        'user_id' => (int)$userId,
        'name' => $name
    ]);

} catch (PDOException $e) {
    http_response_code(500);

    // Provide useful error details when debugging.
    // Enable by using: api/signup.php?debug=1
    $debug = isset($_GET['debug']) && $_GET['debug'] === '1';
    $detail = $e->getMessage();

    echo json_encode([
        'ok' => false,
        'error' => 'Signup failed',
        'detail' => $debug ? $detail : null
    ]);
}
?>

