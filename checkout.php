<?php
require_once __DIR__ . '/config/config.php';
require_customer('checkout.php');
$pageTitle = 'Checkout';
$userId = (int)$_SESSION['user_id'];
$statement = db()->prepare('SELECT name,email,phone FROM users WHERE id=?');
$statement->bind_param('i',$userId); $statement->execute(); $customer=$statement->get_result()->fetch_assoc();
if (!$customer) { unset($_SESSION['user_id']); redirect('login.php'); }

$errors=[];
if ($_SERVER['REQUEST_METHOD']==='POST') {
    verify_csrf();
    $name=trim((string)($_POST['name']??'')); $email=strtolower(trim((string)($_POST['email']??''))); $phone=normalize_mobile((string)($_POST['phone']??''));
    $address=trim((string)($_POST['address']??'')); $city=trim((string)($_POST['city']??'')); $postal=trim((string)($_POST['postal_code']??'')); $notes=trim((string)($_POST['notes']??''));
    if ($name==='' || mb_strlen($name)>120) $errors[]='Enter your name (up to 120 characters).';
    if ($email!=='' && (!filter_var($email,FILTER_VALIDATE_EMAIL) || mb_strlen($email)>190)) $errors[]='Enter a valid email address, or leave it blank.';
    if ($phone===null) $errors[]='Enter a valid Bangladesh mobile number.';
    if ($address==='' || mb_strlen($address)>255) $errors[]='Enter a delivery address (up to 255 characters).';
    if ($city==='' || mb_strlen($city)>120) $errors[]='Enter your city.';
    if (mb_strlen($postal)>30 || mb_strlen($notes)>500) $errors[]='Postal code or delivery note is too long.';
    $cart=$_SESSION['cart']??[];
    if (!$cart) $errors[]='Your bag is empty.';
    if (!$errors) {
        $connection=db();
        try {
            $connection->begin_transaction();
            $orderLines=[]; $subtotal=0.0;
            foreach ($cart as $productId=>$selections) {
                $productId=(int)$productId;
                $productStatement=$connection->prepare('SELECT id,name,price,stock,is_active FROM products WHERE id=? FOR UPDATE');
                $productStatement->bind_param('i',$productId); $productStatement->execute(); $product=$productStatement->get_result()->fetch_assoc();
                if (!$product || !(int)$product['is_active']) throw new RuntimeException('A product in your bag is no longer available.');
                foreach ($selections as $size=>$colors) foreach ($colors as $color=>$quantity) {
                    $quantity=(int)$quantity;
                    if ($quantity<1 || $quantity>(int)$product['stock']) throw new RuntimeException('There is not enough stock for ' . $product['name'] . '. Please update your bag.');
                    $lineTotal=(float)$product['price']*$quantity; $subtotal+=$lineTotal;
                    $orderLines[]=['id'=>$productId,'name'=>$product['name'],'price'=>(float)$product['price'],'quantity'=>$quantity,'size'=>(string)$size,'color'=>(string)$color];
                    $product['stock']-=$quantity;
                    $update=$connection->prepare('UPDATE products SET stock=? WHERE id=?');
                    $update->bind_param('ii',$product['stock'],$productId); $update->execute();
                }
            }
            if (!$orderLines) throw new RuntimeException('Your bag is empty.');
            $fee=$subtotal >= (float)setting('free_delivery_minimum','5000') ? 0.0 : (float)setting('delivery_fee','120');
            $total=$subtotal+$fee;
            $emailValue=$email===''?null:$email;
            $insert=$connection->prepare("INSERT INTO orders (user_id,customer_name,email,phone,address,city,postal_code,notes,payment_method,status,subtotal,delivery_fee,total) VALUES (?,?,?,?,?,?,?,?, 'Cash on Delivery','pending',?,?,?)");
            $insert->bind_param('isssssssddd',$userId,$name,$emailValue,$phone,$address,$city,$postal,$notes,$subtotal,$fee,$total);
            $insert->execute();
            $orderId=(int)$connection->insert_id;
            $itemInsert=$connection->prepare('INSERT INTO order_items (order_id,product_id,product_name,size,color,quantity,unit_price) VALUES (?,?,?,?,?,?,?)');
            foreach ($orderLines as $line) {
                $itemInsert->bind_param('iisssid',$orderId,$line['id'],$line['name'],$line['size'],$line['color'],$line['quantity'],$line['price']);
                $itemInsert->execute();
            }
            $connection->commit();
            $_SESSION['cart']=[]; $_SESSION['last_order_id']=$orderId;
            redirect('order-confirmation.php');
        } catch (Throwable $exception) {
            $connection->rollback();
            $errors[]=$exception instanceof RuntimeException ? $exception->getMessage() : 'We could not place the order. Please try again.';
        }
    }
}
$pageTitle='Checkout';
$cartSubtotal=0.0;
foreach ($_SESSION['cart']??[] as $productId=>$selections) foreach ($selections as $size=>$colors) foreach ($colors as $color=>$quantity) {
    $statement=db()->prepare('SELECT price,is_active FROM products WHERE id=?');$statement->bind_param('i',$productId);$statement->execute();$p=$statement->get_result()->fetch_assoc();
    if($p && $p['is_active']) $cartSubtotal+=(float)$p['price']*(int)$quantity;
}
$deliveryFee=$cartSubtotal >= (float)setting('free_delivery_minimum','5000') || $cartSubtotal===0.0 ? 0.0 : (float)setting('delivery_fee','120');
require __DIR__ . '/includes/header.php';
?>
<div class="container page-intro"><span class="eyebrow">Almost there</span><h1>Checkout</h1></div>
<section class="container cart-layout" style="padding-bottom:80px">
    <div><?php if ($errors): ?><div class="flash flash-error"><ul><?php foreach($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <form class="form-shell" style="max-width:none;margin:0" method="post" action="<?= e(url('checkout.php')) ?>">
        <?= csrf_field() ?><h2>Delivery details</h2>
        <div class="inline-fields"><div class="form-group"><label for="name">Full name</label><input class="field" id="name" name="name" maxlength="120" value="<?= e($_POST['name']??$customer['name']) ?>" required></div><div class="form-group"><label for="phone">Mobile number</label><input class="field" id="phone" type="tel" inputmode="tel" autocomplete="tel" name="phone" maxlength="30" value="<?= e($_POST['phone']??$customer['phone']) ?>" required></div></div>
        <div class="form-group"><label for="email">Email (optional)</label><input class="field" id="email" type="email" name="email" maxlength="190" value="<?= e($_POST['email']??$customer['email']??'') ?>"></div>
        <div class="form-group"><label for="address">Street address</label><input class="field" id="address" name="address" maxlength="255" value="<?= e($_POST['address']??'') ?>" required></div>
        <div class="inline-fields"><div class="form-group"><label for="city">City</label><input class="field" id="city" name="city" maxlength="120" value="<?= e($_POST['city']??'') ?>" required></div><div class="form-group"><label for="postal">Postal code (optional)</label><input class="field" id="postal" name="postal_code" maxlength="30" value="<?= e($_POST['postal_code']??'') ?>"></div></div>
        <div class="form-group"><label for="notes">Delivery note (optional)</label><textarea id="notes" name="notes" rows="3" maxlength="500"><?= e($_POST['notes']??'') ?></textarea></div>
        <div class="form-group"><label>Payment method</label><p>Cash on Delivery — pay when your order arrives.</p></div>
        <button class="button" type="submit">Place order · <?= money($cartSubtotal+$deliveryFee) ?></button>
    </form>
    <aside class="summary-box"><h2>Order summary</h2><div class="summary-row"><span>Subtotal</span><strong><?= money($cartSubtotal) ?></strong></div><div class="summary-row"><span>Delivery</span><strong><?= $deliveryFee ? money($deliveryFee) : 'Free' ?></strong></div><div class="summary-row"><strong>Total</strong><strong><?= money($cartSubtotal+$deliveryFee) ?></strong></div><a class="text-link" href="<?= e(url('cart.php')) ?>">Edit your bag</a></aside>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
