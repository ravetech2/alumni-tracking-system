<?php
require_once __DIR__.'/config/database.php';
require_once __DIR__.'/includes/functions.php';
$count=(int)$db->query("SELECT COUNT(*) c FROM admins")->fetch_assoc()['c'];
$message='';
if ($_SERVER['REQUEST_METHOD']==='POST' && $count===0) {
 verify_csrf();
 $username=trim($_POST['username']??''); $name=trim($_POST['full_name']??''); $password=$_POST['password']??'';
 if($username && $name && strlen($password)>=8){
  $stmt=$db->prepare("INSERT INTO admins(username,password,full_name) VALUES(?,?,?)");
  $hash=password_hash($password,PASSWORD_DEFAULT); $stmt->bind_param('sss',$username,$hash,$name); $stmt->execute();
  $message='Admin created. Delete create_admin.php now, then log in.';
 } else $message='Complete all fields. Password must be at least 8 characters.';
}
?><!doctype html><html><head><meta charset="utf-8"><title>Create admin</title><link rel="stylesheet" href="<?=BASE_URL?>/assets/css/style.css"></head><body><main class="auth-card"><h1>Create administrator</h1><p><?=e($message)?></p><?php if($count===0):?><form method="post"><input type="hidden" name="csrf" value="<?=csrf_token()?>"><label>Full name</label><input name="full_name" required><label>Username</label><input name="username" required><label>Password (minimum 8 characters)</label><input type="password" name="password" minlength="8" required><button>Create admin</button></form><?php else:?>An administrator already exists. <a href="<?=BASE_URL?>/auth/login.php">Go to login</a><?php endif;?></main></body></html>
