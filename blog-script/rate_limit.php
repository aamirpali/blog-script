<?php
/**
 * Minimal file-based rate limiter (no database table needed).
 * Keyed by client IP + action, so brute force on login/register/contact is
 * slowed down on shared hosting too.
 */
require_once __DIR__ . '/security.php';

function rate_limit(string $action, int $maxAttempts = 5, int $windowSeconds = 300): bool
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'cli';
    $dir = rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'blog-script-rate';
    if (!is_dir($dir)) {
        @mkdir($dir, 0700, true);
    }
    $file = $dir . DIRECTORY_SEPARATOR . $action . '_' . hash('sha256', $ip) . '.json';

    $now = time();
    $data = ['start' => $now, 'count' => 0];

    if (is_file($file)) {
        $parsed = json_decode((string) @file_get_contents($file), true);
        if (is_array($parsed) && isset($parsed['start'], $parsed['count'])
            && ($now - (int) $parsed['start']) < $windowSeconds) {
            $data = $parsed;
        }
    }

    $data['count'] = (int) $data['count'] + 1;
    @file_put_contents($file, json_encode($data), LOCK_EX);

    return $data['count'] <= $maxAttempts;
}

/** Stops the request with HTTP 429 when the limit is exceeded. */
function rate_limit_guard(string $action, int $maxAttempts = 5, int $windowSeconds = 300): void
{
    if (!rate_limit($action, $maxAttempts, $windowSeconds)) {
        http_response_code(429);
        die('Too many attempts. Please wait a few minutes and try again.');
    }
}
