<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
if (is_admin())
    redirect('admin/dashboard.php');
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $u = trim($_POST['username'] ?? '');
    $p = $_POST['password'] ?? '';
    $s = $db->prepare("SELECT admin_id,username,password,full_name FROM admins WHERE username=?");
    $s->bind_param('s', $u);
    $s->execute();
    $a = $s->get_result()->fetch_assoc();
    if ($a && password_verify($p, $a['password'])) {
        session_regenerate_id(true);
        $_SESSION['admin_id'] = $a['admin_id'];
        $_SESSION['admin_name'] = $a['full_name'];
        redirect('admin/dashboard.php');
    }
    $error = 'Incorrect username or password.';
}
?><!doctype html>
<html>

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Admin Login</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>

<body>
    <main class="auth-card">
        <div class="logo">PSU</div>
        <h1>Administrator Login</h1>
        <p>Alumni Tracking System · Asingan Campus</p><?php if ($error): ?>
            <div class="alert error"><?= e($error) ?></div><?php endif; ?>
        <form method="post"><input type="hidden" name="csrf" value="<?= csrf_token() ?>"><label>Username</label><input
                name="username" autocomplete="username" required><label>Password</label><input type="password"
                name="password" autocomplete="current-password" required><button>Sign in</button></form><a
            href="<?= BASE_URL ?>/public/index.php">View public alumni page</a>
    </main>
</body>

</html>