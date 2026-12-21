<?php
require_once 'header.php';

if (!isset($_SESSION['username'])) {
    echo '<div class="container mt-5"><p class="alert alert-warning">You are not logged in.</p></div>';
    require_once 'footer.php';
    exit;
}

$loggedInUsername = (string) $_SESSION['username'];
$requested = isset($_GET['username']) ? (string) $_GET['username'] : '';

if ($requested === '') {
    echo '<div class="container mt-5"><p class="alert alert-danger">Invalid request.</p></div>';
    require_once 'footer.php';
    exit;
}

$stmt = $conn->prepare('SELECT * FROM users WHERE username = ? LIMIT 1');
$stmt->bind_param('s', $requested);
$stmt->execute();
$userData = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$userData) {
    echo '<div class="container mt-5"><p class="alert alert-danger">User not found.</p></div>';
    require_once 'footer.php';
    exit;
}
?>

<div class="container mt-5 profile-container">
    <div class="row">
        <div class="col-lg-12">
            <img src="../c/<?php echo e($userData['cover_picture']); ?>" alt="Cover Picture" class="img-fluid cover-image">
        </div>
    </div>
    <div class="row">
        <div class="col-lg-12">
            <div class="profile-picture-container">
                <img src="../i/<?php echo e($userData['profile_picture']); ?>" class="img-fluid profile-picture" alt="Profile Picture">
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-lg-12">
            <div class="profile-details">
                <h2 class="mt-3"><?php echo e($userData['username']); ?></h2>
                <p class="text-muted"><?php echo e($userData['location']); ?></p>
                <p><strong>Gender:</strong> <?php echo e($userData['gender']); ?></p>
                <p><strong>Age:</strong> <?php echo e($userData['age']); ?></p>
                <p><strong>Bio:</strong> <?php echo e($userData['bio']); ?></p>
                <?php if ($loggedInUsername === $userData['username']): ?>
                    <a href="../edit_profile" class="btn btn-primary btn-edit-profile">Edit Profile</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <?php
            $authorId = (int) $userData['id'];
            $stmt = $conn->prepare('SELECT * FROM posts WHERE author_id = ? ORDER BY created_at DESC');
            $stmt->bind_param('i', $authorId);
            $stmt->execute();
            $postsResult = $stmt->get_result();

            if ($postsResult && $postsResult->num_rows > 0) {
                echo '<h3>User Posts</h3>';
                while ($postRow = $postsResult->fetch_assoc()) {
                    echo '<div class="card mb-4"><div class="card-body">';
                    echo '<h5 class="card-title">' . e($postRow['title']) . '</h5>';
                    echo '<img class="card-img-top post-featured-image" src="../' . e($postRow['featured_image'])
                        . '" alt="' . e($postRow['title']) . '">';
                    echo '</div></div>';
                }
            } else {
                echo "<h3>This user hasn't posted anything yet.</h3>";
            }
            $stmt->close();
            ?>
        </div>
    </div>
</div>

<?php require_once 'footer.php'; ?>
