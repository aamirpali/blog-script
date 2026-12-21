<?php
require_once 'layout.php';
require_once __DIR__ . '/rate_limit.php';

$notice = '';
$isError = false;

if (isset($_POST['submit'])) {
    verify_csrf();
    rate_limit_guard('contact', 5, 600);

    $name = trim((string) ($_POST['name'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $message = trim((string) ($_POST['message'] ?? ''));

    $settings = site_settings();
    $recaptchaEnabled = (int) ($settings['recaptcha'] ?? 0) === 1;

    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $message === '') {
        $notice = 'Please fill in a name, a valid email and a message.';
        $isError = true;
    } elseif ($recaptchaEnabled && !verify_recaptcha(
        (string) ($settings['recaptcha_secret_key'] ?? ''),
        (string) ($_POST['g-recaptcha-response'] ?? '')
    )) {
        $notice = 'reCAPTCHA verification failed. Please try again.';
        $isError = true;
    } else {
        db_exec('INSERT INTO feedback (name, email, message) VALUES (?, ?, ?)', [$name, $email, $message], 'sss');
        $notice = 'Thanks! Your message has been received.';
    }
}

function verify_recaptcha(string $secret, string $response): bool
{
    if ($secret === '' || $response === '') {
        return false;
    }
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
    return $result !== false && !empty(json_decode($result)->success);
}

$recaptchaEnabled = (int) (site_settings()['recaptcha'] ?? 0) === 1;
$recaptchaSiteKey = (string) (site_settings()['recaptcha_site_key'] ?? '');

render_head('Contact');
render_header();
?>
<main>
    <div class="wrap">
        <div class="form-card">
            <h1 style="font-size:32px">Contact</h1>
            <p class="form-foot" style="margin:0 0 18px">Questions, ideas or a problem with the site? Send a message.</p>

            <?php if ($notice !== ''): ?>
                <div class="notice <?php echo $isError ? 'err' : 'ok'; ?>"><?php echo e($notice); ?></div>
            <?php endif; ?>

            <form method="post">
                <?php echo csrf_field(); ?>
                <div class="field">
                    <label for="name">Name</label>
                    <input id="name" name="name" required>
                </div>
                <div class="field">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" required>
                </div>
                <div class="field">
                    <label for="message">Message</label>
                    <textarea id="message" name="message" required></textarea>
                </div>
                <?php if ($recaptchaEnabled): ?>
                    <div class="field">
                        <div class="g-recaptcha" data-sitekey="<?php echo e($recaptchaSiteKey); ?>"></div>
                    </div>
                <?php endif; ?>
                <button class="btn btn-wide" type="submit" name="submit">Send message</button>
            </form>
        </div>
    </div>
</main>
<?php render_footer(); ?>
