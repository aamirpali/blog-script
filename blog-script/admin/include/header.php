<?php
require_once __DIR__ . '/../../security.php';

// Every admin page except the login page requires an admin session.
$script = basename($_SERVER['SCRIPT_NAME'] ?? '');
if ($script !== 'index.php') {
    require_admin();
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Admin Panel</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" defer></script>
</head>
<body>

<nav class="navbar navbar-expand-lg bg-light border-bottom">
    <a class="navbar-brand" href="dashboard.php">Admin Panel</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
        <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navbarNav">
        <?php if (is_admin()): ?>
            <ul class="navbar-nav me-auto">
                <li class="nav-item"><a class="nav-link" href="users-list.php">Users List</a></li>
                <li class="nav-item"><a class="nav-link" href="blogs.php">Blogs</a></li>
                <li class="nav-item"><a class="nav-link" href="settings.php">Settings</a></li>
                <li class="nav-item"><a class="nav-link" href="design.php">Design</a></li>
                <li class="nav-item"><a class="nav-link" href="change-password.php">Change Password</a></li>
                <li class="nav-item"><a class="nav-link" href="logout.php">Logout</a></li>
            </ul>
        <?php else: ?>
            <ul class="navbar-nav">
                <li class="nav-item"><a class="nav-link" href="index.php">Admin Login</a></li>
            </ul>
        <?php endif; ?>
    </div>
</nav>

<div class="container mt-3">
