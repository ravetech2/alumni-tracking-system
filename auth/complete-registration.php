<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/mailer.php';
$pending = $_SESSION['social_pending'] ?? null;
if (!$pending)
    redirect('auth/alumni-login.php');
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $no = trim($_POST['alumni_no'] ?? '');
    $first = trim($_POST['first_name'] ?? $pending['first_name']);
    $middle = trim($_POST['middle_name'] ?? '');
    $last = trim($_POST['last_name'] ?? $pending['last_name']);
    $email = strtolower(trim($_POST['email'] ?? ($pending['email'] ?? '')));
    $phone = trim($_POST['phone'] ?? '');
    $program = trim($_POST['program'] ?? '');
    $department = trim($_POST['department'] ?? '');
    $year = (int) ($_POST['batch_year'] ?? 0);
    $job = trim($_POST['current_job'] ?? '');
    $employer = trim($_POST['employer'] ?? '');
    if (!$no || !$first || !$last || !filter_var($email, FILTER_VALIDATE_EMAIL) || !$program || !$department || $year < 1950 || $year > 2100)
        $error = 'Please complete all required alumni information and provide a valid email address.';
    else {
        try {
            $db->begin_transaction();
            $s = $db->prepare('SELECT alumni_id FROM alumni WHERE alumni_no=?');
            $s->bind_param('s', $no);
            $s->execute();
            $found = $s->get_result()->fetch_assoc();
            if ($found) {
                $aid = (int) $found['alumni_id'];
                $u = $db->prepare("UPDATE alumni SET email=IF(email IS NULL OR email='', ?, email), phone=IF(phone IS NULL OR phone='', ?, phone) WHERE alumni_id=?");
                $u->bind_param('ssi', $email, $phone, $aid);
                $u->execute();
            } else {
                $s = $db->prepare("INSERT INTO alumni(alumni_no,first_name,middle_name,last_name,email,phone,program,department,batch_year,current_job,employer,account_status) VALUES(?,?,?,?,?,?,?,?,?,?,?,'Pending')");
                $s->bind_param('ssssssssiss', $no, $first, $middle, $last, $email, $phone, $program, $department, $year, $job, $employer);
                $s->execute();
                $aid = $db->insert_id;
            }
            $pvd = $pending['provider'];
            $pid = $pending['provider_user_id'];
            $verified = ($pvd === 'google' && !empty($pending['email_verified'])) ? 1 : 0;
            $existing = $db->prepare('SELECT user_id FROM alumni_accounts WHERE email=?');
            $existing->bind_param('s', $email);
            $existing->execute();
            if ($existing->get_result()->fetch_assoc())
                throw new RuntimeException('This email is already connected to an alumni account. Please log in using that account.');
            $ins = $db->prepare('INSERT INTO alumni_social_accounts(alumni_id,provider,provider_user_id,email) VALUES(?,?,?,?)');
            $ins->bind_param('isss', $aid, $pvd, $pid, $email);
            $ins->execute();
            $token = null;
            $tokenHash = null;
            $expires = null;
            if (!$verified) {
                $token = bin2hex(random_bytes(32));
                $tokenHash = hash('sha256', $token);
                $expires = date('Y-m-d H:i:s', time() + 86400);
            }
            $providerId = $pid;
            $account = $db->prepare('INSERT INTO alumni_accounts(alumni_id,email,email_verified,verification_token_hash,verification_expires,auth_provider,provider_user_id) VALUES(?,?,?,?,?,?,?)');
            $account->bind_param('isissss', $aid, $email, $verified, $tokenHash, $expires, $pvd, $providerId);
            $account->execute();
            $db->commit();
            unset($_SESSION['social_pending']);
            if ($verified) {
                flash('Google email verified. Your alumni profile is waiting for administrator approval.');
            } else {
                if (!send_verification_email($email, $first . ' ' . $last, $token))
                    flash('Your Facebook registration was saved, but the email verification message could not be sent. Contact the alumni office or configure SMTP.', 'error');
                else
                    flash('Facebook authorization succeeded. Please check your email and verify your address before logging in.');
            }
            redirect('auth/alumni-login.php');
        } catch (Throwable $e) {
            try {
                $db->rollback();
            } catch (Throwable $ignored) {
            }
            $error = $e->getMessage();
        }
    }
}
?><!doctype html>
<html>

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Complete registration</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>

<body>
    <main class="auth-card wide-card">
        <h1>Complete your alumni registration</h1>
        <p>Authorized with <?= e(ucfirst($pending['provider'])) ?>. Provide your PSU alumni information to continue.</p>
        <?php if ($error): ?>
            <div class="alert error"><?= e($error) ?></div><?php endif; ?>
        <form method="post"><input type="hidden" name="csrf" value="<?= csrf_token() ?>"><label>Alumni number / ID *<input
                    name="alumni_no" required></label><label>First name *<input name="first_name"
                    value="<?= e($pending['first_name']) ?>" required></label><label>Middle name<input
                    name="middle_name"></label><label>Last name *<input name="last_name"
                    value="<?= e($pending['last_name']) ?>" required></label><label>Contact email *<input type="email"
                    name="email" value="<?= e($pending['email'] ?? '') ?>" required></label><label>Phone number<input
                    name="phone"></label><label>Program / Course *<input name="program"
                    placeholder="e.g. BSIE - Drafting Technology" required></label><label>Department *<input
                    name="department" required></label><label>Graduation year / Batch *<input type="number"
                    name="batch_year" min="1950" max="2100" required></label><label>Current job / position<input
                    name="current_job"></label><label>Employer / company<input name="employer"></label><button>Create
                alumni account</button></form><a href="<?= BASE_URL ?>/auth/alumni-login.php">Cancel</a>
    </main>
</body>

</html>