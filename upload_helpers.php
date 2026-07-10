<?php
declare(strict_types=1);

function uploadAdminImage(string $fieldName, string $subDirectory, string $fallbackBaseName, ?string &$error): ?string
{
    if (!isset($_FILES[$fieldName]) || $_FILES[$fieldName]['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if ($_FILES[$fieldName]['error'] !== UPLOAD_ERR_OK) {
        $error = 'Image upload failed. Please choose the image again.';
        return null;
    }

    $tmpPath = $_FILES[$fieldName]['tmp_name'];
    $originalName = (string)($_FILES[$fieldName]['name'] ?? '');
    $size = (int)($_FILES[$fieldName]['size'] ?? 0);

    $maxSize = 5 * 1024 * 1024;
    if ($size <= 0 || $size > $maxSize) {
        $error = 'Image file size must be 5MB or less.';
        return null;
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($tmpPath);
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
    ];

    if (!isset($allowed[$mime])) {
        $error = 'Only JPG, PNG, WEBP, and GIF images are allowed.';
        return null;
    }

    $uploadDir = __DIR__ . '/../uploads/' . trim($subDirectory, '/');
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0775, true)) {
        $error = 'Could not create upload directory.';
        return null;
    }

    $base = preg_replace('/[^a-zA-Z0-9_-]/', '', pathinfo($originalName, PATHINFO_FILENAME));
    $base = $base !== '' ? $base : $fallbackBaseName;
    $filename = sprintf('%s_%s.%s', $base, bin2hex(random_bytes(6)), $allowed[$mime]);
    $destPath = $uploadDir . '/' . $filename;

    if (!move_uploaded_file($tmpPath, $destPath)) {
        $error = 'Failed to save uploaded image.';
        return null;
    }

    return 'uploads/' . trim($subDirectory, '/') . '/' . $filename;
}

function adminAssetSrc(?string $path): string
{
    $path = trim((string)$path);
    if ($path === '') {
        return '../images/logo.png';
    }

    if (preg_match('/^https?:\/\//i', $path) || str_starts_with($path, '../')) {
        return $path;
    }

    return '../' . ltrim($path, '/');
}
?>
