<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_admin();
$total = (int) $db->query("SELECT COUNT(*) c FROM alumni")->fetch_assoc()['c'];
$approved = (int) $db->query("SELECT COUNT(*) c FROM testimonials WHERE is_approved=1")->fetch_assoc()['c'];
$pending = (int) $db->query("SELECT COUNT(*) c FROM testimonials WHERE is_approved=0")->fetch_assoc()['c'];
$match = (int) $db->query("SELECT COUNT(*) c FROM alumni WHERE course_match='Match'")->fetch_assoc()['c'];
$rows = $db->query("SELECT batch_year,COUNT(*) total FROM alumni GROUP BY batch_year ORDER BY batch_year")->fetch_all(MYSQLI_ASSOC);
admin_header('Dashboard');
?>
<section class="stats">
    <div class="stat"><b><?= $total ?></b><span>Total alumni</span></div>
    <div class="stat"><b><?= $approved ?></b><span>Approved testimonials</span></div>
    <div class="stat"><b><?= $pending ?></b><span>Pending testimonials</span></div>
    <div class="stat"><b><?= $match ?></b><span>Course/work match</span></div>
</section>
<section class="panel">
    <h2>Alumni by graduation year</h2>
    <div class="chart"><?php $max = max(1, ...array_column($rows, 'total'));
    foreach ($rows as $r): ?>
            <div class="bar-wrap">
                <div class="bar" style="height:<?= max(4, ($r['total'] / $max) * 180) ?>px" title="<?= $r['total'] ?> alumni"></div>
                <small><?= e($r['batch_year']) ?></small><b><?= $r['total'] ?></b>
            </div><?php endforeach; ?><?php if (!$rows): ?>
            <p>No alumni records yet.</p><?php endif; ?>
    </div>
</section>
<section class="panel">
    <h2>Quick actions</h2><a class="button" href="alumni.php?action=add">Add alumni</a> <a class="button secondary"
        href="testimonials.php">Review testimonials</a> <a class="button secondary" href="reports.php">Print report</a>
</section>
<?php admin_footer(); ?>