<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

$pdo = db();
$stats = [
    'customers' => (int) $pdo->query('SELECT COUNT(*) FROM customers')->fetchColumn(),
    'orders'    => (int) $pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn(),
    'staff'     => (int) $pdo->query("SELECT COUNT(*) FROM staff WHERE status='active'")->fetchColumn(),
    'fabrics'   => (int) $pdo->query('SELECT COUNT(*) FROM fabrics')->fetchColumn(),
];

$pending  = (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE status IN ('pending','in_progress')")->fetchColumn();
$revenue  = (float) $pdo->query("SELECT COALESCE(SUM(price),0) FROM orders WHERE status='delivered'")->fetchColumn();
$advances = (float) $pdo->query('SELECT COALESCE(SUM(advance_paid),0) FROM orders')->fetchColumn();

$statusRows = $pdo->query(
    "SELECT status, COUNT(*) AS c FROM orders GROUP BY status"
)->fetchAll();
$byStatus = [];
foreach ($statusRows as $r) { $byStatus[$r['status']] = (int) $r['c']; }

$recent = $pdo->query(
    "SELECT o.order_no, o.garment_type, o.status, o.due_date, o.price, c.name AS customer
     FROM orders o JOIN customers c ON c.id = o.customer_id
     ORDER BY o.created_at DESC LIMIT 6"
)->fetchAll();

$upcoming = $pdo->query(
    "SELECT o.order_no, o.due_date, c.name AS customer, o.status
     FROM orders o JOIN customers c ON c.id = o.customer_id
     WHERE o.due_date >= CURDATE() AND o.status NOT IN ('delivered','cancelled')
     ORDER BY o.due_date ASC LIMIT 6"
)->fetchAll();

$pageTitle = 'Dashboard';
require __DIR__ . '/includes/header.php';
?>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon">&#128100;</div>
        <div class="stat-meta"><div class="stat-value"><?= $stats['customers'] ?></div><div class="stat-label">Customers</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon">&#128230;</div>
        <div class="stat-meta"><div class="stat-value"><?= $stats['orders'] ?></div><div class="stat-label">Total Orders</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon">&#9986;</div>
        <div class="stat-meta"><div class="stat-value"><?= $stats['staff'] ?></div><div class="stat-label">Active Tailors</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon">&#129532;</div>
        <div class="stat-meta"><div class="stat-value"><?= $stats['fabrics'] ?></div><div class="stat-label">Fabric Types</div></div>
    </div>
</div>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon">&#9203;</div>
        <div class="stat-meta"><div class="stat-value"><?= $pending ?></div><div class="stat-label">Open Orders</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon">&#128176;</div>
        <div class="stat-meta"><div class="stat-value"><?= money($revenue) ?></div><div class="stat-label">Delivered Revenue</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon">&#128179;</div>
        <div class="stat-meta"><div class="stat-value"><?= money($advances) ?></div><div class="stat-label">Advances Collected</div></div>
    </div>
</div>

<div class="grid-2">
    <div class="card">
        <div class="card-header"><h2>Recent Orders</h2><a class="btn btn-sm btn-outline" href="<?= e(url('orders.php')) ?>">View all</a></div>
        <div class="table-wrap">
            <table class="data">
                <thead><tr><th>Order #</th><th>Customer</th><th>Garment</th><th>Status</th><th>Price</th></tr></thead>
                <tbody>
                <?php if (!$recent): ?>
                    <tr><td colspan="5" class="empty">No orders yet.</td></tr>
                <?php else: foreach ($recent as $o): ?>
                    <tr>
                        <td><?= e($o['order_no']) ?></td>
                        <td><?= e($o['customer']) ?></td>
                        <td><?= e($o['garment_type']) ?></td>
                        <td><span class="badge badge-<?= e($o['status']) ?>"><?= e(status_label($o['status'])) ?></span></td>
                        <td><?= money($o['price']) ?></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h2>Upcoming Deliveries</h2></div>
        <div class="table-wrap">
            <table class="data">
                <thead><tr><th>Order #</th><th>Customer</th><th>Due Date</th><th>Status</th></tr></thead>
                <tbody>
                <?php if (!$upcoming): ?>
                    <tr><td colspan="4" class="empty">No upcoming deliveries.</td></tr>
                <?php else: foreach ($upcoming as $o): ?>
                    <tr>
                        <td><?= e($o['order_no']) ?></td>
                        <td><?= e($o['customer']) ?></td>
                        <td><?= e($o['due_date']) ?></td>
                        <td><span class="badge badge-<?= e($o['status']) ?>"><?= e(status_label($o['status'])) ?></span></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header"><h2>Orders by Status</h2></div>
    <div class="card-body">
        <div class="stats-grid">
            <?php foreach (['pending','in_progress','ready','delivered','cancelled'] as $s): ?>
                <div class="stat-card">
                    <span class="badge badge-<?= e($s) ?>"><?= e(status_label($s)) ?></span>
                    <div class="stat-meta"><div class="stat-value"><?= (int) ($byStatus[$s] ?? 0) ?></div></div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
