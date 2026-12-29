<?php
/* Phần đầu trang. Trang gọi file này cần đặt trước $pageTitle và $activePage. */
$user = current_user();
$flash = take_flash();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
<?php if (!empty($refreshSeconds)): ?>
    <meta http-equiv="refresh" content="<?= (int) $refreshSeconds ?>">
<?php endif; ?>
    <title><?= h($pageTitle) ?> - <?= h(SITE_TITLE) ?></title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header class="site-header">
    <div class="container">
        <a class="site-title" href="index.php"><?= h(SITE_TITLE) ?></a>
        <nav class="site-nav">
            <a href="index.php"<?= $activePage === 'home' ? ' class="active"' : '' ?>>Trang chủ</a>
            <a href="scoreboard.php"<?= $activePage === 'scoreboard' ? ' class="active"' : '' ?>>Bảng xếp hạng</a>
<?php if (is_admin($user)): ?>
            <a href="upload.php"<?= $activePage === 'upload' ? ' class="active"' : '' ?>>Thêm file</a>
<?php endif; ?>
            <span class="nav-user">
<?php if ($user): ?>
                <span class="user-name"><?= h($user['name']) ?></span>
                <a href="logout.php">Đăng xuất</a>
<?php else: ?>
                <a href="login.php"<?= $activePage === 'login' ? ' class="active"' : '' ?>>Đăng nhập</a>
<?php endif; ?>
            </span>
        </nav>
    </div>
</header>
<main class="container">
<?php if ($flash): ?>
    <div class="alert alert-<?= h($flash['type']) ?>" role="status"><?= h($flash['message']) ?></div>
<?php endif; ?>
