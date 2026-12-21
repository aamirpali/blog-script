<?php
require_once 'layout.php';

if (!isset($_SESSION['username'])) {
    render_head('Profile');
    render_header();
    ?>
    <main><div class="wrap"><div class="notice">Please log in to view profiles.</div></div></main>
    <?php
    render_footer();
    exit;
}

$loggedInUsername = (string) $_SESSION['username'];
$requested = (string) ($_GET['username'] ?? ($loggedInUsername));
$user = $requested === '' ? null : db_one('SELECT * FROM users WHERE username = ? LIMIT 1', [$requested]);

if (!$user) {
    http_response_code(404);
    render_head('User not found');
    render_header();
    echo '<main><div class="wrap"><h1>User not found</h1></div></main>';
    render_footer();
    exit;
}

$posts = db_all(
    'SELECT p.*, u.username AS author FROM posts p
     INNER JOIN users u ON p.author_id = u.id
     WHERE p.author_id = ? ORDER BY p.created_at DESC',
    [(int) $user['id']],
    'i'
);

$avatar = $user['profile_picture']
    ? '../uploads/' . ltrim((string) $user['profile_picture'], '/')
    : '../uploads/default_avatar.png';

render_head((string) $user['username'], 'Posts by ' . $user['username']);
render_header();
?>
<main>
    <div class="wrap">
        <div class="profile-head">
            <img class="avatar" src="<?php echo e($avatar); ?>" alt="">
            <div>
                <h1><?php echo e((string) $user['username']); ?></h1>
                <p class="meta">
                    <?php echo e((string) $user['location']); ?>
                    <?php if (!empty($user['age'])): ?> · <?php echo e((string) $user['age']); ?> years<?php endif; ?>
                    <?php if (!empty($user['gender'])): ?> · <?php echo e((string) $user['gender']); ?><?php endif; ?>
                </p>
                <?php if (!empty($user['bio'])): ?>
                    <p><?php echo e((string) $user['bio']); ?></p>
                <?php endif; ?>
                <?php if ($loggedInUsername === $user['username']): ?>
                    <a class="btn btn-outline" href="edit_profile.php">Edit profile</a>
                <?php endif; ?>
            </div>
        </div>

        <div class="post-list">
            <?php foreach ($posts as $post) { render_post_card($post); } ?>
            <?php if (!$posts): ?>
                <p class="empty">No posts from this user yet.</p>
            <?php endif; ?>
        </div>
    </div>
</main>
<?php render_footer(); ?>
