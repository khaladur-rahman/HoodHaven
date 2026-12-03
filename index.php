<?php
require_once __DIR__ . '/config/config.php';
$pageTitle = 'Premium Winter Streetwear';
$products = db()->query('SELECT p.*, c.slug AS category_slug FROM products p LEFT JOIN categories c ON c.id=p.category_id WHERE p.is_active=1 AND p.is_featured=1 ORDER BY p.id DESC LIMIT 4')->fetch_all(MYSQLI_ASSOC);
$categories = db()->query("SELECT slug FROM categories WHERE slug IN ('mens-children-hoodies','girls-children-hoodies','mens-hoodies','girls-hoodies') ORDER BY FIELD(slug,'mens-hoodies','mens-children-hoodies','girls-hoodies','girls-children-hoodies')")->fetch_all(MYSQLI_ASSOC);
require __DIR__ . '/includes/header.php';
?>
<section class="hero">
    <div class="container hero-copy">
        <span class="eyebrow">The cold-weather collection</span>
        <h1>Cold days.<br>Good layers.</h1>
        <p>Thoughtful hoodies for kids and adults, made for the long way home and the slow start to Sunday.</p>
        <a class="button button-light" href="<?= e(url('shop.php')) ?>">Shop the collection <span aria-hidden="true">→</span></a>
    </div>
</section>
<section class="section">
    <div class="container">
        <div class="section-heading"><div><span class="eyebrow">Considered comfort</span><h2>Winter, well worn.</h2></div><a class="text-link" href="<?= e(url('shop.php')) ?>">Shop all products →</a></div>
        <?php if ($products): ?>
        <div class="product-grid">
            <?php foreach ($products as $product): ?>
                <a class="product-card" href="<?= e(url('product.php?id=' . (int)$product['id'])) ?>">
                    <div class="product-photo"><img src="<?= e(product_image($product)) ?>" alt="<?= e($product['name']) ?>"><span class="product-tag"><?= e(category_display_name((string)($product['category_slug'] ?? '')) ?? 'HoodHaven') ?></span></div>
                    <div class="product-info"><h3><?= e($product['name']) ?></h3><p><?= e($product['colors']) ?></p><p class="price"><?= money($product['price']) ?></p></div>
                </a>
            <?php endforeach; ?>
        </div>
        <?php else: ?><div class="empty-state">No featured products yet. Visit the admin panel to add products.</div><?php endif; ?>
    </div>
</section>
<section class="section section-muted">
    <div class="container">
        <div class="section-heading"><div><span class="eyebrow">Shop by category</span><h2>Find your fit.</h2></div></div>
        <div class="category-grid">
        <?php foreach ($categories as $category): ?>
            <a class="category-tile" href="<?= e(url('shop.php?category=' . urlencode($category['slug']))) ?>"><h3><?= e(category_display_name($category['slug']) ?? 'HoodHaven') ?> <span aria-hidden="true">→</span></h3></a>
        <?php endforeach; ?>
        </div>
    </div>
</section>
<section class="promo-band"><span class="eyebrow">A little more warmth</span><h2>Made for the season.<br>Kept for the years.</h2><p>Comfortable staples, considered details, and quality you can feel.</p><a class="button" href="<?= e(url('about.php')) ?>">Our approach</a></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
