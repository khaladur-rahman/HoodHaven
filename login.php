<?php
require_once __DIR__ . '/config/config.php';
$pageTitle='Sign in';$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
    verify_csrf();$phone=normalize_mobile((string)($_POST['phone']??''));$password=(string)($_POST['password']??'');
    if($phone===null)$error='Enter a valid Bangladesh mobile number.';
    else{$canonicalPhone=canonical_mobile($phone);$statement=db()->prepare('SELECT id,password_hash FROM users WHERE phone_canonical=? LIMIT 1');$statement->bind_param('s',$canonicalPhone);$statement->execute();$user=$statement->get_result()->fetch_assoc();if($user&&password_verify($password,$user['password_hash'])){session_regenerate_id(true);$_SESSION['user_id']=(int)$user['id'];$destination=(string)($_SESSION['after_login']??'account.php');unset($_SESSION['after_login']);if(strpos($destination,'..')!==false||strpos($destination,'://')!==false)$destination='account.php';flash('You are signed in.');redirect($destination);}$error='Mobile number or password is incorrect.';}
}
require __DIR__ . '/includes/header.php';
?>
<section class="container"><form class="form-shell" method="post" action="<?= e(url('login.php')) ?>"><span class="eyebrow">Welcome back</span><h1>Sign in</h1><p>Use your mobile number and password.</p><?php if($error): ?><p class="form-error"><?= e($error) ?></p><?php endif; ?><?= csrf_field() ?><div class="form-group"><label for="phone">Mobile number</label><input class="field" id="phone" type="tel" inputmode="tel" autocomplete="tel" name="phone" value="<?= e($_POST['phone']??'') ?>" placeholder="01712345678" required></div><div class="form-group"><label for="password">Password</label><input class="field" id="password" type="password" name="password" autocomplete="current-password" required></div><button class="button" type="submit">Sign in</button><p style="text-align:center">New here? <a class="text-link" href="<?= e(url('register.php')) ?>">Create an account</a></p></form></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
