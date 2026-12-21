<?php
/**
 * Shared page layout for the public site.
 * Deliberately server-rendered and dependency-free (no Bootstrap on the
 * public pages): one stylesheet, semantic HTML, fast on mobile.
 */
require_once __DIR__ . '/core.php';

function render_head(string $title, string $description = ''): void
{
    $settings = site_settings();
    $favicon = (string) (site_design()['favicon'] ?? '');
    $desc = $description !== '' ? $description : (string) ($settings['description'] ?? '');
    $fullTitle = $title === '' ? site_name() : $title . ' · ' . site_name();
    ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo e($fullTitle); ?></title>
    <meta name="description" content="<?php echo e($desc); ?>">
    <?php if (!empty($settings['keywords'])): ?>
        <meta name="keywords" content="<?php echo e($settings['keywords']); ?>">
    <?php endif; ?>
    <?php if ($favicon !== ''): ?>
        <link rel="icon" href="<?php echo e('../' . ltrim($favicon, '/')); ?>">
    <?php endif; ?>
    <?php
    $themeName = preg_replace('/[^a-z0-9_-]/i', '', (string) (site_settings()['theme'] ?? 'paper')) ?: 'paper';
    $themeFile = __DIR__ . '/themes/' . $themeName . '.css';
    if (!is_file($themeFile)) {
        $themeName = 'paper';
        $themeFile = __DIR__ . '/themes/paper.css';
    }
    ?>
    <link rel="stylesheet" href="theme.css?v=<?php echo (int) @filemtime(__DIR__ . '/theme.css'); ?>">
    <link rel="stylesheet" href="themes/<?php echo e($themeName); ?>.css?v=<?php echo (int) @filemtime($themeFile); ?>"><?php do_action('head_end'); ?>
</head>
<body class="<?php echo e(body_class()); ?>">
<?php
}

function render_header(): void
{
    $loggedIn = isset($_SESSION['user_id']);
    $username = (string) ($_SESSION['username'] ?? '');
    $logo = (string) (site_design()['logo'] ?? '');
    ?>
<header class="site-head">
    <div class="wrap">
        <nav class="nav" aria-label="Main">
            <a class="brand" href="index.php">
                <?php if ($logo !== ''): ?>
                    <img src="<?php echo e('../' . ltrim($logo, '/')); ?>" alt="">
                <?php endif; ?>
                <?php echo e(site_name()); ?>
            </a>
            <div class="nav-links">
                <?php if ($loggedIn): ?>
                    <a href="user_profile.php?username=<?php echo e(rawurlencode($username)); ?>"><?php echo e($username); ?></a>
                    <a href="contact.php">Contact</a>
                    <a href="logout.php">Logout</a>
                <?php else: ?>
                    <a class="nav-btn" href="login.php">Login</a>
                    <a class="cta" href="register.php">Register</a>
                <?php endif; ?>
            </div>
        </nav>
    </div>
</header>
<?php
}

function render_footer(): void
{
    ?>
<footer class="foot">
    <div class="wrap">
        <div>© <?php echo date('Y') . ' ' . e(site_name()); ?></div>
        <div class="foot-links">
            <a href="privacy-policy.php">Privacy</a>
            <a href="terms.php">Terms</a>
            <a href="refund.php">Refund</a>
            <a href="contact.php">Contact</a>
        </div>
    </div>
</footer><?php do_action('footer'); ?>
</body>
</html>
<?php
}

/** One row in the post list. */
function render_post_card(array $post): void
{
    $image = asset_url($post['featured_image'] ?? '');
    ?>
<article class="post-item">
    <div>
        <p class="meta">
            <?php echo e(date('M j, Y', strtotime((string) $post['created_at']))); ?>
            · <?php echo e((string) ($post['author'] ?? '')); ?>
        </p>
        <h2><a href="<?php echo e(post_url($post)); ?>"><?php echo e((string) $post['title']); ?></a></h2>
        <p><?php echo e(excerpt((string) $post['content'])); ?></p>
        <a class="read-more" href="<?php echo e(post_url($post)); ?>">Read the post</a>
    </div>
    <?php if ($image !== ''): ?>
        <a href="<?php echo e(post_url($post)); ?>" tabindex="-1" aria-hidden="true">
            <img src="<?php echo e($image); ?>" alt="" loading="lazy">
        </a>
    <?php endif; ?>
</article>
<?php
}

function body_class(): string
{
    $layout = preg_replace('/[^a-z0-9_-]/i', '', (string) (site_settings()['layout'] ?? 'list')) ?: 'list';
    return 'layout-' . $layout;
}
