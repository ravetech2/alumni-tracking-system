<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_alumni();
$id = (int) $_SESSION['alumni_id'];
$s = $db->prepare('SELECT * FROM alumni WHERE alumni_id=?');
$s->bind_param('i', $id);
$s->execute();
$a = $s->get_result()->fetch_assoc();
if (!$a)
    redirect('auth/alumni-login.php');
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $phone = trim($_POST['phone'] ?? '');
    $job = trim($_POST['current_job'] ?? '');
    $employer = trim($_POST['employer'] ?? '');
    $location = trim($_POST['work_location'] ?? '');
    $bio = trim($_POST['bio'] ?? '');
    $s = $db->prepare('UPDATE alumni SET phone=?,current_job=?,employer=?,work_location=?,bio=? WHERE alumni_id=?');
    $s->bind_param('sssssi', $phone, $job, $employer, $location, $bio, $id);
    $s->execute();
    flash('Your profile has been updated.');
    redirect('user/profile.php');
}
alumni_header('My profile'); ?>
<form class="panel form-grid" method="post"><input type="hidden" name="csrf" value="<?= csrf_token() ?>"><label>Alumni
        number<input value="<?= e($a['alumni_no']) ?>" disabled></label><label>Full name<input
            value="<?= e($a['first_name'] . ' ' . $a['middle_name'] . ' ' . $a['last_name']) ?>"
            disabled></label><label>Program<input value="<?= e($a['program']) ?>"
            disabled></label><label>Department<input value="<?= e($a['department']) ?>" disabled></label><label>Batch
        year<input value="<?= e($a['batch_year']) ?>" disabled></label><label>Phone number<input name="phone"
            value="<?= e($a['phone']) ?>"></label><label>Current
        job / position<input name="current_job" value="<?= e($a['current_job']) ?>"></label><label>Employer /
        company<input name="employer" value="<?= e($a['employer']) ?>"></label><label>Work location<input
            name="work_location" value="<?= e($a['work_location']) ?>"></label><label class="wide">Biography /
        notes<textarea name="bio" rows="4"><?= e($a['bio']) ?></textarea></label>
    <div class="wide"><button>Save changes</button> <a class="button secondary" href="dashboard.php">Back</a></div>
</form><?php alumni_footer(); ?>