<?php
/**
 * Plugin Name: Open Graph Tags
 * Description: Adds Open Graph and Twitter card meta tags to post pages.
 * Version: 1.0
 * Author: Ameer Baksh
 */

add_action('head_end', static function (): void {
    if (basename($_SERVER['SCRIPT_NAME'] ?? '') !== 'post.php') {
        return;
    }
    $slug = (string) ($_GET['slug'] ?? '');
    if ($slug === '') {
        return;
    }

    $post = db_one(
        'SELECT title, content, featured_image FROM posts WHERE slug = ? LIMIT 1',
        [$slug],
        's'
    );
    if (!$post) {
        return;
    }

    $host = 'https://' . ($_SERVER['HTTP_HOST'] ?? '');
    echo '<meta property="og:type" content="article">' . "\n";
    echo '<meta property="og:site_name" content="' . e(site_name()) . '">' . "\n";
    echo '<meta property="og:title" content="' . e((string) $post['title']) . '">' . "\n";
    echo '<meta property="og:description" content="' . e(excerpt((string) $post['content'], 160)) . '">' . "\n";
    echo '<meta property="og:url" content="' . e($host . '/post.php?slug=' . rawurlencode($slug)) . '">' . "\n";
    if (!empty($post['featured_image'])) {
        echo '<meta property="og:image" content="' . e($host . '/' . ltrim((string) $post['featured_image'], '/')) . '">' . "\n";
    }
    echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
});
