<?php
$adminFlash=get_flash();
?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?= page_title($pageTitle??'Admin') ?></title><script src="https://cdn.tailwindcss.com"></script><link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet"><link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>"></head>
<body class="admin-shell"><header class="admin-top"><a class="brand" href="<?= e(url('admin/dashboard.php')) ?>">HOOD<span>HAVEN</span> <small style="font:500 12px 'DM Sans';letter-spacing:0">ADMIN</small></a><a href="<?= e(url('index.php')) ?>">View store ↗</a></header>
<nav class="admin-nav" aria-label="Admin navigation"><a href="<?= e(url('admin/dashboard.php')) ?>">Dashboard</a><a href="<?= e(url('admin/products.php')) ?>">Products</a><a href="<?= e(url('admin/categories.php')) ?>">Categories</a><a href="<?= e(url('admin/orders.php')) ?>">Orders</a><a href="<?= e(url('admin/settings.php')) ?>">Settings</a><form method="post" action="<?= e(url('admin/logout.php')) ?>"><?= csrf_field() ?><button type="submit" class="text-link">Sign out</button></form></nav>
<?php if($adminFlash): ?><div class="admin-main flash flash-<?= e($adminFlash['type']) ?>" role="status"><?= e($adminFlash['message']) ?></div><?php endif; ?>
<main class="admin-main">
