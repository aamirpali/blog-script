<?php
require_once 'header.php';
require_once __DIR__ . '/rate_limit.php';

if (current_user_id()) {
    redirect('dashboard.php');
}

$loginError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    rate_limit_guard('login', 8, 300);

    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    $stmt = $conn->prepare('SELECT id, username, password FROM users WHERE username = ? LIMIT 1');
    $stmt->bind_param('s', $username);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($user && password_verify($password, $user['password'])) {
        regenerate_session();
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['username'] = $user['username'];
        redirect('dashboard.php');
    }

    $loginError = 'Invalid username or password.';
}
?>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="login-container">
                <h1 class="form-heading">Login</h1>
                <?php if ($loginError !== ''): ?>
                    <p class="error-message"><?php echo e($loginError); ?></p>
                <?php endif; ?>
                <form method="POST">
                    <?php echo csrf_field(); ?>
                    <div class="mb-3">
                        <label for="username">Username:</label>
                        <input type="text" name="username" id="username" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label for="password">Password:</label>
                        <input type="password" name="password" id="password" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <input type="submit" value="Login" class="btn btn-primary w-100">
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

</body>
</html>
