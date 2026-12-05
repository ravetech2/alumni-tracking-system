<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/mailer.php';
$message = '';
$type = 'success';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = strtolower(trim($_POST['email'] ?? ''));
    $s = $db->prepare('SELECT aa.user_id,aa.email_verified,a.first_name,a.last_name FROM alumni_accounts aa JOIN alumni a ON a.alumni_id=aa.alumni_id WHERE aa.email=? AND aa.auth_provider=\'local\'');
    $s->bind_param('s', $email);
    $s->execute();
    $row = $s->get_result()->fetch_assoc();
    if (!$row) {
        $message = 'If an unverified account exists for that address, a new verification email will be sent.';
    } elseif ((int) $row['email_verified']) {
        $message = 'This email address is already verified. You can log in.';
    } else {
        $token = bin2hex(random_bytes(32));
        $hash = hash('sha256', $token);
        $expires = date('Y-m-d H:i:s', time() + 86400);
        $u = $db->prepare('UPDATE alumni_accounts SET verification_token_hash=?,verification_expires=? WHERE user_id=?');
        $u->bind_param('ssi', $hash, $expires, $row['user_id']);
        $u->execute();
        if (send_verification_email($email, $row['first_name'] . ' ' . $row['last_name'], $token))
            $message = 'A new verification link has been sent. Please check your inbox and spam folder.';
        else {
            $message = 'The email could not be sent. Please contact the alumni administrator.';
            $type = 'error';
        }
    }
}
?><!doctype html>
<html>

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Resend verification</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>

<body>
    <main class="auth-card">
        <div class="logo">PSU ASINGAN</div>
        <h1>Resend verification email</h1><?php if ($message): ?>
            <div class="alert <?= e($type) ?>"><?= e($message) ?></div><?php endif; ?>
        <form method="post"><input type="hidden" name="csrf" value="<?= csrf_token() ?>"><label>Registered email
                address<input type="email" name="email" required></label><button>Send verification link</button></form>
        <a href="<?= BASE_URL ?>/auth/alumni-login.php">Back to login</a>
    </main>
</body>

</html>