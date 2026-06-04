<?php
require_once __DIR__ . '/includes/auth.php';
require_login();
$pdo = db();

$action = $_GET['action'] ?? 'list';
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$statuses = ['pending','in_progress','ready','delivered','cancelled'];

/** Generate the next sequential order number. */
function next_order_no(PDO $pdo): string
{
    $max = (int) $pdo->query("SELECT COALESCE(MAX(CAST(SUBSTRING(order_no, 5) AS UNSIGNED)),1000) FROM orders WHERE order_no LIKE 'ORD-%'")->fetchColumn();
    return 'ORD-' . ($max + 1);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $customerId = (int) post('customer_id', '0');
    $staffId    = (int) post('staff_id', '0') ?: null;
    $fabricId   = (int) post('fabric_id', '0') ?: null;
    $garment    = post('garment_type');
    $desc       = post('description');
    $quantity   = max(1, (int) post('quantity', '1'));
    $price      = (float) post('price', '0');
    $advance    = (float) post('advance_paid', '0');
    $status     = in_array(post('status'), $statuses, true) ? post('status') : 'pending';
    $orderDate  = post('order_date') ?: date('Y-m-d');
    $dueDate    = post('due_date') ?: null;

    $errors = [];
    if ($customerId <= 0) { $errors[] = 'Please select a customer.'; }
    if ($garment === '') { $errors[] = 'Garment type is required.'; }

    if (!$errors) {
        if ($id > 0) {
            $stmt = $pdo->prepare('UPDATE orders SET customer_id=?, staff_id=?, fabric_id=?, garment_type=?, description=?, quantity=?, price=?, advance_paid=?, status=?, order_date=?, due_date=? WHERE id=?');
            $stmt->execute([$customerId, $staffId, $fabricId, $garment, $desc, $quantity, $price, $advance, $status, $orderDate, $dueDate, $id]);
            set_flash('success', 'Order updated.');
        } else {
            $orderNo = next_order_no($pdo);
            $stmt = $pdo->prepare('INSERT INTO orders (order_no, customer_id, staff_id, fabric_id, garment_type, description, quantity, price, advance_paid, status, order_date, due_date) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)');
            $stmt->execute([$orderNo, $customerId, $staffId, $fabricId, $garment, $desc, $quantity, $price, $advance, $status, $orderDate, $dueDate]);
            set_flash('success', 'Order ' . $orderNo . ' created.');
        }
        redirect('orders.php');
    }
    foreach ($errors as $err) { set_flash('error', $err); }
}

if ($action === 'delete' && $id > 0) {
    verify_csrf();
    $stmt = $pdo->prepare('DELETE FROM orders WHERE id=?');
    $stmt->execute([$id]);
    set_flash('success', 'Order deleted.');
    redirect('orders.php');
}

$customers = $pdo->query('SELECT id, name FROM customers ORDER BY name ASC')->fetchAll();
$staff     = $pdo->query("SELECT id, name FROM staff WHERE status='active' ORDER BY name ASC")->fetchAll();
$fabrics   = $pdo->query('SELECT id, name, color FROM fabrics ORDER BY name ASC')->fetchAll();

if ($action === 'create' || $action === 'edit') {
    $o = ['customer_id'=>0,'staff_id'=>0,'fabric_id'=>0,'garment_type'=>'','description'=>'','quantity'=>1,'price'=>'','advance_paid'=>'','status'=>'pending','order_date'=>date('Y-m-d'),'due_date'=>''];
    if ($action === 'edit' && $id > 0) {
        $stmt = $pdo->prepare('SELECT * FROM orders WHERE id=?');
        $stmt->execute([$id]);
        $o = $stmt->fetch();
        if (!$o) { set_flash('error', 'Order not found.'); redirect('orders.php'); }
    }
    $pageTitle = $action === 'edit' ? 'Edit Order' : 'New Order';
    require __DIR__ . '/includes/header.php';
    ?>
    <div class="card">
        <div class="card-header"><h2><?= e($pageTitle) ?></h2><a class="btn btn-sm btn-light" href="<?= e(url('orders.php')) ?>">Back</a></div>
        <div class="card-body">
            <form method="post" action="<?= e(url('orders.php?action=' . $action . ($id ? '&id=' . $id : ''))) ?>">
                <?= csrf_field() ?>
                <div class="form-grid">
                    <div class="form-group"><label>Customer *</label>
                        <select name="customer_id" required>
                            <option value="">— Select customer —</option>
                            <?php foreach ($customers as $c): ?>
                                <option value="<?= (int) $c['id'] ?>" <?= (int) $o['customer_id']===(int) $c['id']?'selected':'' ?>><?= e($c['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group"><label>Assigned Tailor</label>
                        <select name="staff_id">
                            <option value="0">— Unassigned —</option>
                            <?php foreach ($staff as $s): ?>
                                <option value="<?= (int) $s['id'] ?>" <?= (int) $o['staff_id']===(int) $s['id']?'selected':'' ?>><?= e($s['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group"><label>Fabric</label>
                        <select name="fabric_id">
                            <option value="0">— None —</option>
                            <?php foreach ($fabrics as $f): ?>
                                <option value="<?= (int) $f['id'] ?>" <?= (int) $o['fabric_id']===(int) $f['id']?'selected':'' ?>><?= e($f['name'] . ($f['color'] ? ' (' . $f['color'] . ')' : '')) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group"><label>Garment Type *</label><input name="garment_type" value="<?= e($o['garment_type']) ?>" placeholder="Suit, Shirt, Dress…" required></div>
                    <div class="form-group"><label>Quantity</label><input type="number" min="1" name="quantity" value="<?= e((string) $o['quantity']) ?>"></div>
                    <div class="form-group"><label>Price (<?= e(CURRENCY) ?>)</label><input type="number" step="0.01" name="price" value="<?= e((string) $o['price']) ?>"></div>
                    <div class="form-group"><label>Advance Paid (<?= e(CURRENCY) ?>)</label><input type="number" step="0.01" name="advance_paid" value="<?= e((string) $o['advance_paid']) ?>"></div>
                    <div class="form-group"><label>Status</label>
                        <select name="status">
                            <?php foreach ($statuses as $s): ?>
                                <option value="<?= $s ?>" <?= $o['status']===$s?'selected':'' ?>><?= e(status_label($s)) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group"><label>Order Date</label><input type="date" name="order_date" value="<?= e($o['order_date']) ?>"></div>
                    <div class="form-group"><label>Due Date</label><input type="date" name="due_date" value="<?= e($o['due_date']) ?>"></div>
                    <div class="form-group full"><label>Description</label><textarea name="description"><?= e($o['description']) ?></textarea></div>
                </div>
                <div class="form-actions">
                    <button class="btn" type="submit">Save Order</button>
                    <a class="btn btn-light" href="<?= e(url('orders.php')) ?>">Cancel</a>
                </div>
            </form>
        </div>
    </div>
    <?php
    require __DIR__ . '/includes/footer.php';
    return;
}

// List view (with optional status filter)
$filter = in_array($_GET['status'] ?? '', $statuses, true) ? $_GET['status'] : '';
$sql = "SELECT o.*, c.name AS customer, s.name AS tailor, f.name AS fabric
        FROM orders o
        JOIN customers c ON c.id = o.customer_id
        LEFT JOIN staff s ON s.id = o.staff_id
        LEFT JOIN fabrics f ON f.id = o.fabric_id";
$params = [];
if ($filter !== '') { $sql .= ' WHERE o.status = ?'; $params[] = $filter; }
$sql .= ' ORDER BY o.created_at DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll();

$pageTitle = 'Orders';
require __DIR__ . '/includes/header.php';
?>
<div class="page-actions">
    <form class="search-box" method="get" action="<?= e(url('orders.php')) ?>">
        <select name="status" onchange="this.form.submit()">
            <option value="">All statuses</option>
            <?php foreach ($statuses as $s): ?>
                <option value="<?= $s ?>" <?= $filter===$s?'selected':'' ?>><?= e(status_label($s)) ?></option>
            <?php endforeach; ?>
        </select>
    </form>
    <a class="btn" href="<?= e(url('orders.php?action=create')) ?>">+ New Order</a>
</div>
<div class="card">
    <div class="table-wrap">
        <table class="data">
            <thead><tr><th>Order #</th><th>Customer</th><th>Garment</th><th>Tailor</th><th>Qty</th><th>Price</th><th>Balance</th><th>Status</th><th>Due</th><th>Actions</th></tr></thead>
            <tbody>
            <?php if (!$orders): ?>
                <tr><td colspan="10" class="empty">No orders found.</td></tr>
            <?php else: foreach ($orders as $o): $balance = (float) $o['price'] - (float) $o['advance_paid']; ?>
                <tr>
                    <td><?= e($o['order_no']) ?></td>
                    <td><?= e($o['customer']) ?></td>
                    <td><?= e($o['garment_type']) ?></td>
                    <td><?= e($o['tailor']) ?: '—' ?></td>
                    <td><?= (int) $o['quantity'] ?></td>
                    <td><?= money($o['price']) ?></td>
                    <td><?= money($balance) ?></td>
                    <td><span class="badge badge-<?= e($o['status']) ?>"><?= e(status_label($o['status'])) ?></span></td>
                    <td><?= e($o['due_date']) ?: '—' ?></td>
                    <td class="actions">
                        <a class="btn btn-sm btn-light" href="<?= e(url('orders.php?action=edit&id=' . $o['id'])) ?>">Edit</a>
                        <form method="post" action="<?= e(url('orders.php?action=delete&id=' . $o['id'])) ?>" data-confirm="Delete this order?">
                            <?= csrf_field() ?>
                            <button class="btn btn-sm btn-danger" type="submit">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
