<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
if (!empty($_SESSION['alumni_id']))
    redirect('user/dashboard.php');
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $s = $db->prepare('SELECT aa.user_id,aa.alumni_id,aa.password_hash,aa.email_verified,a.first_name,a.last_name,a.account_status FROM alumni_accounts aa JOIN alumni a ON a.alumni_id=aa.alumni_id WHERE aa.email=? AND aa.auth_provider=\'local\'');
    $s->bind_param('s', $email);
    $s->execute();
    $u = $s->get_result()->fetch_assoc();
    if (!$u || !$u['password_hash'] || !password_verify($password, $u['password_hash']))
        $error = 'Incorrect email or password.';
    elseif (!(int) $u['email_verified'])
        $error = 'Please verify your email first. Open the verification link sent to your inbox.';
    elseif ($u['account_status'] === 'Rejected')
        $error = 'Your alumni registration was not approved. Please contact the alumni office.';
    elseif ($u['account_status'] !== 'Approved')
        $error = 'Your email is verified, but your alumni information is still pending administrator approval.';
    else {
        session_regenerate_id(true);
        $_SESSION['alumni_id'] = (int) $u['alumni_id'];
        $_SESSION['alumni_name'] = $u['first_name'] . ' ' . $u['last_name'];
        redirect('user/dashboard.php');
    }
}
?><!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Alumni Login</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>

<body>
    <main class="auth-card">
        <div class="logo">PSU ASINGAN</div>
        <h1>Alumni Portal</h1>
        <p>Sign in to your alumni account or register to join the PSU Asingan alumni community.</p>
        <?php show_flash();
        if ($error): ?>
            <div class="alert error"><?= e($error) ?>     <?php if (str_contains($error, 'verify your email')): ?><a
                        href="<?= BASE_URL ?>/auth/resend-verification.php">Resend verification email</a><?php endif; ?></div>
        <?php endif; ?>
        <form method="post"><input type="hidden" name="csrf" value="<?= csrf_token() ?>"><label>Gmail / Email
                address<input type="email" name="email" placeholder="yourname@gmail.com" autocomplete="username"
                    required></label><label>Password<input type="password" name="password"
                    autocomplete="current-password" required></label><button type="submit">Log in with email</button>
        </form>
        <div class="auth-divider">OR CONTINUE WITH</div><a class="social-btn google"
            href="<?= BASE_URL ?>/auth/social-start.php?provider=google"><b>G</b> Continue with Google</a><a
            class="social-btn facebook" href="<?= BASE_URL ?>/auth/social-start.php?provider=facebook"><b>f</b> Continue
            with Facebook</a>
        <p class="register-cta">New alumni? <a class="button secondary" href="<?= BASE_URL ?>/auth/register.php">Register
                as Alumni</a></p>
        <p class="note">Manual registration requires email verification. All new alumni profiles are reviewed by the
            administrator before portal access is approved. Google and Facebook will display their own permission
            screens.</p><a href="<?= BASE_URL ?>/public/index.php">Back to public website</a>
    </main>
</body>

</html>