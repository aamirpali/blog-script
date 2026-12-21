<?php
require_once 'include/header.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $slug = (string) ($_POST['slug'] ?? '');
    $enable = (string) ($_POST['action'] ?? '') === 'enable';

    if ($slug !== '' && array_key_exists($slug, discover_plugins())) {
        $enabled = enabled_plugin_slugs();
        $enabled = $enable
            ? array_values(array_unique([...$enabled, $slug]))
            : array_values(array_diff($enabled, [$slug]));

        $value = implode(',', $enabled);
        $stmt = $conn->prepare('UPDATE settings SET plugins = ? WHERE id = 1');
        $stmt->bind_param('s', $value);
        $message = $stmt->execute() ? 'Plugin settings saved.' : 'Could not save plugin settings.';
        $stmt->close();
    }
}

$plugins = discover_plugins();
$enabled = enabled_plugin_slugs();
?>

<h1 class="h3 mb-1">Plugins</h1>
<p class="text-muted mb-4">
    Plugins add features through hooks (actions and filters). Only install plugins you trust:
    they run as normal PHP on your server.
</p>

<?php if ($message !== ''): ?>
    <div class="alert alert-success"><?php echo e($message); ?></div>
<?php endif; ?>

<div class="row g-3">
    <?php foreach ($plugins as $slug => $plugin): ?>
        <?php $active = in_array($slug, $enabled, true); ?>
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-body d-flex flex-column">
                    <div class="d-flex justify-content-between align-items-start gap-2">
                        <div>
                            <h2 class="h6 mb-1"><?php echo e($plugin['name']); ?></h2>
                            <div class="text-muted small">
                                v<?php echo e($plugin['version']); ?>
                                <?php if ($plugin['author'] !== ''): ?> · <?php echo e($plugin['author']); ?><?php endif; ?>
                                · <code><?php echo e($slug); ?></code>
                            </div>
                        </div>
                        <span class="badge <?php echo $active ? 'text-bg-success' : 'text-bg-secondary'; ?>">
                            <?php echo $active ? 'Active' : 'Inactive'; ?>
                        </span>
                    </div>

                    <p class="small text-muted mt-2 mb-3"><?php echo e($plugin['description']); ?></p>

                    <form method="post" class="mt-auto">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="slug" value="<?php echo e($slug); ?>">
                        <input type="hidden" name="action" value="<?php echo $active ? 'disable' : 'enable'; ?>">
                        <button class="btn btn-sm <?php echo $active ? 'btn-outline-danger' : 'btn-primary'; ?>" type="submit">
                            <?php echo $active ? 'Disable' : 'Enable'; ?>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    <?php endforeach; ?>

    <?php if (!$plugins): ?>
        <p class="text-muted">No plugins found in <code>plugins/</code>.</p>
    <?php endif; ?>
</div>

<?php require_once 'include/footer.php'; ?>
