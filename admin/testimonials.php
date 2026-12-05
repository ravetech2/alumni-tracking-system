<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_admin();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $id = (int) $_POST['id'];
    $action = $_POST['action'];
    if ($action === 'delete') {
        $q = $db->prepare("SELECT video_path FROM testimonials WHERE testimonial_id=?");
        $q->bind_param('i', $id);
        $q->execute();
        $old = $q->get_result()->fetch_assoc();
        if (!empty($old['video_path'])) {
            $path = realpath(__DIR__ . '/../uploads/' . $old['video_path']);
            $base = realpath(__DIR__ . '/../uploads/testimonials');
            if ($path && $base && strpos($path, $base . DIRECTORY_SEPARATOR) === 0)
                @unlink($path);
        }
        $s = $db->prepare("DELETE FROM testimonials WHERE testimonial_id=?");
        $s->bind_param('i', $id);
        $s->execute();
    } else {
        $approved = $action === 'approve' ? 1 : 0;
        $s = $db->prepare("UPDATE testimonials SET is_approved=?,is_relevant=? WHERE testimonial_id=?");
        $relevant = $action === 'irrelevant' ? 0 : 1;
        $s->bind_param('iii', $approved, $relevant, $id);
        $s->execute();
    }
    flash('Testimonial updated.');
    redirect('admin/testimonials.php');
}
$rows = $db->query("SELECT * FROM testimonials ORDER BY created_at DESC");
admin_header('Testimonials'); ?>
<p>Review written and video stories before they appear on the public alumni timeline.</p>
<div class="testimonial-grid"><?php while ($t = $rows->fetch_assoc()): ?>
        <article class="panel"><span
                class="pill <?= $t['is_approved'] ? 'match' : 'pending' ?>"><?= $t['is_approved'] ? 'Approved' : 'Pending' ?></span>
            <span
                class="pill <?= $t['is_relevant'] ? 'match' : 'mismatch' ?>"><?= $t['is_relevant'] ? 'Relevant' : 'Irrelevant' ?></span>
            <span class="pill"><?= strtoupper($t['testimonial_type'] ?? 'text') ?></span>
            <h3><?= e($t['display_name']) ?></h3><small><?= e($t['program'] ?? '') ?> · <?= e($t['batch_label']) ?> ·
                <?= e($t['position_text']) ?></small><?php if (($t['testimonial_type'] ?? 'text') === 'video' && !empty($t['video_path'])): ?><video
                    class="admin-video" controls preload="metadata">
                    <source src="<?= BASE_URL ?>/uploads/<?= e($t['video_path']) ?>">
                </video><?php endif; ?><?php if (!empty($t['message'])): ?>
                <p><?= nl2br(e($t['message'])) ?></p><?php endif; ?><small>Submitted
                <?= e(date('M j, Y g:i A', strtotime($t['created_at']))) ?></small>
            <div class="actions">
                <?php foreach (['approve' => 'Approve', 'pending' => 'Set pending', 'irrelevant' => 'Mark irrelevant', 'delete' => 'Delete'] as $act => $label): ?>
                    <form method="post" onsubmit="return confirm('Continue?')"><input type="hidden" name="csrf"
                            value="<?= csrf_token() ?>"><input type="hidden" name="id" value="<?= $t['testimonial_id'] ?>"><input
                            type="hidden" name="action" value="<?= $act ?>"><button
                            class="<?= ($act === 'delete' ? 'danger' : 'secondary') ?>"><?= $label ?></button></form><?php endforeach; ?>
            </div>
        </article><?php endwhile; ?>
</div><?php admin_footer(); ?>