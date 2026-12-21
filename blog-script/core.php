<?php
declare(strict_types=1);

/**
 * Application core: database helpers, settings and small utilities.
 * Built on the existing mysqli connection from config.php so both the
 * migrated pages and the legacy admin keep working.
 */
require_once __DIR__ . '/security.php';
require_once __DIR__ . '/content.php';
require_once __DIR__ . '/hooks.php';
require_once __DIR__ . '/plugins.php';

function db(): mysqli
{
    global $conn;
    return $conn;
}

/** Runs a prepared statement and returns all rows. */
function db_all(string $sql, array $params = [], string $types = ''): array
{
    $stmt = db()->prepare($sql);
    if ($stmt === false) {
        throw new RuntimeException('Query prepare failed');
    }
    if ($params) {
        $stmt->bind_param($types !== '' ? $types : str_repeat('s', count($params)), ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    $rows = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
    $stmt->close();
    return $rows;
}

function db_one(string $sql, array $params = [], string $types = ''): ?array
{
    $rows = db_all($sql, $params, $types);
    return $rows[0] ?? null;
}

function db_exec(string $sql, array $params = [], string $types = ''): int
{
    $stmt = db()->prepare($sql);
    if ($stmt === false) {
        throw new RuntimeException('Query prepare failed');
    }
    if ($params) {
        $stmt->bind_param($types !== '' ? $types : str_repeat('s', count($params)), ...$params);
    }
    $stmt->execute();
    $affected = $stmt->affected_rows;
    $stmt->close();
    return $affected;
}

function site_settings(): array
{
    static $settings = null;
    if ($settings === null) {
        $settings = db_one('SELECT * FROM settings LIMIT 1') ?? [];
    }
    return $settings;
}

function site_design(): array
{
    static $design = null;
    if ($design === null) {
        $design = db_one('SELECT * FROM design LIMIT 1') ?? [];
    }
    return $design;
}

function site_name(): string
{
    $name = trim((string) (site_settings()['website_name'] ?? ''));
    return $name !== '' ? $name : 'Blog';
}

/** Public URL of a post. */
function post_url(array $post): string
{
    return 'post.php?slug=' . rawurlencode((string) $post['slug']);
}

/** Asset path stored in the DB ("media/x.jpg") -> URL usable from the root. */
function asset_url(?string $path): string
{
    $path = trim((string) $path);
    if ($path === '') {
        return '';
    }
    return str_starts_with($path, 'http') ? $path : '../' . ltrim($path, '/');
}

function excerpt(string $content, int $length = 150): string
{
    // Drop markdown syntax so excerpts read as plain prose.
    $plain = preg_replace('/!\[([^\]]*)\]\([^)]*\)/u', '$1', $content) ?? $content;
    $plain = preg_replace('/\[([^\]]*)\]\([^)]*\)/u', '$1', $plain) ?? $plain;
    $plain = preg_replace('/```[a-zA-Z0-9_-]*/u', ' ', $plain) ?? $plain;
    $plain = preg_replace('/[#>*_`~]+/u', ' ', $plain) ?? $plain;
    $plain = trim(preg_replace('/\s+/u', ' ', strip_tags($plain)) ?? '');
    if (mb_strlen($plain) <= $length) {
        return $plain;
    }
    return rtrim(mb_substr($plain, 0, $length)) . '…';
}

// Load enabled plugins after every helper is defined.
load_plugins();
