<?php
require_once 'layout.php';

$slug = (string) ($_GET['slug'] ?? '');
$post = $slug === '' ? null : db_one(
    'SELECT p.*, u.username AS author FROM posts p
     INNER JOIN users u ON p.author_id = u.id
     WHERE p.slug = ? LIMIT 1',
    [$slug],
    's'
);

if (!$post) {
    http_response_code(404);
    render_head('Post not found');
    render_header();
    ?>
    <main><div class="wrap">
        <h1>Post not found</h1>
        <p><a href="index.php">Back to the blog</a></p>
    </div></main>
    <?php
    render_footer();
    exit;
}

$comments = db_all(
    'SELECT * FROM comments WHERE post_id = ? ORDER BY created_at ASC',
    [(int) $post['id']],
    'i'
);

$username = $email = null;
if (isset($_SESSION['user_id'])) {
    $user = db_one('SELECT username, email FROM users WHERE id = ? LIMIT 1', [(int) $_SESSION['user_id']], 'i');
    if ($user) {
        $username = $user['username'];
        $email = $user['email'];
    }
}

$cover = asset_url($post['featured_image'] ?? '');

render_head((string) $post['title'], excerpt((string) $post['content'], 160));
render_header();
?>
<main>
    <div class="wrap">
        <article class="article">
            <p class="meta">
                <?php echo e(date('F j, Y', strtotime((string) $post['created_at']))); ?>
                · <?php echo e((string) $post['author']); ?>
                <?php if (!empty($post['category'])): ?>
                    · <a href="index.php?category=<?php echo e(rawurlencode((string) $post['category'])); ?>"><?php echo e((string) $post['category']); ?></a>
                <?php endif; ?>
            </p>
            <h1><?php echo e((string) $post['title']); ?></h1>
            <?php if ($cover !== ''): ?>
                <img class="cover" src="<?php echo e($cover); ?>" alt="">
            <?php endif; ?>
            <?php do_action('before_post_content', $post); ?>
            <div class="body"><?php echo render_content((string) $post['content']); ?></div>
            <?php do_action('after_post_content', $post); ?>
        </article>

        <section class="comments">
            <h3>Comments (<?php echo count($comments); ?>)</h3>

            <?php if ($username !== null && $email !== null): ?>
                <form class="form-card" style="max-width:none;margin:0 0 28px" action="submit_comment.php" method="post">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="post_id" value="<?php echo (int) $post['id']; ?>">
                    <input type="hidden" name="name" value="<?php echo e($username); ?>">
                    <input type="hidden" name="email" value="<?php echo e($email); ?>">
                    <div class="field">
                        <label for="comment">Leave a comment</label>
                        <textarea id="comment" name="comment" required></textarea>
                    </div>
                    <button class="btn" type="submit">Post comment</button>
                </form>
            <?php else: ?>
                <p><a href="login.php">Log in</a> to join the discussion.</p>
            <?php endif; ?>

            <?php foreach ($comments as $comment): ?>
                <div class="comment">
                    <p class="meta"><?php echo e((string) $comment['name']); ?> · <?php echo e((string) $comment['created_at']); ?></p>
                    <div><?php echo nl2br(e((string) $comment['content'])); ?></div>
                </div>
            <?php endforeach; ?>
        </section>
    </div>
</main>
<?php render_footer(); ?>
