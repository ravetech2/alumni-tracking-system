<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_admin();
$by = $db->query("SELECT batch_year,COUNT(*) total FROM alumni GROUP BY batch_year ORDER BY batch_year")->fetch_all(MYSQLI_ASSOC);
$dept = $db->query("SELECT department,COUNT(*) total FROM alumni GROUP BY department ORDER BY department")->fetch_all(MYSQLI_ASSOC);
$match = $db->query("SELECT course_match,COUNT(*) total FROM alumni GROUP BY course_match")->fetch_all(MYSQLI_ASSOC);
admin_header('Reports'); ?><img class="print-only print-header" src="<?= BASE_URL ?>/assets/images/printheader.png"
    alt="Pangasinan State University, Asingan Campus">
<div class="toolbar no-print"><button onclick="window.print()">Print report</button><a class="button secondary"
        href="dashboard.php">Dashboard</a></div>
<section class="panel">
    <h2>Alumni per graduation year</h2>
    <table>
        <tr>
            <th>Graduation year</th>
            <th>Number of alumni</th>
        </tr><?php foreach ($by as $r): ?>
            <tr>
                <td><?= e($r['batch_year']) ?></td>
                <td><?= $r['total'] ?></td>
            </tr><?php endforeach; ?>
    </table>
</section>
<section class="panel">
    <h2>Alumni by department</h2>
    <table>
        <tr>
            <th>Department</th>
            <th>Number of alumni</th>
        </tr><?php foreach ($dept as $r): ?>
            <tr>
                <td><?= e($r['department']) ?></td>
                <td><?= $r['total'] ?></td>
            </tr><?php endforeach; ?>
    </table>
</section>
<section class="panel">
    <h2>Course and work relevance</h2>
    <table>
        <tr>
            <th>Assessment</th>
            <th>Number of alumni</th>
        </tr><?php foreach ($match as $r): ?>
            <tr>
                <td><?= e($r['course_match']) ?></td>
                <td><?= $r['total'] ?></td>
            </tr><?php endforeach; ?>
    </table>
</section><?php admin_footer(); ?>