<?php
require_once 'layout.php';

$posts = db_all(
    'SELECT p.*, u.username AS author FROM posts p
     INNER JOIN users u ON p.author_id = u.id
     ORDER BY p.created_at DESC'
);

render_head('Home');
render_header();
?>
<main>
    <div class="wrap">
        <p class="kicker">The journal</p>
        <h1><?php echo e(site_name()); ?></h1>
        <p class="lede"><?php echo e((string) (site_settings()['description'] ?? '')); ?></p>

        <div class="post-list">
            <?php foreach ($posts as $post) { render_post_card($post); } ?>
            <?php if (!$posts): ?>
                <p class="empty">No posts yet.</p>
            <?php endif; ?>
        </div>
    </div>
</main>
<?php render_footer(); ?>
