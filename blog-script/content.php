<?php
declare(strict_types=1);

/**
 * Safe post-content renderer. No database or session dependency, so it can be
 * unit tested on its own.
 */
function render_content(string $content): string
{
    $safe = htmlspecialchars($content, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

    $safe = preg_replace_callback(
        '/!\[([^\]]*)\]\((https?:\/\/[^)\s]+|media\/[^)\s]+|uploads\/[^)\s]+)\)/',
        static function (array $match): string {
            $url = $match[2];
            $src = preg_match('~^https?://~', $url) ? $url : '../' . ltrim($url, '/');
            return '<img class="inline-image" src="' . $src . '" alt="' . $match[1] . '" loading="lazy">';
        },
        $safe
    );

    return nl2br($safe ?? '');
}
