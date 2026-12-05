<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_admin();
$action = $_GET['action'] ?? 'list';
$id = (int) ($_GET['id'] ?? 0);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $mode = $_POST['mode'] ?? 'save';
    if ($mode === 'delete') {
        $id = (int) $_POST['alumni_id'];
        $s = $db->prepare("DELETE FROM alumni WHERE alumni_id=?");
        $s->bind_param('i', $id);
        $s->execute();
        flash('Alumni record deleted.');
        redirect('admin/alumni.php');
    }
    try {
        $photo = upload_jpeg('photo', $_POST['old_photo'] ?? '');
        $fields = ['alumni_no', 'first_name', 'middle_name', 'last_name', 'suffix', 'email', 'phone', 'program', 'department', 'batch_year', 'honors', 'current_job', 'employer', 'work_location', 'course_match', 'bio'];
        $v = [];
        foreach ($fields as $f)
            $v[$f] = trim($_POST[$f] ?? '');
        if (!$v['alumni_no'] || !$v['first_name'] || !$v['last_name'] || !$v['program'] || !$v['department'] || !$v['batch_year'])
            throw new RuntimeException('Please complete all required fields.');
        if ($id) {
            $sql = "UPDATE alumni SET alumni_no=?,first_name=?,middle_name=?,last_name=?,suffix=?,email=?,phone=?,program=?,department=?,batch_year=?,honors=?,current_job=?,employer=?,work_location=?,course_match=?,bio=?,photo=? WHERE alumni_id=?";
            $s = $db->prepare($sql);
            $types = 'sssssssssisssssssi';
            $vals = array_values($v);
            $vals[] = $photo;
            $vals[] = $id;
            $s->bind_param($types, ...$vals);
        } else {
            $sql = "INSERT INTO alumni(alumni_no,first_name,middle_name,last_name,suffix,email,phone,program,department,batch_year,honors,current_job,employer,work_location,course_match,bio,photo) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)";
            $s = $db->prepare($sql);
            $vals = array_values($v);
            $vals[] = $photo;
            $s->bind_param('sssssssssisssssss', ...$vals);
        }
        $s->execute();
        flash('Alumni record saved.');
        redirect('admin/alumni.php');
    } catch (Throwable $ex) {
        $error = $ex->getMessage();
    }
}
$record = array_fill_keys(['alumni_no', 'first_name', 'middle_name', 'last_name', 'suffix', 'email', 'phone', 'program', 'department', 'batch_year', 'honors', 'current_job', 'employer', 'work_location', 'course_match', 'bio', 'photo'], '');
if ($action === 'edit' && $id) {
    $s = $db->prepare("SELECT * FROM alumni WHERE alumni_id=?");
    $s->bind_param('i', $id);
    $s->execute();
    $record = $s->get_result()->fetch_assoc() ?: $record;
}
if ($action === 'add' || $action === 'edit') {
    admin_header($action === 'add' ? 'Add alumni' : 'Edit alumni');
    if (!empty($error))
        echo '<div class="alert error">' . e($error) . '</div>'; ?>
    <form class="panel form-grid" method="post" enctype="multipart/form-data"><input type="hidden" name="csrf"
            value="<?= csrf_token() ?>"><input type="hidden" name="old_photo" value="<?= e($record['photo']) ?>">
        <?php $labels = ['alumni_no' => 'Alumni number *', 'first_name' => 'First name *', 'middle_name' => 'Middle name', 'last_name' => 'Last name *', 'suffix' => 'Suffix', 'email' => 'Email', 'phone' => 'Phone', 'program' => 'Program/course *', 'department' => 'Department *', 'batch_year' => 'Graduation year *', 'honors' => 'Honors', 'current_job' => 'Current position/job', 'employer' => 'Employer/company', 'work_location' => 'Work location', 'course_match' => 'Course and work assessment'];
        foreach ($labels as $f => $label): ?><label><?= e($label) ?><?php if ($f === 'course_match'): ?><select
                        name="<?= $f ?>"><?php foreach (['Not Reported', 'Match', 'Mismatch'] as $opt): ?>
                            <option <?= ($record[$f] === $opt ? 'selected' : '') ?>><?= $opt ?></option><?php endforeach; ?>
                    </select><?php else: ?><input name="<?= $f ?>" value="<?= e($record[$f]) ?>"
                        <?= str_contains($label, '*') ? 'required' : '' ?>             <?= $f === 'batch_year' ? 'type="number" min="1950" max="2100"' : '' ?>><?php endif; ?></label><?php endforeach; ?>
        <label class="wide">Profile photo (JPEG only, maximum 5 MB)<input type="file" name="photo"
                accept=".jpg,.jpeg,image/jpeg"><?php if ($record['photo']): ?><small>Current:
                    <?= e($record['photo']) ?></small><?php endif; ?></label><label class="wide">Biography / notes<textarea
                name="bio" rows="3"><?= e($record['bio']) ?></textarea></label>
        <div class="wide"><button>Save record</button> <a class="button secondary" href="alumni.php">Cancel</a></div>
    </form><?php admin_footer();
    exit;
}
$q = trim($_GET['q'] ?? '');
$dept = trim($_GET['department'] ?? '');
$year = trim($_GET['year'] ?? '');
$sql = "SELECT * FROM alumni WHERE (CONCAT(first_name,' ',middle_name,' ',last_name) LIKE CONCAT('%',?,'%') OR alumni_no LIKE CONCAT('%',?,'%') OR program LIKE CONCAT('%',?,'%')) AND (?='' OR department=?) AND (?='' OR batch_year=?) ORDER BY last_name,first_name";
$s = $db->prepare($sql);
$s->bind_param('sssssss', $q, $q, $q, $dept, $dept, $year, $year);
$s->execute();
$items = $s->get_result();
admin_header('Alumni records'); ?>
<div class="toolbar"><a class="button" href="alumni.php?action=add">+ Add alumni</a>
    <form method="get" class="filters"><input name="q" placeholder="Search name, number, program"
            value="<?= e($q) ?>"><input name="department" placeholder="Department" value="<?= e($dept) ?>"><input
            name="year" placeholder="Batch year" value="<?= e($year) ?>"><button>Filter</button></form>
</div>
<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>Alumni</th>
                <th>Program / Department</th>
                <th>Batch</th>
                <th>Current work</th>
                <th>Course/work</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody><?php while ($a = $items->fetch_assoc()): ?>
                <tr>
                    <td><b><?= e($a['last_name'] . ', ' . $a['first_name'] . ' ' . $a['middle_name']) ?></b><small><?= e($a['alumni_no']) ?></small>
                    </td>
                    <td><?= e($a['program']) ?><small><?= e($a['department']) ?></small></td>
                    <td><?= e($a['batch_year']) ?></td>
                    <td><?= e($a['current_job']) ?><small><?= e($a['employer']) ?></small></td>
                    <td><span class="pill <?= strtolower($a['course_match']) ?>"><?= e($a['course_match']) ?></span></td>
                    <td><a href="alumni.php?action=edit&id=<?= $a['alumni_id'] ?>">Edit</a>
                        <form method="post" class="inline" onsubmit="return confirm('Delete this alumni record?')"><input
                                type="hidden" name="csrf" value="<?= csrf_token() ?>"><input type="hidden" name="mode"
                                value="delete"><input type="hidden" name="alumni_id" value="<?= $a['alumni_id'] ?>"><button
                                class="link danger">Delete</button></form>
                    </td>
                </tr><?php endwhile; ?>
        </tbody>
    </table>
</div><?php admin_footer(); ?>