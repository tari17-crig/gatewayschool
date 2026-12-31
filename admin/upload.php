<?php

/**
 * Ernest Gateway Education Services - Image Upload Handler
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/models/Auth.php';

$auth = new Auth();
if (!$auth->check()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_FILES['image'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'No image file uploaded']);
    exit();
}

$file = $_FILES['image'];
if ($file['error'] !== UPLOAD_ERR_OK) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Upload error code: ' . $file['error']]);
    exit();
}

// Max 8MB
if ($file['size'] > 8 * 1024 * 1024) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Image file must be under 8MB']);
    exit();
}

$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mimeType = finfo_file($finfo, $file['tmp_name']);
finfo_close($finfo);

$allowedTypes = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
    'image/gif'  => 'gif'
];

if (!isset($allowedTypes[$mimeType])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid file format. Only JPG, PNG, WEBP, and GIF are permitted.']);
    exit();
}

$ext = $allowedTypes[$mimeType];
$uploadDir = dirname(__DIR__) . '/assets/images/uploads';
if (!is_dir($uploadDir)) {
    @mkdir($uploadDir, 0755, true);
}

$newFileName = 'img_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
$targetPath = $uploadDir . '/' . $newFileName;

if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Failed to save uploaded file. Check directory permissions.']);
    exit();
}

$relativeUrl = 'assets/images/uploads/' . $newFileName;

echo json_encode([
    'success' => true,
    'url'     => $relativeUrl,
    'message' => 'Image uploaded successfully!'
]);
