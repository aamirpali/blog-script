<?php
require_once 'header.php';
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
    } else {
        // Check if the username or email already exists
        $stmt = $conn->prepare('SELECT id FROM users WHERE username = ? OR email = ? LIMIT 1');
        $stmt->bind_param('ss', $username, $email);
        $stmt->execute();
        $exists = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($exists) {
            $registrationError = 'Username or email already exists.';
        } else {
            // reCAPTCHA, only when enabled in settings
            $settingsRow = $conn->query(
                'SELECT recaptcha, recaptcha_site_key, recaptcha_secret_key FROM settings WHERE id = 1'
            )->fetch_assoc();

            if (($settingsRow['recaptcha'] ?? 0) == 1) {
                $showRecaptcha = true;
                $recaptchaSiteKey = (string) ($settingsRow['recaptcha_site_key'] ?? '');
                $response = (string) ($_POST['g-recaptcha-response'] ?? '');
                if (!verifyRecaptcha((string) ($settingsRow['recaptcha_secret_key'] ?? ''), $response)) {
                    $registrationError = 'reCAPTCHA verification failed. Please try again.';
                }
            }

            if ($registrationError === '') {
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare('INSERT INTO users (username, email, password) VALUES (?, ?, ?)');
                $stmt->bind_param('sss', $username, $email, $hashedPassword);

                if ($stmt->execute()) {
                    $newId = (int) $stmt->insert_id;
                    $stmt->close();
                    regenerate_session();
                    $_SESSION['user_id'] = $newId;
                    $_SESSION['username'] = $username;
                    redirect('dashboard.php');
                }
                $stmt->close();
                $registrationError = 'Registration failed. Please try again.';
            }
        }
    }
}

function verifyRecaptcha($secretKey, $response)
{
    if ($secretKey === '' || $response === '') {
        return false;
    }

    $url = 'https://www.google.com/recaptcha/api/siteverify';
    $data = [
        'secret' => $secretKey,
        'response' => $response,
    ];
    $options = [
        'http' => [
            'header' => 'Content-type: application/x-www-form-urlencoded',
            'method' => 'POST',
            'content' => http_build_query($data),
            'timeout' => 10,
        ],
    ];
    $context = stream_context_create($options);
    $result = @file_get_contents($url, false, $context);
    if ($result === false) {
        return false;
    }
    $responseData = json_decode($result);
    return !empty($responseData->success);
}
?>

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="register-container">
                <h1 class="form-heading">Register</h1>
                <?php if ($registrationError !== ''): ?>
                    <p class="error-message"><?php echo e($registrationError); ?></p>
                <?php endif; ?>
                <form method="POST">
                    <?php echo csrf_field(); ?>
                    <div class="mb-3">
                        <label for="username">Username:</label>
                        <input type="text" name="username" id="username" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label for="email">Email:</label>
                        <input type="email" name="email" id="email" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label for="password">Password (min 8 characters):</label>
                        <input type="password" name="password" id="password" class="form-control" minlength="8" required>
                    </div>
                    <?php if ($showRecaptcha): ?>
                        <div class="mb-3">
                            <div class="g-recaptcha" data-sitekey="<?php echo e($recaptchaSiteKey); ?>"></div>
                        </div>
                    <?php endif; ?>
                    <div class="mb-3">
                        <input type="submit" value="Register" class="btn btn-primary w-100">
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

</body>
</html>
