<?php
declare(strict_types=1);

require __DIR__ . '/../backend/conn.php';

if (empty($_SESSION['admin_id'])) {
    http_response_code(401);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => false, 'error' => 'Unauthorized']);
    exit;
}

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method Not Allowed']);
    exit;
}

if (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Image file is required']);
    exit;
}

// Validate file
$tmpPath = $_FILES['image']['tmp_name'];
$originalName = (string)($_FILES['image']['name'] ?? '');
$size = (int)($_FILES['image']['size'] ?? 0);

$maxSize = 5 * 1024 * 1024; // 5MB
if ($size <= 0 || $size > $maxSize) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'File size must be <= 5MB']);
    exit;
}

$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = $finfo->file($tmpPath);
$allowed = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
    'image/gif'  => 'gif',
];

if (!isset($allowed[$mime])) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Invalid image type']);
    exit;
}

$ext = $allowed[$mime];

// Ensure upload directory
$uploadDir = __DIR__ . '/../uploads/food-images';
if (!is_dir($uploadDir) && !mkdir($uploadDir, 0775, true)) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Could not create upload directory']);
    exit;
}

// Create safe filename
$base = preg_replace('/[^a-zA-Z0-9_-]/', '', pathinfo($originalName, PATHINFO_FILENAME));
$base = $base !== '' ? $base : 'food';
$filename = sprintf('%s_%d.%s', $base, time(), $ext);
$destPath = $uploadDir . '/' . $filename;

if (!move_uploaded_file($tmpPath, $destPath)) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Failed to move uploaded file']);
    exit;
}

// Return path to store in DB (relative path used by frontend)
$relativePath = 'uploads/food-images/' . $filename;

echo json_encode(['ok' => true, 'image' => $relativePath]);

