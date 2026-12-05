<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_admin();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $id = (int) ($_POST['alumni_id'] ?? 0);
    $status = $_POST['status'] ?? '';
    if (in_array($status, ['Approved', 'Rejected', 'Pending'], true)) {
        $s = $db->prepare('UPDATE alumni SET account_status=? WHERE alumni_id=?');
        $s->bind_param('si', $status, $id);
        $s->execute();
        flash('Alumni account status updated.');
    }
    redirect('admin/alumni-approvals.php');
}
$rows = $db->query("SELECT a.*,aa.email_verified,aa.auth_provider FROM alumni a LEFT JOIN alumni_accounts aa ON aa.alumni_id=a.alumni_id WHERE a.account_status<>'Approved' OR aa.user_id IS NOT NULL ORDER BY a.created_at DESC");
admin_header('Alumni registration approvals'); ?>
<p>Review new alumni registrations. Approve only after checking their alumni number and academic details against
    official university records.</p>
<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>Alumni</th>
                <th>Email</th>
                <th>Program / Batch</th>
                <th>Email verification</th>
                <th>Account status</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody><?php while ($a = $rows->fetch_assoc()): ?>
                <tr>
                    <td><b><?= e($a['first_name'] . ' ' . $a['last_name']) ?></b><small><?= e($a['alumni_no']) ?></small></td>
                    <td><?= e($a['email']) ?></td>
                    <td><?= e($a['program']) ?><small><?= e($a['batch_year']) ?> · <?= e($a['department']) ?></small></td>
                    <td><span
                            class="pill <?= $a['email_verified'] ? 'match' : 'pending' ?>"><?= $a['email_verified'] ? 'Verified' : 'Not verified / no local login' ?></span>
                    </td>
                    <td><span class="pill <?= strtolower($a['account_status']) ?>"><?= e($a['account_status']) ?></span></td>
                    <td>
                        <form method="post" class="actions"><input type="hidden" name="csrf"
                                value="<?= csrf_token() ?>"><input type="hidden" name="alumni_id"
                                value="<?= $a['alumni_id'] ?>"><button name="status" value="Approved">Approve</button><button
                                class="secondary" name="status" value="Pending">Pending</button><button class="danger"
                                name="status" value="Rejected">Reject</button></form>
                    </td>
                </tr><?php endwhile; ?>
        </tbody>
    </table>
</div><?php admin_footer(); ?>