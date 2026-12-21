<?php
/**
 * Plugin Name: Reading Time
 * Description: Shows the estimated reading time under each post title.
 * Version: 1.0
 * Author: Ameer Baksh
 */

add_action('before_post_content', static function (array $post): void {
    $words = preg_match_all('/\S+/u', strip_tags((string) $post['content']));
    $minutes = max(1, (int) ceil($words / 200));
    echo '<p class="meta">' . $minutes . ' min read</p>';
});
