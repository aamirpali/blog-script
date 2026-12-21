<?php
require_once 'include/header.php';

$fields = [
    'website_name', 'description', 'keywords',
    'newsapi_key', 'youtube_api_key', 'google_search_api_key',
    'onesignal_app_id', 'onesignal_app_secret',
    'recaptcha', 'recaptcha_site_key', 'recaptcha_secret_key',
];
$values = array_fill_keys($fields, '');
$updateMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    foreach ($fields as $field) {
        $values[$field] = (string) ($_POST[$field] ?? '');
    }

    $stmt = $conn->prepare(
        'UPDATE settings SET website_name = ?, description = ?, keywords = ?,
         newsapi_key = ?, youtube_api_key = ?, google_search_api_key = ?,
         onesignal_app_id = ?, onesignal_app_secret = ?,
         recaptcha = ?, recaptcha_site_key = ?, recaptcha_secret_key = ?
         WHERE id = 1'
    );
    $stmt->bind_param(
        'sssssssssss',
        $values['website_name'],
        $values['description'],
        $values['keywords'],
        $values['newsapi_key'],
        $values['youtube_api_key'],
        $values['google_search_api_key'],
        $values['onesignal_app_id'],
        $values['onesignal_app_secret'],
        $values['recaptcha'],
        $values['recaptcha_site_key'],
        $values['recaptcha_secret_key']
    );
    $updateMessage = $stmt->execute() ? 'Settings updated successfully.' : 'Error updating settings.';
    $stmt->close();
}

$result = $conn->query('SELECT * FROM settings WHERE id = 1');
if ($result && ($row = $result->fetch_assoc())) {
    foreach ($fields as $field) {
        $values[$field] = (string) ($row[$field] ?? '');
    }
}
?>

<h2>Site Settings</h2>

<?php if ($updateMessage !== ''): ?>
    <div class="alert <?php echo strpos($updateMessage, 'Error') !== false ? 'alert-danger' : 'alert-success'; ?>">
        <?php echo e($updateMessage); ?>
    </div>
<?php endif; ?>

<form method="POST">
    <?php echo csrf_field(); ?>
    <div class="form-group">
        <label for="website_name">Website Name</label>
        <input type="text" class="form-control" id="website_name" name="website_name" value="<?php echo e($values['website_name']); ?>">
    </div>
    <div class="form-group">
        <label for="description">Description</label>
        <textarea class="form-control" id="description" name="description"><?php echo e($values['description']); ?></textarea>
    </div>
    <div class="form-group">
        <label for="keywords">Keywords</label>
        <textarea class="form-control" id="keywords" name="keywords"><?php echo e($values['keywords']); ?></textarea>
    </div>
    <div class="form-group">
        <label for="newsapi_key">NewsAPI Key</label>
        <input type="text" class="form-control" id="newsapi_key" name="newsapi_key" value="<?php echo e($values['newsapi_key']); ?>">
    </div>
    <div class="form-group">
        <label for="youtube_api_key">YouTube API Key</label>
        <input type="text" class="form-control" id="youtube_api_key" name="youtube_api_key" value="<?php echo e($values['youtube_api_key']); ?>">
    </div>
    <div class="form-group">
        <label for="google_search_api_key">Google Search API Key</label>
        <input type="text" class="form-control" id="google_search_api_key" name="google_search_api_key" value="<?php echo e($values['google_search_api_key']); ?>">
    </div>
    <div class="form-group">
        <label for="onesignal_app_id">OneSignal App ID</label>
        <input type="text" class="form-control" id="onesignal_app_id" name="onesignal_app_id" value="<?php echo e($values['onesignal_app_id']); ?>">
    </div>
    <div class="form-group">
        <label for="onesignal_app_secret">OneSignal App Secret</label>
        <input type="text" class="form-control" id="onesignal_app_secret" name="onesignal_app_secret" value="<?php echo e($values['onesignal_app_secret']); ?>">
    </div>
    <div class="form-group">
        <label for="recaptcha">Recaptcha Status</label>
        <select class="form-control" id="recaptcha" name="recaptcha">
            <option value="1" <?php if ($values['recaptcha'] == 1) echo 'selected'; ?>>Enable</option>
            <option value="0" <?php if ($values['recaptcha'] == 0) echo 'selected'; ?>>Disable</option>
        </select>
    </div>
    <div class="form-group">
        <label for="recaptcha_site_key">Recaptcha Site Key</label>
        <input type="text" class="form-control" id="recaptcha_site_key" name="recaptcha_site_key" value="<?php echo e($values['recaptcha_site_key']); ?>">
    </div>
    <div class="form-group">
        <label for="recaptcha_secret_key">Recaptcha Secret Key</label>
        <input type="text" class="form-control" id="recaptcha_secret_key" name="recaptcha_secret_key" value="<?php echo e($values['recaptcha_secret_key']); ?>">
    </div>
    <button type="submit" class="btn btn-primary">Update Settings</button>
</form>

<?php require_once 'include/footer.php'; ?>
