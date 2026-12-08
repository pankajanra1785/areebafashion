<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';

if (!is_installed()) {
    header('Location: ../install/');
    exit;
}
if (is_admin()) {
    header('Location: index.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['_csrf'] ?? null)) {
        $error = 'Invalid session.';
    } else {
        $user = User::verify(trim((string) $_POST['email']), (string) $_POST['password']);
        if ($user && in_array($user['role'], admin_panel_roles(), true)) {
            $_SESSION['user_id'] = $user['id'];
            header('Location: index.php');
            exit;
        }
        $error = 'Invalid admin credentials.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Admin Login</title>
<link rel="stylesheet" href="assets/css/admin.css">
</head>
<body class="login-body">
  <form class="login-box" method="post">
    <?= csrf_field() ?>
    <h1>Admin</h1>
    <p class="muted">Areeba Ecommerce Platform — Admin / Shop Manager login</p>
    <?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
    <label>Email<input type="email" name="email" required autofocus></label>
    <label>Password<input type="password" name="password" required></label>
    <button type="submit">Sign in</button>
    <a class="back" href="<?= e(base_url()) ?>">← Back to store</a>
  </form>
</body>
</html>
