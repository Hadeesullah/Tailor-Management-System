<?php
require_once __DIR__ . '/includes/auth.php';
require_login();
$pdo = db();

$action = $_GET['action'] ?? 'list';
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$filterCustomer = isset($_GET['customer_id']) ? (int) $_GET['customer_id'] : 0;

$numFields = ['chest','waist','hip','shoulder','sleeve_length','neck','inseam','length'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $customerId = (int) post('customer_id', '0');
    $garment = post('garment_type');
    $notes = post('notes');
    $values = [];
    foreach ($numFields as $f) {
        $raw = post($f);
        $values[$f] = ($raw === '') ? null : (float) $raw;
    }

    $errors = [];
    if ($customerId <= 0) { $errors[] = 'Please select a customer.'; }
    if ($garment === '') { $errors[] = 'Garment type is required.'; }

    if (!$errors) {
        if ($id > 0) {
            $stmt = $pdo->prepare('UPDATE measurements SET customer_id=?, garment_type=?, chest=?, waist=?, hip=?, shoulder=?, sleeve_length=?, neck=?, inseam=?, length=?, notes=? WHERE id=?');
            $stmt->execute([$customerId, $garment, $values['chest'], $values['waist'], $values['hip'], $values['shoulder'], $values['sleeve_length'], $values['neck'], $values['inseam'], $values['length'], $notes, $id]);
            set_flash('success', 'Measurement updated.');
        } else {
            $stmt = $pdo->prepare('INSERT INTO measurements (customer_id, garment_type, chest, waist, hip, shoulder, sleeve_length, neck, inseam, length, notes) VALUES (?,?,?,?,?,?,?,?,?,?,?)');
            $stmt->execute([$customerId, $garment, $values['chest'], $values['waist'], $values['hip'], $values['shoulder'], $values['sleeve_length'], $values['neck'], $values['inseam'], $values['length'], $notes]);
            set_flash('success', 'Measurement recorded.');
        }
        redirect('measurements.php' . ($customerId ? '?customer_id=' . $customerId : ''));
    }
    foreach ($errors as $err) { set_flash('error', $err); }
}

if ($action === 'delete' && $id > 0) {
    verify_csrf();
    $stmt = $pdo->prepare('DELETE FROM measurements WHERE id=?');
    $stmt->execute([$id]);
    set_flash('success', 'Measurement deleted.');
    redirect('measurements.php');
}

$customers = $pdo->query('SELECT id, name FROM customers ORDER BY name ASC')->fetchAll();

if ($action === 'create' || $action === 'edit') {
    $m = array_fill_keys($numFields, '');
    $m = array_merge($m, ['customer_id'=>$filterCustomer, 'garment_type'=>'', 'notes'=>'']);
    if ($action === 'edit' && $id > 0) {
        $stmt = $pdo->prepare('SELECT * FROM measurements WHERE id=?');
        $stmt->execute([$id]);
        $m = $stmt->fetch();
        if (!$m) { set_flash('error', 'Measurement not found.'); redirect('measurements.php'); }
    }
    $pageTitle = $action === 'edit' ? 'Edit Measurement' : 'Record Measurement';
    require __DIR__ . '/includes/header.php';
    ?>
    <div class="card">
        <div class="card-header"><h2><?= e($pageTitle) ?></h2><a class="btn btn-sm btn-light" href="<?= e(url('measurements.php')) ?>">Back</a></div>
        <div class="card-body">
            <form method="post" action="<?= e(url('measurements.php?action=' . $action . ($id ? '&id=' . $id : ''))) ?>">
                <?= csrf_field() ?>
                <div class="form-grid">
                    <div class="form-group"><label>Customer *</label>
                        <select name="customer_id" required>
                            <option value="">— Select customer —</option>
                            <?php foreach ($customers as $c): ?>
                                <option value="<?= (int) $c['id'] ?>" <?= (int) $m['customer_id']===(int) $c['id']?'selected':'' ?>><?= e($c['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group"><label>Garment Type *</label><input name="garment_type" value="<?= e($m['garment_type']) ?>" placeholder="Suit, Shirt, Dress…" required></div>
                    <?php
                    $labels = ['chest'=>'Chest','waist'=>'Waist','hip'=>'Hip','shoulder'=>'Shoulder','sleeve_length'=>'Sleeve Length','neck'=>'Neck','inseam'=>'Inseam','length'=>'Length'];
                    foreach ($numFields as $f): ?>
                        <div class="form-group"><label><?= e($labels[$f]) ?> (in)</label><input type="number" step="0.01" name="<?= $f ?>" value="<?= e((string) ($m[$f] ?? '')) ?>"></div>
                    <?php endforeach; ?>
                    <div class="form-group full"><label>Notes</label><textarea name="notes"><?= e($m['notes']) ?></textarea></div>
                </div>
                <div class="form-actions">
                    <button class="btn" type="submit">Save Measurement</button>
                    <a class="btn btn-light" href="<?= e(url('measurements.php')) ?>">Cancel</a>
                </div>
            </form>
        </div>
    </div>
    <?php
    require __DIR__ . '/includes/footer.php';
    return;
}

// List view
$sql = 'SELECT m.*, c.name AS customer FROM measurements m JOIN customers c ON c.id = m.customer_id';
$params = [];
if ($filterCustomer > 0) {
    $sql .= ' WHERE m.customer_id = ?';
    $params[] = $filterCustomer;
}
$sql .= ' ORDER BY m.taken_at DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$pageTitle = 'Measurements';
require __DIR__ . '/includes/header.php';
?>
<div class="page-actions">
    <form class="search-box" method="get" action="<?= e(url('measurements.php')) ?>">
        <select name="customer_id" onchange="this.form.submit()">
            <option value="0">All customers</option>
            <?php foreach ($customers as $c): ?>
                <option value="<?= (int) $c['id'] ?>" <?= $filterCustomer===(int) $c['id']?'selected':'' ?>><?= e($c['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </form>
    <a class="btn" href="<?= e(url('measurements.php?action=create' . ($filterCustomer ? '&customer_id=' . $filterCustomer : ''))) ?>">+ Record Measurement</a>
</div>
<div class="card">
    <div class="table-wrap">
        <table class="data">
            <thead><tr><th>Customer</th><th>Garment</th><th>Chest</th><th>Waist</th><th>Hip</th><th>Shoulder</th><th>Sleeve</th><th>Length</th><th>Date</th><th>Actions</th></tr></thead>
            <tbody>
            <?php if (!$rows): ?>
                <tr><td colspan="10" class="empty">No measurements recorded.</td></tr>
            <?php else: foreach ($rows as $m): ?>
                <tr>
                    <td><?= e($m['customer']) ?></td>
                    <td><?= e($m['garment_type']) ?></td>
                    <td><?= $m['chest'] !== null ? e((string) $m['chest']) : '—' ?></td>
                    <td><?= $m['waist'] !== null ? e((string) $m['waist']) : '—' ?></td>
                    <td><?= $m['hip'] !== null ? e((string) $m['hip']) : '—' ?></td>
                    <td><?= $m['shoulder'] !== null ? e((string) $m['shoulder']) : '—' ?></td>
                    <td><?= $m['sleeve_length'] !== null ? e((string) $m['sleeve_length']) : '—' ?></td>
                    <td><?= $m['length'] !== null ? e((string) $m['length']) : '—' ?></td>
                    <td><?= e(date('Y-m-d', strtotime($m['taken_at']))) ?></td>
                    <td class="actions">
                        <a class="btn btn-sm btn-light" href="<?= e(url('measurements.php?action=edit&id=' . $m['id'])) ?>">Edit</a>
                        <form method="post" action="<?= e(url('measurements.php?action=delete&id=' . $m['id'])) ?>" data-confirm="Delete this measurement?">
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
