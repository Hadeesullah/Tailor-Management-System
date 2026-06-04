<?php
require_once __DIR__ . '/includes/auth.php';
require_login();
$pdo = db();

$totalOrders   = (int) $pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn();
$totalValue    = (float) $pdo->query('SELECT COALESCE(SUM(price),0) FROM orders')->fetchColumn();
$collected     = (float) $pdo->query('SELECT COALESCE(SUM(advance_paid),0) FROM orders')->fetchColumn();
$delivered     = (float) $pdo->query("SELECT COALESCE(SUM(price),0) FROM orders WHERE status='delivered'")->fetchColumn();
$outstanding   = (float) $pdo->query("SELECT COALESCE(SUM(price - advance_paid),0) FROM orders WHERE status NOT IN ('cancelled')")->fetchColumn();

$byStatus = $pdo->query(
    "SELECT status, COUNT(*) AS c, COALESCE(SUM(price),0) AS total FROM orders GROUP BY status ORDER BY c DESC"
)->fetchAll();

$topCustomers = $pdo->query(
    "SELECT c.name, COUNT(o.id) AS orders, COALESCE(SUM(o.price),0) AS spent
     FROM customers c LEFT JOIN orders o ON o.customer_id = c.id
     GROUP BY c.id, c.name ORDER BY spent DESC, orders DESC LIMIT 5"
)->fetchAll();

$staffLoad = $pdo->query(
    "SELECT s.name, COUNT(o.id) AS jobs,
            SUM(CASE WHEN o.status IN ('pending','in_progress') THEN 1 ELSE 0 END) AS open_jobs
     FROM staff s LEFT JOIN orders o ON o.staff_id = s.id
     GROUP BY s.id, s.name ORDER BY jobs DESC"
)->fetchAll();

$lowStock = $pdo->query(
    'SELECT name, type, color, quantity_meters FROM fabrics WHERE quantity_meters < 100 ORDER BY quantity_meters ASC'
)->fetchAll();

$monthly = $pdo->query(
    "SELECT DATE_FORMAT(order_date, '%Y-%m') AS ym, COUNT(*) AS c, COALESCE(SUM(price),0) AS total
     FROM orders GROUP BY ym ORDER BY ym DESC LIMIT 6"
)->fetchAll();

$pageTitle = 'Reports';
require __DIR__ . '/includes/header.php';
?>
<div class="stats-grid">
    <div class="stat-card"><div class="stat-icon">&#128202;</div><div class="stat-meta"><div class="stat-value"><?= $totalOrders ?></div><div class="stat-label">Total Orders</div></div></div>
    <div class="stat-card"><div class="stat-icon">&#128181;</div><div class="stat-meta"><div class="stat-value"><?= money($totalValue) ?></div><div class="stat-label">Order Value</div></div></div>
    <div class="stat-card"><div class="stat-icon">&#9989;</div><div class="stat-meta"><div class="stat-value"><?= money($collected) ?></div><div class="stat-label">Collected</div></div></div>
    <div class="stat-card"><div class="stat-icon">&#9888;</div><div class="stat-meta"><div class="stat-value"><?= money($outstanding) ?></div><div class="stat-label">Outstanding</div></div></div>
</div>

<div class="grid-2">
    <div class="card">
        <div class="card-header"><h2>Revenue by Status</h2></div>
        <div class="table-wrap">
            <table class="data">
                <thead><tr><th>Status</th><th>Orders</th><th>Value</th></tr></thead>
                <tbody>
                <?php if (!$byStatus): ?><tr><td colspan="3" class="empty">No data.</td></tr>
                <?php else: foreach ($byStatus as $r): ?>
                    <tr><td><span class="badge badge-<?= e($r['status']) ?>"><?= e(status_label($r['status'])) ?></span></td><td><?= (int) $r['c'] ?></td><td><?= money($r['total']) ?></td></tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h2>Top Customers</h2></div>
        <div class="table-wrap">
            <table class="data">
                <thead><tr><th>Customer</th><th>Orders</th><th>Total Spent</th></tr></thead>
                <tbody>
                <?php if (!$topCustomers): ?><tr><td colspan="3" class="empty">No data.</td></tr>
                <?php else: foreach ($topCustomers as $r): ?>
                    <tr><td><?= e($r['name']) ?></td><td><?= (int) $r['orders'] ?></td><td><?= money($r['spent']) ?></td></tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h2>Tailor Workload</h2></div>
        <div class="table-wrap">
            <table class="data">
                <thead><tr><th>Tailor</th><th>Total Jobs</th><th>Open Jobs</th></tr></thead>
                <tbody>
                <?php if (!$staffLoad): ?><tr><td colspan="3" class="empty">No data.</td></tr>
                <?php else: foreach ($staffLoad as $r): ?>
                    <tr><td><?= e($r['name']) ?></td><td><?= (int) $r['jobs'] ?></td><td><?= (int) $r['open_jobs'] ?></td></tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h2>Low Fabric Stock (&lt; 100m)</h2></div>
        <div class="table-wrap">
            <table class="data">
                <thead><tr><th>Fabric</th><th>Type</th><th>Color</th><th>Remaining</th></tr></thead>
                <tbody>
                <?php if (!$lowStock): ?><tr><td colspan="4" class="empty">All fabrics well stocked.</td></tr>
                <?php else: foreach ($lowStock as $r): ?>
                    <tr><td><?= e($r['name']) ?></td><td><?= e($r['type']) ?: '—' ?></td><td><?= e($r['color']) ?: '—' ?></td><td><?= number_format((float) $r['quantity_meters'], 2) ?> m</td></tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header"><h2>Monthly Orders (last 6 months)</h2></div>
    <div class="table-wrap">
        <table class="data">
            <thead><tr><th>Month</th><th>Orders</th><th>Value</th></tr></thead>
            <tbody>
            <?php if (!$monthly): ?><tr><td colspan="3" class="empty">No data.</td></tr>
            <?php else: foreach ($monthly as $r): ?>
                <tr><td><?= e($r['ym']) ?></td><td><?= (int) $r['c'] ?></td><td><?= money($r['total']) ?></td></tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
