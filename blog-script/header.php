<?php
require_once __DIR__ . '/security.php';

function getWebsiteSettings()
{
    global $conn;
    $result = $conn->query('SELECT * FROM settings LIMIT 1');
    return $result ? $result->fetch_assoc() : array();
}

function getDesignInfo()
{
    global $conn;
    $result = $conn->query('SELECT * FROM design LIMIT 1');
    return $result ? $result->fetch_assoc() : array();
}

$settings = getWebsiteSettings();
$designInfo = getDesignInfo();

if (isset($_SESSION['user_id'])) {
    $username = (string) ($_SESSION['username'] ?? '');
    $menu = '<li class="nav-item">Welcome, <b><a href="../user/' . e(rawurlencode($username)) . '">' . e($username) . '</a></b></li> &nbsp;';
    $menu .= '<li class="nav-item"><a href="../contact" class="btn btn-danger">Contact</a></li>';
    $menu .= '&nbsp; <li class="nav-item"><a href="../logout" class="btn btn-danger">Logout</a></li>';
} else {
    $menu = '<li class="nav-item"><a href="../login" class="btn btn-primary">Login</a></li>&nbsp; ';
    $menu .= '<li class="nav-item"><a href="../signup" class="btn btn-success">Register</a></li>';
}
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title><?php echo e($settings['website_name'] ?? 'Blog'); ?></title>
    <meta name="description" content="<?php echo e($settings['description'] ?? ''); ?>">
    <meta name="keywords" content="<?php echo e($settings['keywords'] ?? ''); ?>">
    <meta name="google-site-verification" content="FlDzzf-DqbvFvZQRrD9uChP_3VyjK1yiamrW6qWwCCI" />
    <link rel="icon" type="image/x-icon" href="<?php echo e($designInfo['favicon'] ?? ''); ?>">
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" defer></script>
    <link rel="stylesheet" href="../bootstrap/style.css">
    <script src="https://www.google.com/recaptcha/api.js" async defer></script>
</head>
<body>
    <nav class="navbar navbar-expand-lg bg-light border-bottom">
        <a class="navbar-brand" href="../feed"><img src="<?php echo e($designInfo['logo'] ?? ''); ?>" alt="Logo"></a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto">
                &nbsp; <?php echo $menu; ?>
            </ul>
        </div>
    </nav>
