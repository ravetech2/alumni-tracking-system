<?php
require_once __DIR__.'/../config/database.php';
require_once __DIR__.'/../includes/functions.php';
require_once __DIR__.'/../includes/mailer.php';
if (!empty($_SESSION['alumni_id'])) redirect('user/dashboard.php');
$error='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    verify_csrf();
    $first=trim($_POST['first_name']??''); $middle=trim($_POST['middle_name']??'');
    $last=trim($_POST['last_name']??''); $email=strtolower(trim($_POST['email']??''));
    $password=$_POST['password']??''; $confirm=$_POST['confirm_password']??'';
    $alumniNo=trim($_POST['alumni_no']??''); $program=trim($_POST['program']??'');
    $department=trim($_POST['department']??''); $year=(int)($_POST['batch_year']??0);
    $phone=trim($_POST['phone']??'');
    if (!$first||!$last||!filter_var($email,FILTER_VALIDATE_EMAIL)||!$alumniNo||!$program||!$department||$year<1950||$year>2100) $error='Please complete all required fields with a valid email address and graduation year.';
    elseif (strlen($password)<8) $error='Password must contain at least 8 characters.';
    elseif ($password!==$confirm) $error='Passwords do not match.';
    else {
      try {
        $db->begin_transaction();
        $check=$db->prepare('SELECT user_id FROM alumni_accounts WHERE email=?'); $check->bind_param('s',$email); $check->execute();
        if ($check->get_result()->fetch_assoc()) throw new RuntimeException('This email is already registered. Please log in instead.');
        $check=$db->prepare('SELECT alumni_id FROM alumni WHERE alumni_no=?'); $check->bind_param('s',$alumniNo); $check->execute();
        if ($check->get_result()->fetch_assoc()) throw new RuntimeException('This alumni number already exists. Contact the alumni office if this is your record.');
        $status='Pending'; $course='Not Reported';
        $ins=$db->prepare("INSERT INTO alumni(alumni_no,first_name,middle_name,last_name,email,phone,program,department,batch_year,course_match,account_status) VALUES(?,?,?,?,?,?,?,?,?,?,?)");
        $ins->bind_param('ssssssssiss',$alumniNo,$first,$middle,$last,$email,$phone,$program,$department,$year,$course,$status); $ins->execute(); $aid=$db->insert_id;
        $token=bin2hex(random_bytes(32)); $tokenHash=hash('sha256',$token); $hash=password_hash($password,PASSWORD_DEFAULT); $expires=date('Y-m-d H:i:s',time()+86400); $provider='local';
        $acc=$db->prepare('INSERT INTO alumni_accounts(alumni_id,email,password_hash,email_verified,verification_token_hash,verification_expires,auth_provider) VALUES(?,?,?,0,?,?,?)');
        $acc->bind_param('isssss',$aid,$email,$hash,$tokenHash,$expires,$provider); $acc->execute();
        $db->commit();
        if (!send_verification_email($email,$first.' '.$last,$token)) {
          flash('Your registration was saved, but the verification email could not be sent. Ask the administrator to configure SMTP, then register again or contact the alumni office.','error');
        } else flash('Registration successful! Check your Gmail inbox and click Verify My Email. The link expires in 24 hours.');
        redirect('auth/alumni-login.php');
      } catch(Throwable $e) { if($db->errno || $db->connect_errno===0) { try{$db->rollback();}catch(Throwable $ignored){} } $error=$e->getMessage(); }
    }
}
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Register as Alumni</title><link rel="stylesheet" href="<?=BASE_URL?>/assets/css/style.css"></head><body><main class="auth-card wide-card"><div class="logo">PSU ASINGAN</div><h1>Register as Alumni</h1><p>Create your alumni account using your Gmail address. We will send a verification link to your inbox.</p><?php if($error):?><div class="alert error"><?=e($error)?></div><?php endif;?><form method="post"><input type="hidden" name="csrf" value="<?=csrf_token()?>"><label>First name *<input name="first_name" required value="<?=e($_POST['first_name']??'')?>"></label><label>Middle name<input name="middle_name" value="<?=e($_POST['middle_name']??'')?>"></label><label>Last name *<input name="last_name" required value="<?=e($_POST['last_name']??'')?>"></label><label>Gmail / Email address (username) *<input type="email" name="email" required placeholder="yourname@gmail.com" value="<?=e($_POST['email']??'')?>"></label><label>Alumni number / ID *<input name="alumni_no" required value="<?=e($_POST['alumni_no']??'')?>"></label><label>Phone number<input name="phone" value="<?=e($_POST['phone']??'')?>"></label><label>Program / Course *<input name="program" required placeholder="e.g. BSIE - Drafting Technology" value="<?=e($_POST['program']??'')?>"></label><label>Department *<input name="department" required value="<?=e($_POST['department']??'')?>"></label><label>Graduation year / Batch *<input type="number" name="batch_year" min="1950" max="2100" required value="<?=e($_POST['batch_year']??'')?>"></label><label>Password *<input type="password" name="password" minlength="8" required></label><label>Confirm password *<input type="password" name="confirm_password" minlength="8" required></label><button type="submit">Create account and send verification email</button></form><p>Already registered? <a href="<?=BASE_URL?>/auth/alumni-login.php">Log in</a></p><a href="<?=BASE_URL?>/public/index.php">Back to alumni website</a></main></body></html>
