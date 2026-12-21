<?php
require_once 'layout.php';

$category = trim((string) ($_GET['category'] ?? ''));

$categories = db_all(
    'SELECT DISTINCT category FROM posts ORDER BY category ASC'
);

$posts = $category === ''
    ? db_all(
        'SELECT p.*, u.username AS author FROM posts p
         INNER JOIN users u ON p.author_id = u.id
         ORDER BY p.created_at DESC'
    )
    : db_all(
        'SELECT p.*, u.username AS author FROM posts p
         INNER JOIN users u ON p.author_id = u.id
         WHERE p.category = ? ORDER BY p.created_at DESC',
        [$category],
        's'
    );

render_head($category === '' ? 'Home' : $category);
render_header();
?>
<main>
    <div class="wrap">
        <nav class="topics" aria-label="Categories">
            <a class="topic <?php echo $category === '' ? 'is-active' : ''; ?>" href="index.php">All</a>
            <?php foreach ($categories as $c): ?>
                <?php if (trim((string) $c['category']) === '') continue; ?>
                <a class="topic <?php echo $category === $c['category'] ? 'is-active' : ''; ?>"
                   href="index.php?category=<?php echo e(rawurlencode((string) $c['category'])); ?>">
                    <?php echo e((string) $c['category']); ?>
                </a>
            <?php endforeach; ?>
        </nav>

        <div class="post-list">
            <?php foreach ($posts as $post) { render_post_card($post); } ?>
            <?php if (!$posts): ?>
                <p class="empty">No posts in this category yet.</p>
            <?php endif; ?>
        </div>
    </div>
</main>
<?php render_footer(); ?>
