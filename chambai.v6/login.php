<?php
require_once __DIR__ . '/includes/functions.php';

if (current_user()) {
    redirect('index.php');
}

$error = '';
$username = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = isset($_POST['username']) ? trim($_POST['username']) : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';
    if (try_login($username, $password)) {
        redirect('index.php');
    }
    $error = 'Sai tên đăng nhập hoặc mật khẩu.';
}

$pageTitle = 'Đăng nhập';
$activePage = 'login';
require __DIR__ . '/includes/header.php';
?>
<form class="card login-card" method="post" action="login.php">
    <h1>Đăng nhập</h1>
<?php if ($error): ?>
    <div class="alert alert-error" role="alert"><?= h($error) ?></div>
<?php endif; ?>
    <label for="username">Tên đăng nhập</label>
    <input type="text" id="username" name="username" value="<?= h($username) ?>" autocomplete="username" required autofocus>
    <label for="password">Mật khẩu</label>
    <input type="password" id="password" name="password" autocomplete="current-password" required>
    <button class="button" type="submit">Đăng nhập</button>
    <p class="hint">Chưa có tài khoản hoặc quên mật khẩu? Hãy hỏi người quản trị.</p>
</form>
<?php require __DIR__ . '/includes/footer.php'; ?>
