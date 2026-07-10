<?php
// Database connection file for FoodHub
require_once __DIR__ . '/config.php';

$host = DB_HOST;
$username = DB_USER;
$password = DB_PASS;
$database = DB_NAME;

$schemaPath = __DIR__ . '/../foodhub/database/foodhub.sql';

// Create connection
$conn = new mysqli($host, $username, $password, $database);

if ($conn->connect_errno) {
    if ($conn->connect_errno === 1049) {
        // Database does not exist; create it and import schema
        $createConn = new mysqli($host, $username, $password);
        if ($createConn->connect_error) {
            die("Database Connection Failed: " . $createConn->connect_error);
        }

        if (!$createConn->query("CREATE DATABASE IF NOT EXISTS `$database` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci")) {
            die("Database Creation Failed: " . $createConn->error);
        }

        $createConn->close();
        $conn = new mysqli($host, $username, $password, $database);

        if ($conn->connect_error) {
            die("Database Connection Failed after creation: " . $conn->connect_error);
        }

        if (file_exists($schemaPath)) {
            $schema = file_get_contents($schemaPath);
            if ($schema === false) {
                die("Database schema file could not be read: $schemaPath");
            }

            if (!$conn->multi_query($schema)) {
                die("Database schema import failed: " . $conn->error);
            }

            do {
                if ($result = $conn->store_result()) {
                    $result->free();
                }
            } while ($conn->more_results() && $conn->next_result());
        }
    } else {
        die("Database Connection Failed: " . $conn->connect_error);
    }
}

// Set charset (important for Nepali/English text)
$conn->set_charset("utf8");

?>