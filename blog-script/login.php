<?php
require_once 'layout.php';
require_once __DIR__ . '/rate_limit.php';

if (current_user_id()) {
    redirect('dashboard.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    rate_limit_guard('login', 8, 300);

    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    $user = db_one('SELECT id, username, password FROM users WHERE username = ? LIMIT 1', [$username]);

    if ($user && password_verify($password, $user['password'])) {
        regenerate_session();
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['username'] = $user['username'];
        redirect('dashboard.php');
    }

    $error = 'Invalid username or password.';
}

render_head('Login');
render_header();
?>
<main>
    <div class="wrap">
        <div class="form-card">
            <h1 style="font-size:32px">Welcome back</h1>
            <?php if ($error !== ''): ?>
                <div class="notice err"><?php echo e($error); ?></div>
            <?php endif; ?>
            <form method="post">
                <?php echo csrf_field(); ?>
                <div class="field">
                    <label for="username">Username</label>
                    <input id="username" name="username" autocomplete="username" required>
                </div>
                <div class="field">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" autocomplete="current-password" required>
                </div>
                <button class="btn btn-wide" type="submit">Log in</button>
            </form>
            <p class="form-foot">New here? <a href="register.php">Create an account</a></p>
        </div>
    </div>
</main>
<?php render_footer(); ?>
