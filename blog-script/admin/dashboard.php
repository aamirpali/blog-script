<?php
require_once 'include/header.php';
require_once '../config.php';

// Check if the user is not logged in, redirect to index.php

if (!isset($_SESSION['admin_id'])) {
    header('Location: index.php');
    exit();
}
?>

<div class="container mt-5">
    <h2>Admin Dashboard</h2>
    <p>Welcome to the admin panel.</p>
    <a href="logout.php" class="btn btn-danger">Logout</a>
</div>

</body>
</html>
