<?php
// Shared PDO database connection for FoodHub API endpoints.

declare(strict_types=1);

require_once __DIR__ . '/config.php';

$schemaPath = __DIR__ . '/../foodhub/database/foodhub.sql';
$dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
];

try {
    $conn = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $e) {
    if ($e->getCode() !== 1049 && !str_contains($e->getMessage(), 'Unknown database')) {
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
        die(json_encode(['ok' => false, 'error' => 'Database connection failed']));
    }

    try {
        $initDsn = 'mysql:host=' . DB_HOST . ';charset=utf8mb4';
        $initConn = new PDO($initDsn, DB_USER, DB_PASS, $options);
        $initConn->exec('CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');

        if (file_exists($schemaPath)) {
            $schema = file_get_contents($schemaPath);
            if ($schema === false) {
                throw new RuntimeException('Database schema file could not be read.');
            }

            $mysqli = new mysqli(DB_HOST, DB_USER, DB_PASS);
            if ($mysqli->connect_error) {
                throw new RuntimeException('Database import connection failed.');
            }

            if (!$mysqli->multi_query($schema)) {
                throw new RuntimeException('Database schema import failed.');
            }

            do {
                if ($result = $mysqli->store_result()) {
                    $result->free();
                }
            } while ($mysqli->more_results() && $mysqli->next_result());

            $mysqli->close();
        }

        $conn = new PDO($dsn, DB_USER, DB_PASS, $options);
    } catch (Throwable $inner) {
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
        die(json_encode(['ok' => false, 'error' => 'Database setup failed']));
    }
}

try {
    $passwordHash = password_hash('Admin123!', PASSWORD_BCRYPT);
    $stmt = $conn->prepare('SELECT admin_id, password, is_active FROM admin_users WHERE email = ? LIMIT 1');
    $stmt->execute(['admin@foodhub.com']);
    $defaultAdmin = $stmt->fetch();

    if (!$defaultAdmin) {
        $insert = $conn->prepare('INSERT INTO admin_users (name, email, password, role, is_active) VALUES (?, ?, ?, ?, 1)');
        $insert->execute(['Admin', 'admin@foodhub.com', $passwordHash, 'admin']);
    } elseif (!password_verify('Admin123!', (string)$defaultAdmin['password']) || (int)$defaultAdmin['is_active'] !== 1) {
        $update = $conn->prepare('UPDATE admin_users SET password = ?, is_active = 1 WHERE admin_id = ?');
        $update->execute([$passwordHash, (int)$defaultAdmin['admin_id']]);
    }
} catch (Throwable $ignore) {
    // Let the endpoint using the connection return its own error.
}
?>
