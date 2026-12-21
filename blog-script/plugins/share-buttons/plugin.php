<?php
/**
 * Plugin Name: Share Buttons
 * Description: Adds share links (X, Facebook, WhatsApp, copy) after each post.
 * Version: 1.0
 * Author: Ameer Baksh
 */

add_action('head_end', static function (): void {
    echo '<style>.share{display:flex;gap:10px;flex-wrap:wrap;margin:28px 0 0;font-size:14px}'
        . '.share a,.share button{border:1px solid var(--line);background:var(--card);color:var(--ink);'
        . 'padding:7px 12px;border-radius:2px;text-decoration:none;font:inherit;cursor:pointer}'
        . '.share a:hover,.share button:hover{border-color:var(--ink)}</style>' . "\n";
});

add_action('after_post_content', static function (array $post): void {
    $url = 'https://' . ($_SERVER['HTTP_HOST'] ?? '') . '/post.php?slug=' . rawurlencode((string) $post['slug']);
    $encodedUrl = rawurlencode($url);
    $encodedTitle = rawurlencode((string) $post['title']);

    echo '<div class="share">';
    echo '<a href="https://twitter.com/intent/tweet?url=' . $encodedUrl . '&text=' . $encodedTitle . '" target="_blank" rel="noopener">Share on X</a>';
    echo '<a href="https://www.facebook.com/sharer/sharer.php?u=' . $encodedUrl . '" target="_blank" rel="noopener">Facebook</a>';
    echo '<a href="https://wa.me/?text=' . $encodedTitle . '%20' . $encodedUrl . '" target="_blank" rel="noopener">WhatsApp</a>';
    echo '<button type="button" onclick="navigator.clipboard.writeText(' . htmlspecialchars(json_encode($url), ENT_QUOTES) . ');this.textContent=\'Copied\'">Copy link</button>';
    echo '</div>';
});
