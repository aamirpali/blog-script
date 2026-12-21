<?php
require_once 'layout.php';
require_once __DIR__ . '/rate_limit.php';

$registrationError = '';
$showRecaptcha = false;
$recaptchaSiteKey = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    rate_limit_guard('register', 5, 600);

    $username = trim((string) ($_POST['username'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if ($username === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) {
        $registrationError = 'Enter a username, a valid email and a password of at least 8 characters.';
    } elseif (db_one('SELECT id FROM users WHERE username = ? OR email = ? LIMIT 1', [$username, $email], 'ss')) {
        $registrationError = 'Username or email already exists.';
    } else {
        $settings = site_settings();
        if ((int) ($settings['recaptcha'] ?? 0) === 1) {
            $showRecaptcha = true;
            $recaptchaSiteKey = (string) ($settings['recaptcha_site_key'] ?? '');
            $response = (string) ($_POST['g-recaptcha-response'] ?? '');
            $secret = (string) ($settings['recaptcha_secret_key'] ?? '');
            if ($secret === '' || $response === '' || !verify_recaptcha($secret, $response)) {
                $registrationError = 'reCAPTCHA verification failed. Please try again.';
            }
        }

        if ($registrationError === '') {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            db_exec('INSERT INTO users (username, email, password) VALUES (?, ?, ?)', [$username, $email, $hash], 'sss');
            $id = (int) db()->insert_id;

            regenerate_session();
            $_SESSION['user_id'] = $id;
            $_SESSION['username'] = $username;
            redirect('dashboard.php');
        }
    }
}

function verify_recaptcha(string $secret, string $response): bool
{
    $options = [
        'http' => [
            'header' => 'Content-type: application/x-www-form-urlencoded',
            'method' => 'POST',
            'content' => http_build_query(['secret' => $secret, 'response' => $response]),
            'timeout' => 10,
        ],
    ];
    $result = @file_get_contents(
        'https://www.google.com/recaptcha/api/siteverify',
        false,
        stream_context_create($options)
    );
    if ($result === false) {
        return false;
    }
    return !empty(json_decode($result)->success);
}

render_head('Register');
render_header();
?>
<main>
    <div class="wrap">
        <div class="form-card">
            <h1 style="font-size:32px">Create an account</h1>
            <?php if ($registrationError !== ''): ?>
                <div class="notice err"><?php echo e($registrationError); ?></div>
            <?php endif; ?>
            <form method="post">
                <?php echo csrf_field(); ?>
                <div class="field">
                    <label for="username">Username</label>
                    <input id="username" name="username" autocomplete="username" required>
                </div>
                <div class="field">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" autocomplete="email" required>
                </div>
                <div class="field">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" minlength="8" autocomplete="new-password" required>
                    <div class="hint">At least 8 characters.</div>
                </div>
                <?php if ($showRecaptcha): ?>
                    <div class="field">
                        <div class="g-recaptcha" data-sitekey="<?php echo e($recaptchaSiteKey); ?>"></div>
                    </div>
                <?php endif; ?>
                <button class="btn btn-wide" type="submit">Register</button>
            </form>
            <p class="form-foot">Already have an account? <a href="login.php">Log in</a></p>
        </div>
    </div>
</main>
<?php render_footer(); ?>
