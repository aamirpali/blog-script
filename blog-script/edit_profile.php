<?php
require_once 'header.php';

if (!isset($_SESSION['user_id'])) {
    echo '<div class="container mt-5"><p class="alert alert-danger">Please log in to edit your profile.</p></div>';
    require_once 'footer.php';
    exit;
}

$userId = (int) $_SESSION['user_id'];

function loadUser($conn, $userId)
{
    $stmt = $conn->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $data = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $data;
}

$userData = loadUser($conn, $userId);
if (!$userData) {
    echo '<div class="container mt-5"><p class="alert alert-danger">User not found.</p></div>';
    require_once 'footer.php';
    exit;
}

$notice = '';
$isError = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $newUsername = trim((string) ($_POST['username'] ?? ''));
    $newEmail = trim((string) ($_POST['email'] ?? ''));
    $newAge = trim((string) ($_POST['age'] ?? ''));
    $newGender = (string) ($_POST['gender'] ?? '');
    $newLocation = trim((string) ($_POST['location'] ?? ''));
    $newBio = trim((string) ($_POST['bio'] ?? ''));

    if ($newUsername === '' || !filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
        $notice = 'Enter a username and a valid email.';
        $isError = true;
    } elseif (strlen($newBio) > 500) {
        $notice = 'Bio must be 500 characters or fewer.';
        $isError = true;
    } else {
        $newProfilePicture = $userData['profile_picture'];
        $newCoverPicture = $userData['cover_picture'];

        if (!empty($_FILES['profile_picture']['name'])) {
            $stored = store_image($_FILES['profile_picture'], __DIR__ . '/uploads');
            if ($stored === null) {
                $notice = 'Profile picture rejected: only JPG, PNG, WebP or GIF up to 5 MB.';
                $isError = true;
            } else {
                $newProfilePicture = $stored;
            }
        }

        if (!empty($_FILES['cover_picture']['name']) && !$isError) {
            $stored = store_image($_FILES['cover_picture'], __DIR__ . '/uploads/cover_pictures');
            if ($stored === null) {
                $notice = 'Cover picture rejected: only JPG, PNG, WebP or GIF up to 5 MB.';
                $isError = true;
            } else {
                $newCoverPicture = $stored;
            }
        }

        if (!$isError) {
            $stmt = $conn->prepare(
                'UPDATE users SET username = ?, email = ?, age = ?, gender = ?, location = ?,
                 bio = ?, profile_picture = ?, cover_picture = ? WHERE id = ?'
            );
            $stmt->bind_param(
                'ssssssssi',
                $newUsername,
                $newEmail,
                $newAge,
                $newGender,
                $newLocation,
                $newBio,
                $newProfilePicture,
                $newCoverPicture,
                $userId
            );

            if ($stmt->execute()) {
                $stmt->close();
                $_SESSION['username'] = $newUsername;
                redirect('../user/' . rawurlencode($newUsername));
            }
            $stmt->close();
            $notice = 'Error updating profile.';
            $isError = true;
        }
    }

    $userData = loadUser($conn, $userId);
}
?>

<div class="container mt-5">
    <h2>Edit Profile</h2>

    <?php if ($notice !== ''): ?>
        <div class="alert <?php echo $isError ? 'alert-danger' : 'alert-info'; ?>">
            <?php echo e($notice); ?>
        </div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">
        <?php echo csrf_field(); ?>

        <div class="form-group">
            <label for="profile_picture">Profile Picture:</label>
            <div class="profile-picture-container">
                <?php if (!empty($userData['profile_picture'])): ?>
                    <img src="../uploads/<?php echo e($userData['profile_picture']); ?>" alt="Profile Picture" width="200" height="200">
                <?php else: ?>
                    <img src="../uploads/default_avatar.png" alt="Default Profile Picture" width="200" height="200">
                <?php endif; ?>
            </div>
            <input type="file" class="form-control-file" id="profile_picture" name="profile_picture" accept="image/*">
        </div>

        <div class="form-group">
            <label for="cover_picture">Cover Picture:</label>
            <div class="cover-picture-container">
                <?php if (!empty($userData['cover_picture'])): ?>
                    <img src="../uploads/cover_pictures/<?php echo e($userData['cover_picture']); ?>" alt="Cover Picture" width="450" height="200">
                <?php else: ?>
                    <img src="../uploads/cover_pictures/default_cover.jpg" alt="Default Cover Picture">
                <?php endif; ?>
            </div>
            <input type="file" class="form-control-file" id="cover_picture" name="cover_picture" accept="image/*">
        </div>

        <div class="form-group">
            <label for="username">Username:</label>
            <input type="text" class="form-control" id="username" name="username" value="<?php echo e($userData['username']); ?>">
        </div>
        <div class="form-group">
            <label for="email">Email:</label>
            <input type="email" class="form-control" id="email" name="email" value="<?php echo e($userData['email']); ?>">
        </div>
        <div class="form-group">
            <label for="age">Age:</label>
            <input type="text" class="form-control" id="age" name="age" value="<?php echo e($userData['age']); ?>">
        </div>
        <div class="form-group">
            <label for="gender">Gender:</label>
            <select class="form-control" id="gender" name="gender">
                <option value="female" <?php echo $userData['gender'] === 'female' ? 'selected' : ''; ?>>Female</option>
                <option value="male" <?php echo $userData['gender'] === 'male' ? 'selected' : ''; ?>>Male</option>
            </select>
        </div>
        <div class="form-group">
            <label for="location">Location:</label>
            <input type="text" class="form-control" id="location" name="location" value="<?php echo e($userData['location']); ?>">
        </div>
        <div class="form-group">
            <label for="bio">Bio (500 characters max):</label>
            <textarea class="form-control" id="bio" name="bio" rows="5" maxlength="500"><?php echo e($userData['bio']); ?></textarea>
        </div>
        <button type="submit" class="btn btn-primary">Save Changes</button>
    </form>
</div>

<?php require_once 'footer.php'; ?>
