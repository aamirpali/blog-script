<?php
/**
 * Shared security helpers: session, CSRF, escaping, admin auth, uploads.
 * Include this at the top of every entry point.
 */
require_once __DIR__ . '/config.php';

if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (($_SERVER['HTTPS'] ?? '') === 'on')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => $isHttps,
    ]);
    session_start();
}

/** HTML-escape any value for output. */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/** Call at the top of every POST handler. */
function verify_csrf(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        return;
    }
    $sent = $_POST['csrf_token'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(419);
        die('Security check failed. Refresh the page and try again.');
    }
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

/** Prevent session fixation after login. */
function regenerate_session(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    session_regenerate_id(true);
}

function current_user_id(): ?int
{
    return isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
}

function is_admin(): bool
{
    return !empty($_SESSION['admin_id']);
}

/** Admin pages call this; unauthenticated visitors go to the admin login. */
function require_admin(): void
{
    if (!is_admin()) {
        redirect('index.php');
    }
}

/**
 * Validates and stores an uploaded image.
 * Checks the real image content (not the client MIME type), allows only
 * raster formats, and writes a random file name.
 *
 * @return string|null stored file name, or null when rejected
 */
function store_image(array $file, string $directory, int $maxBytes = 5 * 1024 * 1024): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return null;
    }
    if (($file['size'] ?? 0) <= 0 || $file['size'] > $maxBytes) {
        return null;
    }

    $info = @getimagesize($file['tmp_name']);
    if ($info === false) {
        return null;
    }

    $extension = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
    ][$info['mime'] ?? ''] ?? null;
    if ($extension === null) {
        return null;
    }

    if (!is_dir($directory) && !mkdir($directory, 0755, true)) {
        return null;
    }

    $name = bin2hex(random_bytes(16)) . '.' . $extension;
    $target = rtrim($directory, '/\\') . DIRECTORY_SEPARATOR . $name;
    if (!move_uploaded_file($file['tmp_name'], $target)) {
        return null;
    }
    return $name;
}
