<?php
require_once 'security.php';
require_once __DIR__ . '/rate_limit.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    http_response_code(405);
    exit('Invalid request!');
}

verify_csrf();
rate_limit_guard('comment', 10, 600);

$postId = (int) ($_POST['post_id'] ?? 0);
$name = trim((string) ($_POST['name'] ?? ''));
$email = trim((string) ($_POST['email'] ?? ''));
$comment = trim((string) ($_POST['comment'] ?? ''));

if ($postId <= 0 || $name === '' || $comment === '') {
    http_response_code(400);
    exit('Missing required fields.');
}

$stmt = $conn->prepare('SELECT slug FROM posts WHERE id = ? LIMIT 1');
$stmt->bind_param('i', $postId);
$stmt->execute();
$post = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$post) {
    http_response_code(404);
    exit('Post not found.');
}

$stmt = $conn->prepare('INSERT INTO comments (post_id, name, email, content) VALUES (?, ?, ?, ?)');
$stmt->bind_param('isss', $postId, $name, $email, $comment);

if ($stmt->execute()) {
    $stmt->close();
    redirect('post.php?slug=' . rawurlencode($post['slug']));
}

$stmt->close();
http_response_code(500);
echo 'Error saving comment.';
