<?php
require_once __DIR__ . '/config/config.php';
$orderId=(int)($_SESSION['last_order_id']??0);
if(!$orderId){redirect(!empty($_SESSION['user_id'])?'account.php':'index.php');}
$statement=db()->prepare('SELECT id,total,status,customer_name FROM orders WHERE id=? AND user_id=?');
$userId=(int)($_SESSION['user_id']??0);$statement->bind_param('ii',$orderId,$userId);$statement->execute();$order=$statement->get_result()->fetch_assoc();
if(!$order){unset($_SESSION['last_order_id']);redirect('index.php');}
unset($_SESSION['last_order_id']);$pageTitle='Order confirmed';require __DIR__ . '/includes/header.php';
?>
<section class="container"><div class="form-shell" style="text-align:center"><span class="eyebrow">Order received</span><h1>Thank you, <?= e($order['customer_name']) ?>.</h1><p>Your order <strong>#<?= (int)$order['id'] ?></strong> is confirmed. We’ll collect payment on delivery.</p><p class="price"><?= money($order['total']) ?></p><a class="button" href="<?= e(url('order-details.php?id='.(int)$order['id'])) ?>">View order details</a></div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
