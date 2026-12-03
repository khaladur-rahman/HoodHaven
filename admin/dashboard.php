<?php
require_once dirname(__DIR__).'/config/config.php';require_admin();
$pageTitle='Dashboard';
$products=(int)db()->query('SELECT COUNT(*) AS n FROM products')->fetch_assoc()['n'];
$orders=(int)db()->query('SELECT COUNT(*) AS n FROM orders')->fetch_assoc()['n'];
$customers=(int)db()->query('SELECT COUNT(*) AS n FROM users')->fetch_assoc()['n'];
$sales=(float)db()->query("SELECT COALESCE(SUM(total),0) AS n FROM orders WHERE status IN ('confirmed','processing','shipped','delivered')")->fetch_assoc()['n'];
$recent=db()->query('SELECT id,customer_name,total,status,created_at FROM orders ORDER BY id DESC LIMIT 8')->fetch_all(MYSQLI_ASSOC);
require dirname(__DIR__).'/includes/admin_header.php';
?>
<h1>Dashboard</h1><p>Here’s the latest activity in your store.</p>
<div class="stat-grid"><div class="stat-card"><span>Products</span><strong><?= $products ?></strong></div><div class="stat-card"><span>Orders</span><strong><?= $orders ?></strong></div><div class="stat-card"><span>Customers</span><strong><?= $customers ?></strong></div><div class="stat-card"><span>Sales from confirmed orders</span><strong><?= money($sales) ?></strong></div></div>
<h2 style="margin-top:35px">Recent orders</h2><div class="table-wrap"><table class="admin-table"><thead><tr><th>Order</th><th>Customer</th><th>Date</th><th>Status</th><th>Total</th><th></th></tr></thead><tbody><?php foreach($recent as $order): ?><tr><td>#<?= (int)$order['id'] ?></td><td><?= e($order['customer_name']) ?></td><td><?= e(date('M j, Y',strtotime($order['created_at']))) ?></td><td><?= e(ucfirst($order['status'])) ?></td><td><?= money($order['total']) ?></td><td><a class="text-link" href="<?= e(url('admin/orders.php?view='.(int)$order['id'])) ?>">Manage</a></td></tr><?php endforeach; ?><?php if(!$recent): ?><tr><td colspan="6">No orders yet.</td></tr><?php endif; ?></tbody></table></div>
<?php require dirname(__DIR__).'/includes/admin_footer.php'; ?>
