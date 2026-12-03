<?php
require_once dirname(__DIR__).'/config/config.php';
$pageTitle='Admin sign in';$error='';
if(!empty($_SESSION['admin_id']))redirect('admin/dashboard.php');
if($_SERVER['REQUEST_METHOD']==='POST'){verify_csrf();$email=strtolower(trim((string)($_POST['email']??'')));$password=(string)($_POST['password']??'');$statement=db()->prepare('SELECT id,password_hash FROM admins WHERE email=? LIMIT 1');$statement->bind_param('s',$email);$statement->execute();$admin=$statement->get_result()->fetch_assoc();if($admin&&password_verify($password,$admin['password_hash'])){session_regenerate_id(true);$_SESSION['admin_id']=(int)$admin['id'];flash('Welcome to the HoodHaven admin panel.');redirect('admin/dashboard.php');}$error='Email or password is incorrect.';}
require dirname(__DIR__).'/includes/header.php';
?>
<section class="container"><form class="form-shell" method="post" action="<?= e(url('admin/login.php')) ?>"><span class="eyebrow">Store management</span><h1>Admin sign in</h1><?php if($error): ?><p class="form-error"><?= e($error) ?></p><?php endif; ?><?= csrf_field() ?><div class="form-group"><label for="email">Email</label><input class="field" id="email" name="email" type="email" required></div><div class="form-group"><label for="password">Password</label><input class="field" id="password" name="password" type="password" required></div><button class="button" type="submit">Sign in</button></form></section>
<?php require dirname(__DIR__).'/includes/footer.php'; ?>
