<?php
require_once 'include/header.php';

$logoError = '';
$faviconError = '';
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $logoPath = null;
    $faviconPath = null;

    if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
        $stored = store_image($_FILES['logo'], __DIR__ . '/../uploads');
        if ($stored === null) {
            $logoError = 'Please upload a JPG, PNG, WebP or GIF image up to 5 MB.';
        } else {
            $logoPath = '../uploads/' . $stored;
        }
    }

    if (isset($_FILES['favicon']) && $_FILES['favicon']['error'] === UPLOAD_ERR_OK) {
        $stored = store_image($_FILES['favicon'], __DIR__ . '/../uploads');
        if ($stored === null) {
            $faviconError = 'Please upload a JPG, PNG, WebP or GIF image up to 5 MB.';
        } else {
            $faviconPath = '../uploads/' . $stored;
        }
    }

    $adsCode = (string) ($_POST['ads_code'] ?? '');

    if ($logoError === '' && $faviconError === '') {
        $stmt = $conn->prepare(
            'UPDATE design SET logo = COALESCE(?, logo), favicon = COALESCE(?, favicon), ads_code = ? WHERE id = 1'
        );
        $stmt->bind_param('sss', $logoPath, $faviconPath, $adsCode);
        $message = $stmt->execute() ? 'Design settings saved.' : 'Could not save design settings.';
        $stmt->close();
    }
}

$current = $conn->query('SELECT * FROM design WHERE id = 1')->fetch_assoc();
$adsCode = $current['ads_code'] ?? '';
?>

<div class="container mt-5">
    <h1>Website Design Settings</h1>

    <?php if ($message !== ''): ?>
        <div class="alert alert-success"><?php echo e($message); ?></div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">
        <?php echo csrf_field(); ?>
        <div class="form-group">
            <label for="logo">Change Logo:</label>
            <input type="file" name="logo" id="logo" accept="image/*">
            <span class="text-danger"><?php echo e($logoError); ?></span>
            <?php if (!empty($current['logo'])): ?>
                <div><img src="<?php echo e($current['logo']); ?>" alt="Logo" style="max-height:48px"></div>
            <?php endif; ?>
        </div>
        <div class="form-group">
            <label for="favicon">Change Favicon:</label>
            <input type="file" name="favicon" id="favicon" accept="image/*">
            <span class="text-danger"><?php echo e($faviconError); ?></span>
        </div>
        <div class="form-group">
            <label for="ads_code">Custom Ads Code (HTML/JavaScript):</label>
            <textarea name="ads_code" id="ads_code" rows="6" class="form-control"><?php echo e($adsCode); ?></textarea>
            <small class="text-muted">This code is rendered on the site. Only paste code you trust.</small>
        </div>
        <button type="submit" class="btn btn-primary">Save Changes</button>
    </form>
</div>

<?php require_once 'include/footer.php'; ?>
