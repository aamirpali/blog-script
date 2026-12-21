<?php
require_once 'header.php';
require_once __DIR__ . '/rate_limit.php';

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
    return !empty(json_decode($result)->success);
}

$recaptchaEnabled = 0;
$recaptchaSiteKey = '';
$recaptchaSecretKey = '';

$settingsResult = $conn->query('SELECT recaptcha, recaptcha_site_key, recaptcha_secret_key FROM settings LIMIT 1');
if ($settingsResult && ($settings = $settingsResult->fetch_assoc())) {
    $recaptchaEnabled = (int) $settings['recaptcha'];
    $recaptchaSiteKey = (string) $settings['recaptcha_site_key'];
    $recaptchaSecretKey = (string) $settings['recaptcha_secret_key'];
}

$notice = '';
$isError = false;

if (isset($_POST['submit'])) {
    verify_csrf();
    rate_limit_guard('contact', 5, 600);

    $name = trim((string) ($_POST['name'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $message = trim((string) ($_POST['message'] ?? ''));

    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $message === '') {
        $notice = 'Please fill in a name, a valid email and a message.';
        $isError = true;
    } elseif ($recaptchaEnabled === 1 && !verifyRecaptcha($recaptchaSecretKey, (string) ($_POST['g-recaptcha-response'] ?? ''))) {
        $notice = 'reCAPTCHA verification failed. Please try again.';
        $isError = true;
    } else {
        $stmt = $conn->prepare('INSERT INTO feedback (name, email, message) VALUES (?, ?, ?)');
        $stmt->bind_param('sss', $name, $email, $message);
        if ($stmt->execute()) {
            $notice = 'Feedback submitted successfully!';
        } else {
            $notice = 'Error submitting feedback.';
            $isError = true;
        }
        $stmt->close();
    }
}
?>

<div class="container mt-5">
    <h2>Contact US</h2>

    <?php if ($notice !== ''): ?>
        <div class="alert <?php echo $isError ? 'alert-danger' : 'alert-success'; ?>">
            <?php echo e($notice); ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="">
        <?php echo csrf_field(); ?>
        <div class="mb-3">
            <label for="name">Name:</label>
            <input type="text" class="form-control" id="name" name="name" required>
        </div>
        <div class="mb-3">
            <label for="email">Email:</label>
            <input type="email" class="form-control" id="email" name="email" required>
        </div>
        <div class="mb-3">
            <label for="message">Message:</label>
            <textarea class="form-control" id="message" name="message" required></textarea>
        </div>
        <?php if ($recaptchaEnabled === 1): ?>
            <div class="g-recaptcha" data-sitekey="<?php echo e($recaptchaSiteKey); ?>"></div>
        <?php endif; ?>
        <button type="submit" name="submit" class="btn btn-primary">Submit</button>
    </form>
</div>

</body>
</html>
