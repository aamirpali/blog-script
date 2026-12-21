<?php
/**
 * Plugin Name: Related Posts
 * Description: Shows up to three related posts after each post (same category, otherwise latest).
 * Version: 1.0
 * Author: Ameer Baksh
 */

add_action('head_end', static function (): void {
    echo '<style>.related{margin:36px 0 0;border-top:1px solid var(--line);padding-top:20px}'
        . '.related h3{font-size:18px;margin:0 0 12px}'
        . '.related ul{list-style:none;margin:0;padding:0;display:grid;gap:8px}'
        . '.related a{text-decoration:none;border-bottom:1px solid transparent}'
        . '.related a:hover{border-bottom-color:var(--accent)}'
        . '.related .meta{margin:0;display:inline}</style>' . "\n";
});

add_action('after_post_content', static function (array $post): void {
    $category = trim((string) ($post['category'] ?? ''));

    $related = [];
    if ($category !== '') {
        $related = db_all(
            'SELECT title, slug, created_at FROM posts WHERE category = ? AND id <> ? ORDER BY created_at DESC LIMIT 3',
            [$category, (int) $post['id']],
            'si'
        );
    }
    if (!$related) {
        $related = db_all(
            'SELECT title, slug, created_at FROM posts WHERE id <> ? ORDER BY created_at DESC LIMIT 3',
            [(int) $post['id']],
            'i'
        );
    }
    if (!$related) {
        return;
    }

    echo '<nav class="related"><h3>';
    echo $category !== '' ? 'More in ' . e($category) : 'More posts';
    echo '</h3><ul>';
    foreach ($related as $item) {
        echo '<li><a href="post.php?slug=' . e(rawurlencode((string) $item['slug'])) . '">' . e((string) $item['title']) . '</a> '
            . '<span class="meta">' . e(date('M j, Y', strtotime((string) $item['created_at']))) . '</span></li>';
    }
    echo '</ul></nav>';
});
