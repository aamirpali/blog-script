<?php
require_once 'include/header.php';

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) {
    redirect('users-list.php');
}

$stmt = $conn->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
$stmt->bind_param('i', $id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user) {
    redirect('users-list.php');
}

$error = '';
if (isset($_POST['update'])) {
    verify_csrf();

    $username = trim((string) ($_POST['username'] ?? ''));
    $age = trim((string) ($_POST['age'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $location = trim((string) ($_POST['location'] ?? ''));

    $stmt = $conn->prepare('UPDATE users SET username = ?, age = ?, email = ?, location = ? WHERE id = ?');
    if ($stmt) {
        $stmt->bind_param('ssssi', $username, $age, $email, $location, $id);
        if ($stmt->execute()) {
            $stmt->close();
            redirect('users-list.php');
        }
        $stmt->close();
    }
    $error = 'Error updating record.';
}
?>

<h2>Edit User</h2>

<?php if ($error !== ''): ?>
    <div class="alert alert-danger"><?php echo e($error); ?></div>
<?php endif; ?>

<form method="post">
    <?php echo csrf_field(); ?>
    <div class="form-group">
        <label for="username">Name:</label>
        <input type="text" class="form-control" id="username" name="username" value="<?php echo e($user['username']); ?>" required>
    </div>
    <div class="form-group">
        <label for="age">Age:</label>
        <input type="number" class="form-control" id="age" name="age" value="<?php echo e($user['age']); ?>" required>
    </div>
    <div class="form-group">
        <label for="email">Email:</label>
        <input type="email" class="form-control" id="email" name="email" value="<?php echo e($user['email']); ?>" required>
    </div>
    <div class="form-group">
        <label for="location">City:</label>
        <input type="text" class="form-control" id="location" name="location" value="<?php echo e($user['location']); ?>" required>
    </div>
    <button type="submit" class="btn btn-primary" name="update">Update User</button>
</form>

<?php require_once 'include/footer.php'; ?>
