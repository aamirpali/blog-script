<?php
require_once __DIR__ . '/../security.php';
require_admin();

$id = (int) ($_GET['id'] ?? 0);
$token = (string) ($_GET['csrf'] ?? '');

if ($id > 0 && hash_equals(csrf_token(), $token)) {
    $stmt = $conn->prepare('DELETE FROM users WHERE id = ?');
    if ($stmt) {
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $stmt->close();
    }
}

redirect('users-list.php');
