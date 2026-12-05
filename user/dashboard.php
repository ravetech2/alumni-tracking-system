<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_alumni();
$id = (int) $_SESSION['alumni_id'];
$s = $db->prepare('SELECT * FROM alumni WHERE alumni_id=?');
$s->bind_param('i', $id);
$s->execute();
$a = $s->get_result()->fetch_assoc();
if (!$a) {
    session_destroy();
    redirect('auth/alumni-login.php');
}
alumni_header('My alumni dashboard'); ?>
<section class="panel profile-summary">
    <h2>Welcome, <?= e($a['first_name']) ?>!</h2>
    <p>Here is your alumni profile information.</p>
    <div class="profile-data">
        <p><b>Alumni ID:</b> <?= e($a['alumni_no']) ?></p>
        <p><b>Program:</b> <?= e($a['program']) ?></p>
        <p><b>Department:</b> <?= e($a['department']) ?></p>
        <p><b>Batch year:</b> <?= e($a['batch_year']) ?></p>
        <p><b>Current work:</b> <?= e($a['current_job'] ?: 'Not yet provided') ?> at <?= e($a['employer'] ?: 'Not provided') ?>
        </p>
        <p><b>Course/work status:</b> <?= e($a['course_match']) ?></p>
    </div><a class="button" href="profile.php">Update my profile</a>
</section>
<section class="panel">
    <h2>Share your alumni story</h2>
    <p>Submit a testimonial for administrator review and possible publication on the public alumni page.</p><a
        class="button secondary" href="<?= BASE_URL ?>/public/index.php#share">Submit testimonial</a>
</section><?php alumni_footer(); ?>