<?php
require_once 'include/header.php';

$count = static function (mysqli $conn, string $table): int {
    $result = $conn->query("SELECT COUNT(*) AS c FROM `$table`");
    $row = $result ? $result->fetch_assoc() : null;
    return (int) ($row['c'] ?? 0);
};

$stats = [
    ['Posts', $count($conn, 'posts'), 'blogs.php'],
    ['Users', $count($conn, 'users'), 'users-list.php'],
    ['Comments', $count($conn, 'comments'), 'blogs.php'],
    ['Messages', $count($conn, 'feedback'), 'dashboard.php'],
];

$recentPosts = $conn->query('SELECT id, title, category, created_at FROM posts ORDER BY created_at DESC LIMIT 6');
$recentUsers = $conn->query('SELECT id, username, email FROM users ORDER BY id DESC LIMIT 5');
?>

<h1 class="h3 mb-1">Dashboard</h1>
<p class="text-muted mb-4">Overview of your blog.</p>

<div class="row g-3 mb-4">
    <?php foreach ($stats as [$label, $value, $href]): ?>
        <div class="col-6 col-lg-3">
            <a class="text-decoration-none text-reset" href="<?php echo e($href); ?>">
                <div class="stat-card">
                    <div class="stat-label"><?php echo e($label); ?></div>
                    <div class="stat-value"><?php echo $value; ?></div>
                </div>
            </a>
        </div>
    <?php endforeach; ?>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h2 class="h6 mb-0">Recent posts</h2>
                    <a href="blogs.php" class="small">All posts</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <tbody>
                        <?php while ($post = $recentPosts->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <a href="edit-post.php?id=<?php echo (int) $post['id']; ?>">
                                        <?php echo e((string) $post['title']); ?>
                                    </a>
                                </td>
                                <td class="text-muted small"><?php echo e((string) $post['category']); ?></td>
                                <td class="text-muted small text-end">
                                    <?php echo e(date('M j', strtotime((string) $post['created_at']))); ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h2 class="h6 mb-0">New users</h2>
                    <a href="users-list.php" class="small">All users</a>
                </div>
                <table class="table table-sm align-middle mb-0">
                    <tbody>
                    <?php while ($user = $recentUsers->fetch_assoc()): ?>
                        <tr>
                            <td>
                                <a href="edit-user.php?id=<?php echo (int) $user['id']; ?>">
                                    <?php echo e((string) $user['username']); ?>
                                </a>
                            </td>
                            <td class="text-muted small text-end"><?php echo e((string) $user['email']); ?></td>
                        </tr>
                    <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once 'include/footer.php'; ?>
