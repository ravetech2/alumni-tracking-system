<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
$token = trim($_GET['token'] ?? '');
$message = 'This verification link is invalid or has expired.';
$type = 'error';
if ($token && preg_match('/^[a-f0-9]{64}$/', $token)) {
    $hash = hash('sha256', $token);
    $s = $db->prepare('SELECT user_id,alumni_id FROM alumni_accounts WHERE verification_token_hash=? AND verification_expires>NOW() AND email_verified=0');
    $s->bind_param('s', $hash);
    $s->execute();
    $row = $s->get_result()->fetch_assoc();
    if ($row) {
        $u = $db->prepare('UPDATE alumni_accounts SET email_verified=1,verification_token_hash=NULL,verification_expires=NULL WHERE user_id=?');
        $u->bind_param('i', $row['user_id']);
        $u->execute();
        $message = 'Your email address has been verified. Your alumni profile is now waiting for administrator approval. You may log in.';
        $type = 'success';
    }
}
?><!doctype html>
<html>

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Email verification</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>

<body>
    <main class="auth-card">
        <div class="logo">PSU ASINGAN</div>
        <h1>Email verification</h1>
        <div class="alert <?= e($type) ?>"><?= e($message) ?></div><a class="button"
            href="<?= BASE_URL ?>/auth/alumni-login.php">Go to alumni login</a>
    </main>
</body>

</html>