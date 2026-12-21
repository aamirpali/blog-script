<?php
declare(strict_types=1);

/**
 * WordPress-style hook registry.
 * add_action/do_action for events, add_filter/apply_filters for values.
 */
$GLOBALS['__hooks'] = $GLOBALS['__hooks'] ?? ['action' => [], 'filter' => []];

function add_hook(string $kind, string $hook, callable $callback, int $priority = 10): void
{
    $GLOBALS['__hooks'][$kind][$hook][$priority][] = $callback;
}

function add_action(string $hook, callable $callback, int $priority = 10): void
{
    add_hook('action', $hook, $callback, $priority);
}

function add_filter(string $hook, callable $callback, int $priority = 10): void
{
    add_hook('filter', $hook, $callback, $priority);
}

function do_action(string $hook, mixed ...$args): void
{
    $listeners = $GLOBALS['__hooks']['action'][$hook] ?? [];
    ksort($listeners);
    foreach ($listeners as $callbacks) {
        foreach ($callbacks as $callback) {
            $callback(...$args);
        }
    }
}

function apply_filters(string $hook, mixed $value, mixed ...$args): mixed
{
    $listeners = $GLOBALS['__hooks']['filter'][$hook] ?? [];
    ksort($listeners);
    foreach ($listeners as $callbacks) {
        foreach ($callbacks as $callback) {
            $value = $callback($value, ...$args);
        }
    }
    return $value;
}
