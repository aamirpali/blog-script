<?php
require_once __DIR__ . '/../../core.php';

// Every admin page except the login page requires an admin session.
$script = basename($_SERVER['SCRIPT_NAME'] ?? '');
if ($script !== 'index.php') {
    require_admin();
}

$loggedIn = is_admin();
$current = $script;
$nav = [
    'dashboard.php' => 'Dashboard',
    'blogs.php' => 'Posts',
    'create_post.php' => 'New post',
    'users-list.php' => 'Users',
    'settings.php' => 'Settings',
    'design.php' => 'Design',
    'plugins.php' => 'Plugins',
    'change-password.php' => 'Password',
];
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin · <?php echo e(site_name()); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" defer></script>
    <link rel="stylesheet" href="admin.css">
</head>
<body class="<?php echo $loggedIn ? 'admin-body' : 'admin-login-body'; ?>">
<?php if ($loggedIn): ?>
<div class="admin-shell">
    <aside class="admin-sidebar">
        <a class="admin-brand" href="dashboard.php">Admin Panel</a>
        <nav class="admin-nav">
            <?php foreach ($nav as $href => $label): ?>
                <a class="<?php echo $current === $href ? 'is-active' : ''; ?>"
                   href="<?php echo e($href); ?>"><?php echo e($label); ?></a>
            <?php endforeach; ?>
        </nav>
        <div class="admin-sidebar-foot">
            <a href="../index.php" target="_blank" rel="noopener">View site ↗</a>
            <a href="logout.php">Logout</a>
        </div>
    </aside>
    <div class="admin-main">
        <main class="admin-content">
<?php else: ?>
<div class="admin-login-wrap">
    <a class="admin-brand" href="index.php">Admin Panel</a>
<?php endif; ?>
