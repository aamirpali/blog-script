<?php
require_once 'header.php';

$row = null;
if (isset($_GET['slug'])) {
    $slug = (string) $_GET['slug'];
    $stmt = $conn->prepare(
        'SELECT p.*, u.username AS author FROM posts p
         INNER JOIN users u ON p.author_id = u.id
         WHERE p.slug = ? LIMIT 1'
    );
    $stmt->bind_param('s', $slug);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

if (!$row) {
    echo '<div class="container mt-5"><p class="alert alert-danger">Post not found.</p></div>';
    require_once 'footer.php';
    exit;
}

$username = $email = null;
if (isset($_SESSION['user_id'])) {
    $userId = (int) $_SESSION['user_id'];
    $stmt = $conn->prepare('SELECT username, email FROM users WHERE id = ? LIMIT 1');
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if ($user) {
        $username = $user['username'];
        $email = $user['email'];
    }
}

// Post body
echo '<div class="container mt-5">';
echo '<h2>' . e($row['title']) . '</h2>';
echo '<p>By ' . e($row['author']) . '</p>';
echo '<p>on ' . e(date('F j, Y', strtotime($row['created_at']))) . '</p>';
if (!empty($row['featured_image'])) {
    echo '<div class="mb-4"><img src="../' . e($row['featured_image']) . '" class="img-fluid" alt="Featured Image"></div>';
}
echo '<div>' . nl2br(e($row['content'])) . '</div>';
echo '</div>';

// Comment form for logged-in users
if ($username !== null && $email !== null) {
    echo '<div class="container mt-5"><div class="row"><div class="col-md-8 mx-auto">';
    echo '<h3>Leave a Comment</h3>';
    echo "<form action='submit_comment.php' method='POST'>";
    echo csrf_field();
    echo "<input type='hidden' name='post_id' value='" . (int) $row['id'] . "'>";
    echo "<input type='hidden' name='name' value='" . e($username) . "'>";
    echo "<input type='hidden' name='email' value='" . e($email) . "'>";
    echo "<div class='form-group'><label>Comment:</label>";
    echo "<textarea name='comment' class='form-control' required></textarea></div>";
    echo "<button type='submit' class='btn btn-primary'>Submit</button>";
    echo '</form></div></div></div>';
}

// Comments
$stmt = $conn->prepare('SELECT * FROM comments WHERE post_id = ? ORDER BY created_at ASC');
$stmt->bind_param('i', $row['id']);
$stmt->execute();
$comments = $stmt->get_result();
if ($comments && $comments->num_rows > 0) {
    echo '<div class="container mt-5"><h3>Comments</h3>';
    while ($comment = $comments->fetch_assoc()) {
        echo '<div class="comment">';
        echo "<p><a href='../user/" . e(rawurlencode($comment['name'])) . "'>" . e($comment['name']) . '</a>: '
            . nl2br(e($comment['content'])) . '</p>';
        echo '<p>On ' . e($comment['created_at']) . '</p>';
        echo '</div>';
    }
    echo '</div>';
}
$stmt->close();

require_once 'footer.php';
