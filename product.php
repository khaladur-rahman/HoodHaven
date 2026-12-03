<?php
require_once __DIR__ . '/config/config.php';
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$statement = db()->prepare('SELECT p.*, c.slug AS category_slug FROM products p LEFT JOIN categories c ON c.id=p.category_id WHERE p.id=? AND p.is_active=1 LIMIT 1');
$statement->bind_param('i', $id);
$statement->execute();
$product = $statement->get_result()->fetch_assoc();
if (!$product) { http_response_code(404); $pageTitle='Product not found'; }
else { $pageTitle=$product['name']; }
require __DIR__ . '/includes/header.php';
?>
<?php if (!$product): ?><div class="container page-intro"><h1>Product not found</h1><p>This product may have been removed.</p><a class="button" href="<?= e(url('shop.php')) ?>">Back to shop</a></div>
<?php else: ?>
<div class="container product-detail">
    <div class="product-detail-image"><img src="<?= e(product_image($product)) ?>" alt="<?= e($product['name']) ?>" <?= empty($product['image']) ? 'data-color-placeholder="' . e(url('hoodie-placeholder.php')) . '"' : '' ?>></div>
    <div class="product-detail-info"><span class="eyebrow"><?= e(category_display_name((string)($product['category_slug'] ?? '')) ?? 'HoodHaven') ?></span><h1><?= e($product['name']) ?></h1><?php if(!empty($product['sku'])): ?><p>SKU: <?= e($product['sku']) ?></p><?php endif; ?><div class="price"><?= money($product['price']) ?></div><p><?= nl2br(e($product['description'])) ?></p><p class="stock-note"><?= (int)$product['stock'] > 0 ? ((int)$product['stock'] . ' in stock') : 'Currently out of stock' ?></p>
        <?php if ((int)$product['stock'] > 0): ?><form method="post" action="<?= e(url('cart.php')) ?>">
            <?= csrf_field() ?><input type="hidden" name="action" value="add"><input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">
            <div class="form-group"><label for="size">Size</label><select id="size" name="size" required><?php foreach (explode(',', $product['sizes']) as $size): $size=trim($size); ?><option value="<?= e($size) ?>"><?= e($size) ?></option><?php endforeach; ?></select></div>
            <div class="form-group"><label for="color">Color</label><select id="color" name="color" required><?php foreach (explode(',', $product['colors']) as $color): $color=trim($color); ?><option value="<?= e($color) ?>"><?= e($color) ?></option><?php endforeach; ?></select></div>
            <div class="inline-fields"><div class="form-group"><label for="quantity">Quantity</label><input class="field" id="quantity" type="number" name="quantity" min="1" max="<?= (int)$product['stock'] ?>" value="1" required></div><div class="form-group" style="display:flex;align-items:end"><button class="button" type="submit">Add to bag</button></div></div>
        </form><?php endif; ?>
    </div>
</div>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
