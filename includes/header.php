<?php
$pageTitle = $pageTitle ?? 'Premium Winter Streetwear';
$flashMessage = get_flash();
$cartCount = 0;
foreach ($_SESSION['cart'] ?? [] as $quantity) {
    $cartCount += (int)$quantity;
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#111111">
    <title><?= page_title($pageTitle) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
    <script src="<?= e(url('assets/js/app.js')) ?>" defer></script>
</head>
<body class="bg-white text-zinc-900 antialiased">
<div class="announcement">Cold-weather essentials. Free delivery on orders over ৳5,000.</div>
<header class="site-header">
    <div class="container header-inner">
        <a class="brand" href="<?= e(url('index.php')) ?>" aria-label="HoodHaven home">HOOD<span>HAVEN</span></a>
        <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="primary-nav">Menu</button>
        <nav id="primary-nav" class="main-nav" aria-label="Main navigation">
            <a href="<?= e(url('shop.php')) ?>">Shop All Hoodies</a>
            <a href="<?= e(url('shop.php?category=mens-hoodies')) ?>">Men's Hoodies</a>
            <a href="<?= e(url('shop.php?category=mens-children-hoodies')) ?>">Boys' Hoodies</a>
            <a href="<?= e(url('shop.php?category=girls-hoodies')) ?>">Women's Hoodies</a>
            <a href="<?= e(url('shop.php?category=girls-children-hoodies')) ?>">Girls' Hoodies</a>
            <a href="<?= e(url('about.php')) ?>">About Our Brand</a>
        </nav>
        <div class="header-actions">
            <a href="<?= e(url('shop.php')) ?>" aria-label="Search products">Search</a>
            <a href="<?= e(url(!empty($_SESSION['user_id']) ? 'account.php' : 'login.php')) ?>"><?= !empty($_SESSION['user_id']) ? 'Account' : 'Sign in' ?></a>
            <a class="cart-link" href="<?= e(url('cart.php')) ?>">Bag <span>(<?= $cartCount ?>)</span></a>
        </div>
    </div>
</header>
<?php if ($flashMessage): ?>
    <div class="container flash flash-<?= e($flashMessage['type']) ?>" role="status"><?= e($flashMessage['message']) ?></div>
<?php endif; ?>
<main>
