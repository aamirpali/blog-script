<?php
require_once __DIR__ . '/../security.php';
require_admin();

$id = (int) ($_GET['id'] ?? 0);
$token = (string) ($_GET['csrf'] ?? '');

if ($id > 0 && hash_equals(csrf_token(), $token)) {
    $stmt = $conn->prepare('DELETE FROM posts WHERE id = ?');
    if ($stmt) {
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $stmt->close();
        $msg = 'Post deleted successfully';
    } else {
        $msg = 'Could not delete the post.';
    }
} else {
    $msg = 'Invalid or expired request.';
}

require_once 'include/header.php';
?>
<div class="col-md-12">
    <p><?php echo e($msg ?? ''); ?></p>
</div>
<div class="col-md-12">
    <a href="blogs.php" class="btn btn-secondary">Back to Posts</a>
</div>
<?php require_once 'include/footer.php'; ?>
