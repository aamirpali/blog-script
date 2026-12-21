<?php
require_once 'include/header.php';

function slugify($text)
{
    // Replace non-alphanumeric characters with hyphens
    $text = preg_replace('~[^\pL\d]+~u', '-', $text);
    // Transliterate characters to ASCII
    $text = iconv('utf-8', 'us-ascii//TRANSLIT', $text);
    // Remove characters that are not letters, numbers, or hyphens
    $text = preg_replace('~[^-\w]+~', '', $text);
    // Trim hyphens from the beginning and end of the string
    $text = trim($text, '-');
    // Convert the slug to lowercase
    $text = strtolower($text);
    if (empty($text)) {
        return 'n-a';
    }
    return $text;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    if (empty($_POST['title']) || empty($_POST['content']) || empty($_POST['author_id'])) {
        $error = 'Title, content, and author are required fields.';
    } else {
        $title = trim((string) $_POST['title']);
        $content = (string) $_POST['content'];
        $slug = slugify($title);
        $authorId = (int) $_POST['author_id'];
        $category = trim((string) ($_POST['category'] ?? 'General'));
        if ($category === '') {
            $category = 'General';
        }

        $featuredImage = '';
        if (!empty($_FILES['featured_image']['name'])) {
            $stored = store_image($_FILES['featured_image'], __DIR__ . '/../media');
            if ($stored === null) {
                $error = 'Image rejected: only JPG, PNG, WebP or GIF up to 5 MB.';
            } else {
                $featuredImage = 'media/' . $stored;
            }
        } else {
            $error = 'A featured image is required.';
        }

        $inlineImage = '';
        if (!empty($_FILES['inline_image']['name'])) {
            $storedInline = store_image($_FILES['inline_image'], __DIR__ . '/../media');
            if ($storedInline === null) {
                $error = 'Inline image rejected: only JPG, PNG, WebP or GIF up to 5 MB.';
            } else {
                $inlineImage = 'media/' . $storedInline;
            }
        }

        if ($error === '') {
            if ($inlineImage !== '') {
                $content .= "\n\n![image](" . $inlineImage . ")";
            }
            $stmt = $conn->prepare(
                'INSERT INTO posts (title, content, featured_image, slug, author_id, category) VALUES (?, ?, ?, ?, ?, ?)'
            );
            $stmt->bind_param('ssssis', $title, $content, $featuredImage, $slug, $authorId, $category);
            if ($stmt->execute()) {
                $stmt->close();
                redirect('blogs.php');
            }
            $stmt->close();
            $error = 'An error occurred while adding the post.';
        }
    }
}

function getUsersList($conn)
{
    $usersList = array();
    $result = $conn->query('SELECT id, username FROM users');
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $usersList[(int) $row['id']] = $row['username'];
        }
    }
    return $usersList;
}

$usersList = getUsersList($conn);
?>

<div class="container">
    <h2>Create a New Post</h2>
    <?php if (!empty($error)): ?>
        <p class="alert alert-danger"><?php echo e($error); ?></p>
    <?php endif; ?>
    <form method="POST" enctype="multipart/form-data">
        <?php echo csrf_field(); ?>
        <div class="mb-3">
            <label for="title">Title:</label>
            <input type="text" name="title" id="title" class="form-control" required>
        </div>
        <div class="mb-3">
            <label>Content:</label>
            <div id="content-editor"></div>
            <textarea name="content" id="content" hidden></textarea>
        </div>
        <div class="mb-3">
            <label for="inline_image">Add image inside post (optional):</label>
            <input type="file" name="inline_image" id="inline_image" class="form-control-file" accept="image/*">
            <div class="form-text">Saved to media/ and inserted into the post.</div>
        </div>
        <div class="mb-3">
            <label for="category">Category:</label>
            <input type="text" name="category" id="category" class="form-control" placeholder="Technology" value="General">
        </div>
        <div class="mb-3">
            <label for="author_id">Author:</label>
            <select name="author_id" id="author_id" class="form-control" required>
                <option value="">Select an author</option>
                <?php foreach ($usersList as $userId => $username): ?>
                    <option value="<?php echo (int) $userId; ?>"><?php echo e($username); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="mb-3">
            <label for="featured_image">Featured Image:</label>
            <input type="file" name="featured_image" id="featured_image" class="form-control-file" accept="image/*" required>
        </div>
        <div class="mb-3">
            <input type="submit" value="Create Post" class="btn btn-primary">
        </div>
    </form>
</div>

<link rel="stylesheet" href="vendor/toastui/toastui-editor.css">
<script src="vendor/toastui/toastui-editor.js?v=2"></script>
<script>
(function () {
    const input = document.getElementById('content');
    const editor = new toastui.Editor({
        el: document.getElementById('content-editor'),
        height: '380px',
        initialEditType: 'wysiwyg',
        previewStyle: 'vertical',
        hooks: {
            addImageBlobHook: async (blob, callback) => {
                const form = new FormData();
                form.append('image', blob, 'image.' + ((blob.type.split('/')[1]) || 'jpg'));
                try {
                    const res = await fetch('upload_inline.php?csrf=<?php echo e(csrf_token()); ?>', { method: 'POST', body: form });
                    if (!res.ok) { alert('Image upload failed'); return; }
                    const data = await res.json();
                    callback(data.url, 'image');
                } catch (err) {
                    alert('Image upload failed');
                }
            }
        }
    });
    document.querySelector('form').addEventListener('submit', () => { input.value = editor.getMarkdown(); });
})();
</script>

<?php require_once 'include/footer.php'; ?>