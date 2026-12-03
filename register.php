<?php
require_once __DIR__ . '/config/config.php';
$pageTitle='Create account'; $errors=[];
if ($_SERVER['REQUEST_METHOD']==='POST') {
    verify_csrf();
    $name=trim((string)($_POST['name']??''));$email=strtolower(trim((string)($_POST['email']??'')));$phone=normalize_mobile((string)($_POST['phone']??''));$password=(string)($_POST['password']??'');
    if($name===''||mb_strlen($name)>120)$errors[]='Enter your name (up to 120 characters).';
    if($email!==''&&(!filter_var($email,FILTER_VALIDATE_EMAIL)||mb_strlen($email)>190))$errors[]='Enter a valid email address, or leave it blank.';
    if($phone===null)$errors[]='Enter a valid Bangladesh mobile number, such as 01712345678.';
    if(strlen($password)<8)$errors[]='Choose a password with at least 8 characters.';
    if(!$errors){
        $canonicalPhone=canonical_mobile($phone);
        $check=db()->prepare('SELECT id FROM users WHERE phone_canonical=? LIMIT 1');
        $check->bind_param('s',$canonicalPhone);$check->execute();
        if($check->get_result()->fetch_assoc())$errors[]='An account with that mobile number already exists.';
        if(!$errors){
            try{$emailValue=$email===''?null:$email;$hash=password_hash($password,PASSWORD_DEFAULT);$statement=db()->prepare('INSERT INTO users (name,email,phone,password_hash) VALUES (?,?,?,?)');$statement->bind_param('ssss',$name,$emailValue,$phone,$hash);$statement->execute();session_regenerate_id(true);$_SESSION['user_id']=(int)db()->insert_id;$destination=(string)($_SESSION['after_login']??'account.php');unset($_SESSION['after_login']);if(strpos($destination,'..')!==false||strpos($destination,'://')!==false)$destination='account.php';flash('Welcome to HoodHaven. Your account is ready.');redirect($destination);}
            catch(mysqli_sql_exception $exception){if($exception->getCode()===1062)$errors[]='That mobile number or optional email is already in use.';else throw $exception;}
        }
    }
}
require __DIR__ . '/includes/header.php';
?>
<section class="container"><form class="form-shell" method="post" action="<?= e(url('register.php')) ?>">
    <span class="eyebrow">Join HoodHaven</span><h1>Create your account</h1><p>Save your details and keep an eye on your orders.</p>
    <?php if($errors): ?><ul class="form-error"><?php foreach($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul><?php endif; ?>
    <?= csrf_field() ?><div class="form-group"><label for="name">Name</label><input class="field" id="name" name="name" maxlength="120" value="<?= e($_POST['name']??'') ?>" required></div>
    <div class="form-group"><label for="phone">Mobile number</label><input class="field" id="phone" name="phone" type="tel" inputmode="tel" autocomplete="tel" maxlength="30" value="<?= e($_POST['phone']??'') ?>" placeholder="01712345678" required></div>
    <div class="form-group"><label for="email">Email (optional)</label><input class="field" id="email" type="email" name="email" maxlength="190" value="<?= e($_POST['email']??'') ?>"></div>
    <div class="form-group"><label for="password">Password (minimum 8 characters)</label><input class="field" id="password" type="password" name="password" minlength="8" required></div>
    <button class="button" type="submit">Create account</button><p style="text-align:center">Already have an account? <a class="text-link" href="<?= e(url('login.php')) ?>">Sign in</a></p>
</form></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
