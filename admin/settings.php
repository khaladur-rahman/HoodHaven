<?php
require_once dirname(__DIR__).'/config/config.php';require_admin();
$pageTitle='Store settings';$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
    verify_csrf();$fee=filter_var($_POST['delivery_fee']??null,FILTER_VALIDATE_FLOAT);$minimum=filter_var($_POST['free_delivery_minimum']??null,FILTER_VALIDATE_FLOAT);$storeName=trim((string)($_POST['store_name']??''));
    if($fee===false||$fee<0||$fee>999999)$error='Enter a valid delivery charge (0 to 999999).';
    elseif($minimum===false||$minimum<0||$minimum>999999)$error='Enter a valid free-delivery minimum (0 to 999999).';
    elseif($storeName===''||mb_strlen($storeName)>100)$error='Enter a store name (up to 100 characters).';
    else{$statement=db()->prepare('INSERT INTO website_settings (setting_key,setting_value) VALUES (?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)');foreach(['delivery_fee'=>(string)$fee,'free_delivery_minimum'=>(string)$minimum,'store_name'=>$storeName] as $key=>$value){$statement->bind_param('ss',$key,$value);$statement->execute();}flash('Store settings saved.');redirect('admin/settings.php');}
}
require dirname(__DIR__).'/includes/admin_header.php';
?>
<h1>Store settings</h1><p>Update delivery charges used by the cart and checkout.</p><form class="admin-form" style="max-width:620px" method="post" action="<?= e(url('admin/settings.php')) ?>"><?= csrf_field() ?><?php if($error): ?><p class="form-error"><?= e($error) ?></p><?php endif; ?><div class="form-group"><label for="store">Store name</label><input class="field" id="store" name="store_name" maxlength="100" value="<?= e($_POST['store_name']??setting('store_name','HoodHaven')) ?>" required></div><div class="form-group"><label for="fee">Delivery charge (৳)</label><input class="field" id="fee" name="delivery_fee" type="number" min="0" step="0.01" value="<?= e($_POST['delivery_fee']??setting('delivery_fee','120')) ?>" required></div><div class="form-group"><label for="minimum">Free delivery from (৳)</label><input class="field" id="minimum" name="free_delivery_minimum" type="number" min="0" step="0.01" value="<?= e($_POST['free_delivery_minimum']??setting('free_delivery_minimum','5000')) ?>" required></div><button class="button" type="submit">Save settings</button></form>
<?php require dirname(__DIR__).'/includes/admin_footer.php'; ?>
