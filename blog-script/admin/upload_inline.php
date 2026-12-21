<?php
/** Uploads an image from the post editor (Toast UI image hook). */
require_once __DIR__ . '/../core.php';
require_admin();

header('Content-Type: application/json; charset=utf-8');

$token = (string) ($_GET['csrf'] ?? '');
if (!hash_equals(csrf_token(), $token)) {
    http_response_code(419);
    echo json_encode(['error' => 'Security check failed']);
    exit;
}

if (!isset($_FILES['image'])) {
    http_response_code(400);
    echo json_encode(['error' => 'No image uploaded']);
    exit;
}

$stored = store_image($_FILES['image'], __DIR__ . '/../media');
if ($stored === null) {
    http_response_code(400);
    echo json_encode(['error' => 'Only JPG, PNG, WebP or GIF up to 5 MB']);
    exit;
}

echo json_encode(['url' => 'media/' . $stored]);
