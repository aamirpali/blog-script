<?php
declare(strict_types=1);

/**
 * Plugin discovery and loading.
 *
 * A plugin lives in plugins/<slug>/plugin.php and starts with a header:
 *
 *   Plugin Name: Reading Time
 *   Description: Shows estimated reading time under each post.
 *   Version: 1.0
 *   Author: Your Name
 *
 * Enabled slugs are stored in settings.plugins (comma separated).
 * Plugins are PHP code: only install ones you trust.
 */

function plugin_headers(string $file): array
{
    $data = [
        'name' => basename(dirname($file)),
        'description' => '',
        'version' => '1.0',
        'author' => '',
    ];
    $source = (string) @file_get_contents($file, false, null, 0, 2048);
    foreach (['Name' => 'name', 'Description' => 'description', 'Version' => 'version', 'Author' => 'author'] as $header => $key) {
        if (preg_match('/^[ \t\/*#@]*' . preg_quote($header, '/') . ':\s*(.+)$/mi', $source, $m)) {
            $data[$key] = trim($m[1]);
        }
    }
    return $data;
}

/** @return array<string, array{slug:string,file:string,name:string,description:string,version:string,author:string}> */
function discover_plugins(): array
{
    $plugins = [];
    foreach (glob(__DIR__ . '/plugins/*/plugin.php') ?: [] as $file) {
        $slug = basename(dirname($file));
        $plugins[$slug] = ['slug' => $slug, 'file' => $file] + plugin_headers($file);
    }
    ksort($plugins);
    return $plugins;
}

function enabled_plugin_slugs(): array
{
    $raw = (string) (site_settings()['plugins'] ?? '');
    return array_values(array_filter(array_map('trim', explode(',', $raw))));
}

/** Includes every enabled plugin. Called at the end of core.php. */
function load_plugins(): void
{
    $enabled = enabled_plugin_slugs();
    if (!$enabled) {
        return;
    }
    foreach (discover_plugins() as $slug => $plugin) {
        if (in_array($slug, $enabled, true)) {
            include_once $plugin['file'];
        }
    }
}
