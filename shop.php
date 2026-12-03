<?php
require_once __DIR__ . '/config/config.php';
$pageTitle = 'Shop';
$search = trim((string)($_GET['q'] ?? ''));
$categorySlug = trim((string)($_GET['category'] ?? ''));
$sort = (string)($_GET['sort'] ?? 'newest');
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 8;
$where = ['p.is_active = 1'];
$types = '';
$values = [];
if ($search !== '') {
    $where[] = '(p.name LIKE ? OR p.description LIKE ?)';
    $types .= 'ss';
    $values[] = '%' . $search . '%';
    $values[] = '%' . $search . '%';
}
if ($categorySlug !== '') {
    $where[] = 'c.slug = ?';
    $types .= 's';
    $values[] = $categorySlug;
}
$whereSql = implode(' AND ', $where);
$countStatement = db()->prepare('SELECT COUNT(*) AS total FROM products p LEFT JOIN categories c ON c.id=p.category_id WHERE ' . $whereSql);
if ($types !== '') $countStatement->bind_param($types, ...$values);
$countStatement->execute();
$total = (int)$countStatement->get_result()->fetch_assoc()['total'];
$pages = max(1, (int)ceil($total / $perPage));
$page = min($page, $pages);
$offset = ($page - 1) * $perPage;
$orders = ['newest' => 'p.id DESC', 'price_low' => 'p.price ASC', 'price_high' => 'p.price DESC', 'name' => 'p.name ASC'];
$orderBy = $orders[$sort] ?? $orders['newest'];
$query = 'SELECT p.*, c.slug AS category_slug FROM products p LEFT JOIN categories c ON c.id=p.category_id WHERE ' . $whereSql . ' ORDER BY ' . $orderBy . ' LIMIT ? OFFSET ?';
$statement = db()->prepare($query);
$queryTypes = $types . 'ii';
$queryValues = array_merge($values, [$perPage, $offset]);
$statement->bind_param($queryTypes, ...$queryValues);
$statement->execute();
$products = $statement->get_result()->fetch_all(MYSQLI_ASSOC);
$categories = db()->query("SELECT slug FROM categories WHERE slug IN ('mens-children-hoodies','girls-children-hoodies','mens-hoodies','girls-hoodies') ORDER BY FIELD(slug,'mens-hoodies','mens-children-hoodies','girls-hoodies','girls-children-hoodies')")->fetch_all(MYSQLI_ASSOC);
require __DIR__ . '/includes/header.php';
?>
<div class="container page-intro"><span class="eyebrow">The HoodHaven collection</span><h1>Shop all</h1><p>Easy layers, built for colder days and everyday wear.</p></div>
<section class="container" style="padding-bottom:70px">
    <form class="filter-bar" method="get" action="<?= e(url('shop.php')) ?>">
        <input class="field" type="search" name="q" value="<?= e($search) ?>" placeholder="Search products" aria-label="Search products">
        <select name="category" aria-label="Filter by category"><option value="">All categories</option><?php foreach ($categories as $category): ?><option value="<?= e($category['slug']) ?>" <?= $categorySlug === $category['slug'] ? 'selected' : '' ?>><?= e(category_display_name($category['slug']) ?? 'HoodHaven') ?></option><?php endforeach; ?></select>
        <select name="sort" aria-label="Sort products"><option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest</option><option value="price_low" <?= $sort === 'price_low' ? 'selected' : '' ?>>Price: low to high</option><option value="price_high" <?= $sort === 'price_high' ? 'selected' : '' ?>>Price: high to low</option><option value="name" <?= $sort === 'name' ? 'selected' : '' ?>>Name</option></select>
        <button class="button button-small" type="submit">Apply filters</button>
    </form>
    <p class="eyebrow"><?= $total ?> products</p>
    <?php if ($products): ?><div class="product-grid">
        <?php foreach ($products as $product): ?><a class="product-card" href="<?= e(url('product.php?id=' . (int)$product['id'])) ?>"><div class="product-photo"><img src="<?= e(product_image($product)) ?>" alt="<?= e($product['name']) ?>"><span class="product-tag"><?= e(category_display_name((string)($product['category_slug'] ?? '')) ?? 'HoodHaven') ?></span></div><div class="product-info"><h3><?= e($product['name']) ?></h3><p><?= e($product['colors']) ?></p><p class="price"><?= money($product['price']) ?></p></div></a><?php endforeach; ?>
    </div><?php else: ?><div class="empty-state">No products match your search. Try another category or search term.</div><?php endif; ?>
    <?php if ($pages > 1): ?><nav class="pagination" aria-label="Pagination"><?php for ($i=1;$i<=$pages;$i++): $params=$_GET; $params['page']=$i; ?><a class="<?= $page===$i?'active':'' ?>" href="<?= e(url('shop.php?' . http_build_query($params))) ?>" <?= $page===$i?'aria-current="page"':'' ?>><?= $i ?></a><?php endfor; ?></nav><?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
