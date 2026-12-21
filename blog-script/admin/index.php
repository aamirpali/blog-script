<?php
require_once __DIR__ . '/../security.php';
require_once __DIR__ . '/../rate_limit.php';

if (is_admin()) {
    redirect('dashboard.php');
}

$loginError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    rate_limit_guard('admin_login', 6, 300);

    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    $stmt = $conn->prepare('SELECT id, username, password FROM admin WHERE username = ? LIMIT 1');
    if ($stmt) {
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $result = $stmt->get_result();
        $admin = $result->fetch_assoc();
        $stmt->close();

        if ($admin && password_verify($password, $admin['password'])) {
            regenerate_session();
            $_SESSION['admin_id'] = (int) $admin['id'];
            $_SESSION['admin_username'] = $admin['username'];
            // Never let a front-end user session double as an admin session.
            unset($_SESSION['user_id'], $_SESSION['username']);
            redirect('dashboard.php');
        }
    }
    $loginError = 'Invalid username or password.';
}
require_once 'include/header.php';
?>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="login-container">
                <h1 class="form-heading">Admin Login</h1>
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

<?php require_once 'include/footer.php'; ?>
