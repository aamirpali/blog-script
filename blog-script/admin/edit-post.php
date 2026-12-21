<?php
require_once 'include/header.php';

$postId = (int) ($_GET['id'] ?? $_POST['post_id'] ?? 0);
$message = '';

if ($postId <= 0) {
    echo '<p class="alert alert-danger">Post ID not provided.</p>';
    require_once 'include/footer.php';
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $title = trim((string) ($_POST['title'] ?? ''));
    $content = (string) ($_POST['content'] ?? '');

    $stmt = $conn->prepare('SELECT featured_image FROM posts WHERE id = ? LIMIT 1');
    $stmt->bind_param('i', $postId);
    $stmt->execute();
    $existing = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    $featuredImage = $existing['featured_image'] ?? '';
    if (!empty($_FILES['featured_image']['name'])) {
        $stored = store_image($_FILES['featured_image'], __DIR__ . '/../media');
        if ($stored !== null) {
            $featuredImage = 'media/' . $stored;
        } else {
            $message = 'Image rejected: only JPG, PNG, WebP or GIF up to 5 MB.';
        }
    }

    if (!empty($_FILES['inline_image']['name'])) {
        $storedInline = store_image($_FILES['inline_image'], __DIR__ . '/../media');
        if ($storedInline !== null) {
            $content .= "\n\n![image](media/" . $storedInline . ")";
        } else {
            $message = 'Inline image rejected: only JPG, PNG, WebP or GIF up to 5 MB.';
        }
    }

    $stmt = $conn->prepare('UPDATE posts SET title = ?, content = ?, featured_image = ?, category = ? WHERE id = ?');
    $category = trim((string) ($_POST['category'] ?? 'General'));
    if ($category === '') {
        $category = 'General';
    }
    $stmt->bind_param('ssssi', $title, $content, $featuredImage, $category, $postId);
    $message = $stmt->execute() ? 'Post updated successfully!' : 'Error updating post.';
    $stmt->close();
}

$stmt = $conn->prepare('SELECT * FROM posts WHERE id = ? LIMIT 1');
$stmt->bind_param('i', $postId);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$row) {
    echo '<p class="alert alert-danger">Post not found.</p>';
    require_once 'include/footer.php';
    exit;
}
?>

<div class="container mt-4">
    <h2>Edit Post</h2>

    <?php if ($message !== ''): ?>
        <div class="alert alert-info"><?php echo e($message); ?></div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="post_id" value="<?php echo (int) $postId; ?>">

        <div class="mb-3">
            <label for="title">Title:</label>
            <input type="text" name="title" id="title" class="form-control" value="<?php echo e($row['title']); ?>" required>
        </div>

        <div class="mb-3">
            <label for="content">Content:</label>
            <textarea name="content" id="content" class="form-control" rows="10"><?php echo e($row['content']); ?></textarea>
        </div>

        <div class="mb-3">
            <label for="inline_image">Add image inside post (optional):</label>
            <input type="file" name="inline_image" id="inline_image" class="form-control-file" accept="image/*">
            <div class="form-text">Saved to media/ and appended to the post content.</div>
        </div>

        <div class="mb-3">
            <label for="category">Category:</label>
            <input type="text" name="category" id="category" class="form-control" value="<?php echo e((string) ($row['category'] ?? 'General')); ?>">
        </div>

        <div class="mb-3">
            <label for="featured_image">Featured Image:</label>
            <input type="file" name="featured_image" id="featured_image" class="form-control-file" accept="image/*">
            <?php if (!empty($row['featured_image'])): ?>
                <img src="../<?php echo e($row['featured_image']); ?>" alt="Current Featured Image" class="img-fluid mt-2" style="max-height:160px">
            <?php endif; ?>
        </div>

        <button type="submit" class="btn btn-primary">Save Changes</button>
    </form>
</div>

<script src="https://cdn.tiny.cloud/1/pn2eewkqubpw7ilry9yckz45oeplbrzjlkj43ncdtgyo2rks/tinymce/6/tinymce.min.js" referrerpolicy="origin"></script>
<script>tinymce.init({ selector: '#content' });</script>

<?php require_once 'include/footer.php'; ?>
