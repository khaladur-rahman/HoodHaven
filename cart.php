<?php
require_once __DIR__ . '/config/config.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string)($_POST['action'] ?? '');
    $cart = $_SESSION['cart'] ?? [];
    if ($action === 'add') {
        $productId = filter_var($_POST['product_id'] ?? null, FILTER_VALIDATE_INT);
        $quantity = filter_var($_POST['quantity'] ?? 1, FILTER_VALIDATE_INT);
        $size = trim((string)($_POST['size'] ?? ''));
        $color = trim((string)($_POST['color'] ?? ''));
        $statement = db()->prepare('SELECT stock, sizes, colors, is_active FROM products WHERE id=?');
        $statement->bind_param('i', $productId);
        $statement->execute();
        $product = $statement->get_result()->fetch_assoc();
        if (!$product || !(int)$product['is_active'] || $quantity < 1 || !in_array($size, array_map('trim', explode(',', $product['sizes'])), true) || !in_array($color, array_map('trim', explode(',', $product['colors'])), true)) {
            flash('That product selection is invalid. Please try again.', 'error');
        } elseif ((int)$product['stock'] < $quantity + (int)($cart[$productId][$size][$color] ?? 0)) {
            flash('There is not enough stock for that quantity.', 'error');
        } else {
            $cart[$productId][$size][$color] = $quantity + (int)($cart[$productId][$size][$color] ?? 0);
            $_SESSION['cart'] = $cart;
            flash('Added to your bag.');
        }
    } elseif ($action === 'update') {
        $quantities = $_POST['quantity'] ?? [];
        $updatedCart = $cart;
        $updateError = '';
        if (!is_array($quantities)) {
            $updateError = 'Cart quantities were not submitted correctly.';
        } else {
            foreach ($quantities as $key => $qtyValue) {
                $parts = explode('|', (string)$key, 3);
                if (count($parts) !== 3) continue;
                [$productId, $size, $color] = $parts;
                $qty = filter_var($qtyValue, FILTER_VALIDATE_INT);
                if (!filter_var($productId, FILTER_VALIDATE_INT) || !isset($updatedCart[$productId][$size][$color])) continue;
                if ($qty === false || $qty < 0) {
                    $updateError = 'Enter a valid quantity for each item.';
                    break;
                }
                if ($qty === 0) {
                    unset($updatedCart[$productId][$size][$color]);
                } else {
                    $statement = db()->prepare('SELECT stock FROM products WHERE id=? AND is_active=1');
                    $statement->bind_param('i', $productId); $statement->execute();
                    $product = $statement->get_result()->fetch_assoc();
                    if (!$product || $qty > (int)$product['stock']) {
                        $updateError = 'There is not enough stock for one or more items.';
                        break;
                    }
                    $updatedCart[$productId][$size][$color] = $qty;
                }
                if (isset($updatedCart[$productId][$size]) && !$updatedCart[$productId][$size]) unset($updatedCart[$productId][$size]);
                if (isset($updatedCart[$productId]) && !$updatedCart[$productId]) unset($updatedCart[$productId]);
            }
        }
        if ($updateError !== '') {
            flash($updateError, 'error');
        } else {
            $_SESSION['cart'] = $updatedCart;
            flash('Your bag has been updated.');
        }
    } elseif ($action === 'remove') {
        $productId=(string)($_POST['product_id'] ?? ''); $size=(string)($_POST['size'] ?? ''); $color=(string)($_POST['color'] ?? '');
        unset($cart[$productId][$size][$color]);
        if (isset($cart[$productId][$size]) && !$cart[$productId][$size]) unset($cart[$productId][$size]);
        if (isset($cart[$productId]) && !$cart[$productId]) unset($cart[$productId]);
        $_SESSION['cart']=$cart;
        flash('Item removed from your bag.');
    }
    redirect('cart.php');
}
$pageTitle='Your bag';
$lines=[]; $subtotal=0.0;
foreach ($_SESSION['cart'] ?? [] as $productId=>$selections) {
    $statement=db()->prepare('SELECT id,name,price,stock,image,is_active FROM products WHERE id=?');
    $statement->bind_param('i',$productId); $statement->execute(); $product=$statement->get_result()->fetch_assoc();
    if (!$product || !(int)$product['is_active']) continue;
    foreach ($selections as $size=>$colors) foreach ($colors as $color=>$quantity) {
        $lineTotal=(float)$product['price']*(int)$quantity; $subtotal+=$lineTotal;
        $lines[]=['product'=>$product,'size'=>$size,'color'=>$color,'quantity'=>(int)$quantity,'total'=>$lineTotal];
    }
}
$deliveryFee=$subtotal >= (float)setting('free_delivery_minimum','5000') || $subtotal === 0.0 ? 0.0 : (float)setting('delivery_fee','120');
require __DIR__ . '/includes/header.php';
?>
<div class="container page-intro"><span class="eyebrow">Your selection</span><h1>Your bag</h1></div>
<section class="container cart-layout">
    <div><?php if ($lines): ?><div class="table-wrap"><table class="cart-table"><thead><tr><th>Product</th><th>Size / color</th><th>Price</th><th>Quantity</th><th></th></tr></thead><tbody>
    <?php foreach ($lines as $line): $key=$line['product']['id'].'|'.$line['size'].'|'.$line['color']; ?><tr><td><a class="cart-product" href="<?= e(url('product.php?id='.(int)$line['product']['id'])) ?>"><img src="<?= e(product_image($line['product'], $line['color'])) ?>" alt=""><span><?= e($line['product']['name']) ?></span></a></td><td><?= e($line['size']) ?> / <?= e($line['color']) ?></td><td><?= money($line['product']['price']) ?></td><td><?= (int)$line['quantity'] ?></td><td><form method="post" action="<?= e(url('cart.php')) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="remove"><input type="hidden" name="product_id" value="<?= (int)$line['product']['id'] ?>"><input type="hidden" name="size" value="<?= e($line['size']) ?>"><input type="hidden" name="color" value="<?= e($line['color']) ?>"><button class="text-link" type="submit">Remove</button></form></td></tr><?php endforeach; ?>
    </tbody></table></div><form method="post" action="<?= e(url('cart.php')) ?>" class="admin-form" style="padding:14px"><?= csrf_field() ?><input type="hidden" name="action" value="update"><?php foreach ($lines as $line): ?><label style="display:inline-block;margin:5px 14px 5px 0;font-size:12px"><?= e($line['product']['name']) ?> (<?= e($line['size'].' / '.$line['color']) ?>)<input class="field" style="width:75px;padding:7px" type="number" min="0" max="<?= (int)$line['product']['stock'] ?>" name="quantity[<?= e($line['product']['id'].'|'.$line['size'].'|'.$line['color']) ?>]" value="<?= (int)$line['quantity'] ?>"></label><?php endforeach; ?><button class="button button-small" type="submit">Update quantities</button></form>
    <?php else: ?><div class="empty-state"><p>Your bag is waiting for something warm.</p><a class="button" href="<?= e(url('shop.php')) ?>">Explore the shop</a></div><?php endif; ?></div>
    <?php if ($lines): ?><aside class="summary-box"><h2>Order summary</h2><div class="summary-row"><span>Subtotal</span><strong><?= money($subtotal) ?></strong></div><div class="summary-row"><span>Delivery</span><strong><?= $deliveryFee > 0 ? money($deliveryFee) : 'Free' ?></strong></div><div class="summary-row"><strong>Total</strong><strong><?= money($subtotal+$deliveryFee) ?></strong></div><a class="button" href="<?= e(url('checkout.php')) ?>">Continue to checkout</a></aside><?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
