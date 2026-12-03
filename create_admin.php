<?php
require_once __DIR__.'/config/config.php';
$total=(int)db()->query('SELECT COUNT(*) AS total FROM admins')->fetch_assoc()['total'];
if($total>0){http_response_code(403);exit('An admin account already exists. This setup page is now disabled.');}
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
    verify_csrf();$name=trim((string)($_POST['name']??''));$email=strtolower(trim((string)($_POST['email']??'')));$password=(string)($_POST['password']??'');
    if($name===''||mb_strlen($name)>120)$error='Enter your name.';
    elseif(!filter_var($email,FILTER_VALIDATE_EMAIL)||mb_strlen($email)>190)$error='Enter a valid email address.';
    elseif(strlen($password)<12)$error='Choose a password with at least 12 characters.';
    else{$hash=password_hash($password,PASSWORD_DEFAULT);$statement=db()->prepare('INSERT INTO admins (name,email,password_hash) VALUES (?,?,?)');$statement->bind_param('sss',$name,$email,$hash);$statement->execute();flash('Administrator account created. Sign in to the admin panel.');redirect('admin/login.php');}
}
$pageTitle='Create first administrator';require __DIR__.'/includes/header.php';
?>
<section class="container"><form class="form-shell" method="post" action="<?= e(url('create_admin.php')) ?>"><span class="eyebrow">One-time setup</span><h1>Create the first admin</h1><p>This page works only while no administrator exists. Remove <code>create_admin.php</code> after setup.</p><?php if($error): ?><p class="form-error"><?= e($error) ?></p><?php endif; ?><?= csrf_field() ?><div class="form-group"><label for="name">Name</label><input class="field" id="name" name="name" maxlength="120" required></div><div class="form-group"><label for="email">Email</label><input class="field" id="email" name="email" type="email" maxlength="190" required></div><div class="form-group"><label for="password">Password (minimum 12 characters)</label><input class="field" id="password" name="password" type="password" minlength="12" required></div><button class="button" type="submit">Create admin account</button></form></section>
<?php require __DIR__.'/includes/footer.php'; ?>
