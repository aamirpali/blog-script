<?php
require_once 'include/header.php';

$tabs = [
    'general' => 'General',
    'api' => 'API Keys',
    'recaptcha' => 'reCAPTCHA',
    'appearance' => 'Appearance',
];
$tab = (string) ($_GET['tab'] ?? 'general');
if (!isset($tabs[$tab])) {
    $tab = 'general';
}

$message = '';

$row = $conn->query('SELECT * FROM settings WHERE id = 1')->fetch_assoc() ?: [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $section = (string) ($_POST['section'] ?? '');

    switch ($section) {
        case 'general':
            $stmt = $conn->prepare('UPDATE settings SET website_name = ?, description = ?, keywords = ? WHERE id = 1');
            $v1 = trim((string) ($_POST['website_name'] ?? ''));
            $v2 = (string) ($_POST['description'] ?? '');
            $v3 = (string) ($_POST['keywords'] ?? '');
            $stmt->bind_param('sss', $v1, $v2, $v3);
            $message = $stmt->execute() ? 'Settings saved.' : 'Could not save settings.';
            $stmt->close();
            $tab = 'general';
            break;

        case 'api':
            $stmt = $conn->prepare(
                'UPDATE settings SET newsapi_key = ?, youtube_api_key = ?, google_search_api_key = ?,
                 onesignal_app_id = ?, onesignal_app_secret = ? WHERE id = 1'
            );
            $v1 = (string) ($_POST['newsapi_key'] ?? '');
            $v2 = (string) ($_POST['youtube_api_key'] ?? '');
            $v3 = (string) ($_POST['google_search_api_key'] ?? '');
            $v4 = (string) ($_POST['onesignal_app_id'] ?? '');
            $v5 = (string) ($_POST['onesignal_app_secret'] ?? '');
            $stmt->bind_param('sssss', $v1, $v2, $v3, $v4, $v5);
            $message = $stmt->execute() ? 'API keys saved.' : 'Could not save API keys.';
            $stmt->close();
            $tab = 'api';
            break;

        case 'recaptcha':
            $stmt = $conn->prepare(
                'UPDATE settings SET recaptcha = ?, recaptcha_site_key = ?, recaptcha_secret_key = ? WHERE id = 1'
            );
            $v1 = (string) ($_POST['recaptcha'] ?? '0');
            $v2 = (string) ($_POST['recaptcha_site_key'] ?? '');
            $v3 = (string) ($_POST['recaptcha_secret_key'] ?? '');
            $stmt->bind_param('sss', $v1, $v2, $v3);
            $message = $stmt->execute() ? 'reCAPTCHA settings saved.' : 'Could not save reCAPTCHA settings.';
            $stmt->close();
            $tab = 'recaptcha';
            break;

        case 'appearance':
            $theme = (string) ($_POST['theme'] ?? 'paper');
            if (!in_array($theme, ['paper', 'midnight', 'sepia', 'forest'], true)) {
                $theme = 'paper';
            }
            $layout = (string) ($_POST['layout'] ?? 'list');
            if (!in_array($layout, ['list', 'cards', 'feed', 'magazine'], true)) {
                $layout = 'list';
            }
            $stmt = $conn->prepare('UPDATE settings SET theme = ?, layout = ? WHERE id = 1');
            $stmt->bind_param('ss', $theme, $layout);
            $message = $stmt->execute() ? 'Theme and layout saved.' : 'Could not save the theme.';
            $stmt->close();
            $tab = 'appearance';
            break;
    }

    $row = $conn->query('SELECT * FROM settings WHERE id = 1')->fetch_assoc() ?: $row;
}
?>

<h2 class="mb-3">Settings</h2>

<?php if ($message !== ''): ?>
    <div class="alert alert-success"><?php echo e($message); ?></div>
<?php endif; ?>

<ul class="nav nav-tabs">
    <?php foreach ($tabs as $key => $label): ?>
        <li class="nav-item">
            <a class="nav-link <?php echo $tab === $key ? 'active' : ''; ?>"
               href="settings.php?tab=<?php echo e($key); ?>"><?php echo e($label); ?></a>
        </li>
    <?php endforeach; ?>
</ul>

<div class="tab-content pt-3" style="max-width:860px">
    <form method="post" class="card">
        <div class="card-body">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="section" value="<?php echo e($tab); ?>">

            <?php if ($tab === 'general'): ?>
                <div class="mb-3">
                    <label class="form-label fw-semibold" for="website_name">Website Name</label>
                    <input class="form-control" id="website_name" name="website_name" value="<?php echo e((string) ($row['website_name'] ?? '')); ?>">
                    <div class="form-text">Shown in the browser title and the site header.</div>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold" for="description">Description</label>
                    <textarea class="form-control" id="description" name="description" rows="3"><?php echo e((string) ($row['description'] ?? '')); ?></textarea>
                    <div class="form-text">Used as the meta description on the home page.</div>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold" for="keywords">Keywords</label>
                    <textarea class="form-control" id="keywords" name="keywords" rows="2"><?php echo e((string) ($row['keywords'] ?? '')); ?></textarea>
                </div>

            <?php elseif ($tab === 'api'): ?>
                <?php
                $apiFields = [
                    'newsapi_key' => 'NewsAPI Key',
                    'youtube_api_key' => 'YouTube API Key',
                    'google_search_api_key' => 'Google Search API Key',
                    'onesignal_app_id' => 'OneSignal App ID',
                    'onesignal_app_secret' => 'OneSignal App Secret',
                ];
                foreach ($apiFields as $field => $label):
                    ?>
                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="<?php echo e($field); ?>"><?php echo e($label); ?></label>
                        <input class="form-control" id="<?php echo e($field); ?>" name="<?php echo e($field); ?>"
                               value="<?php echo e((string) ($row[$field] ?? '')); ?>">
                    </div>
                <?php endforeach; ?>

            <?php elseif ($tab === 'recaptcha'): ?>
                <div class="mb-3">
                    <label class="form-label fw-semibold" for="recaptcha">Status</label>
                    <select class="form-select" id="recaptcha" name="recaptcha">
                        <option value="1" <?php if (($row['recaptcha'] ?? 0) == 1) echo 'selected'; ?>>Enabled</option>
                        <option value="0" <?php if (($row['recaptcha'] ?? 0) == 0) echo 'selected'; ?>>Disabled</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold" for="recaptcha_site_key">Site Key</label>
                    <input class="form-control" id="recaptcha_site_key" name="recaptcha_site_key" value="<?php echo e((string) ($row['recaptcha_site_key'] ?? '')); ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold" for="recaptcha_secret_key">Secret Key</label>
                    <input class="form-control" id="recaptcha_secret_key" name="recaptcha_secret_key" value="<?php echo e((string) ($row['recaptcha_secret_key'] ?? '')); ?>">
                </div>

            <?php elseif ($tab === 'appearance'): ?>
                <?php
                $current = (string) ($row['theme'] ?? 'paper');
                $themes = [
                    'paper' => ['Paper', '#f6f3ec', '#191714'],
                    'midnight' => ['Midnight', '#0f1113', '#f1efe9'],
                    'sepia' => ['Sepia', '#f0e7d3', '#3b2f22'],
                    'forest' => ['Forest', '#eef2ea', '#1d2a20'],
                ];
                ?>
                <p class="text-muted">Choose how the public site looks. The admin panel keeps its own style.</p>
                <?php foreach ($themes as $key => [$label, $bg, $fg]): ?>
                    <label class="d-flex align-items-center gap-3 border rounded p-3 mb-2"
                           style="cursor:pointer;<?php echo $current === $key ? 'border-color:#0d6efd!important;background:#f8f9fa' : ''; ?>">
                        <input type="radio" name="theme" value="<?php echo e($key); ?>" <?php echo $current === $key ? 'checked' : ''; ?>>
                        <span style="width:38px;height:38px;border-radius:4px;border:1px solid #ccc;display:inline-flex;align-items:center;justify-content:center;font-weight:700;background:<?php echo e($bg); ?>;color:<?php echo e($fg); ?>">Aa</span>
                        <span>
                            <strong><?php echo e($label); ?></strong><br>
                            <small class="text-muted"><?php echo e($bg); ?> / <?php echo e($fg); ?></small>
                        </span>
                    </label>
                <?php endforeach; ?>

                <hr class="my-4">

                <?php
                $currentLayout = (string) ($row['layout'] ?? 'list');
                $layouts = [
                    'list' => ['Editorial list', 'Image on the right, hairline separators.'],
                    'cards' => ['Card grid', 'WordPress-style cards with the image on top.'],
                    'feed' => ['Social feed', 'Facebook-style centered column of cards.'],
                    'magazine' => ['Magazine', 'Large hero post plus a two-column grid.'],
                ];
                ?>
                <p class="text-muted mb-2">Layout</p>
                <?php foreach ($layouts as $key => [$label, $hint]): ?>
                    <label class="d-flex align-items-center gap-3 border rounded p-3 mb-2"
                           style="cursor:pointer;<?php echo $currentLayout === $key ? 'border-color:#0d6efd!important;background:#f8f9fa' : ''; ?>">
                        <input type="radio" name="layout" value="<?php echo e($key); ?>" <?php echo $currentLayout === $key ? 'checked' : ''; ?>>
                        <span>
                            <strong><?php echo e($label); ?></strong><br>
                            <small class="text-muted"><?php echo e($hint); ?></small>
                        </span>
                    </label>
                <?php endforeach; ?>
            <?php endif; ?>

            <button class="btn btn-primary mt-2" type="submit">Save Changes</button>
        </div>
    </form>
</div>

<?php require_once 'include/footer.php'; ?>
