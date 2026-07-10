<?php
declare(strict_types=1);

// Simple debug helper: dump request body and exit.
// Access by appending ?debug=1&tag=XYZ

if (!isset($_GET['debug']) || $_GET['debug'] !== '1') {
    http_response_code(404);
    exit;
}

tag = $_GET['tag'] ?? '';

header('Content-Type: text/plain; charset=utf-8');
echo "TAG: " . $tag . "\n";
echo "REQUEST_METHOD=" . ($_SERVER['REQUEST_METHOD'] ?? '') . "\n";
echo "CONTENT_TYPE=" . ($_SERVER['CONTENT_TYPE'] ?? '') . "\n";

echo "POST=" . json_encode($_POST, JSON_PRETTY_PRINT) . "\n";
echo "FILES=" . json_encode($_FILES, JSON_PRETTY_PRINT) . "\n";
echo "RAW_BODY=";
$raw = file_get_contents('php://input');
echo $raw ? $raw : '(empty)';
echo "\n";
exit;

