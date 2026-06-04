<?php
require_once __DIR__ . '/includes/auth.php';
require_login();
$pdo = db();

$action = $_GET['action'] ?? 'list';
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $data = [
        'name'            => post('name'),
        'type'            => post('type'),
        'color'           => post('color'),
        'quantity_meters' => (float) post('quantity_meters', '0'),
        'price_per_meter' => (float) post('price_per_meter', '0'),
        'supplier'        => post('supplier'),
    ];
    $errors = [];
    if ($data['name'] === '') { $errors[] = 'Fabric name is required.'; }

    if (!$errors) {
        if ($id > 0) {
            $stmt = $pdo->prepare('UPDATE fabrics SET name=?, type=?, color=?, quantity_meters=?, price_per_meter=?, supplier=? WHERE id=?');
            $stmt->execute([$data['name'], $data['type'], $data['color'], $data['quantity_meters'], $data['price_per_meter'], $data['supplier'], $id]);
            set_flash('success', 'Fabric updated.');
        } else {
            $stmt = $pdo->prepare('INSERT INTO fabrics (name, type, color, quantity_meters, price_per_meter, supplier) VALUES (?,?,?,?,?,?)');
            $stmt->execute([$data['name'], $data['type'], $data['color'], $data['quantity_meters'], $data['price_per_meter'], $data['supplier']]);
            set_flash('success', 'Fabric added.');
        }
        redirect('fabrics.php');
    }
    foreach ($errors as $err) { set_flash('error', $err); }
}

if ($action === 'delete' && $id > 0) {
    verify_csrf();
    $stmt = $pdo->prepare('DELETE FROM fabrics WHERE id=?');
    $stmt->execute([$id]);
    set_flash('success', 'Fabric deleted.');
    redirect('fabrics.php');
}

if ($action === 'create' || $action === 'edit') {
    $fabric = ['name'=>'','type'=>'','color'=>'','quantity_meters'=>'','price_per_meter'=>'','supplier'=>''];
    if ($action === 'edit' && $id > 0) {
        $stmt = $pdo->prepare('SELECT * FROM fabrics WHERE id=?');
        $stmt->execute([$id]);
        $fabric = $stmt->fetch();
        if (!$fabric) { set_flash('error', 'Fabric not found.'); redirect('fabrics.php'); }
    }
    $pageTitle = $action === 'edit' ? 'Edit Fabric' : 'Add Fabric';
    require __DIR__ . '/includes/header.php';
    ?>
    <div class="card">
        <div class="card-header"><h2><?= e($pageTitle) ?></h2><a class="btn btn-sm btn-light" href="<?= e(url('fabrics.php')) ?>">Back</a></div>
        <div class="card-body">
            <form method="post" action="<?= e(url('fabrics.php?action=' . $action . ($id ? '&id=' . $id : ''))) ?>">
                <?= csrf_field() ?>
                <div class="form-grid">
                    <div class="form-group"><label>Fabric Name *</label><input name="name" value="<?= e($fabric['name']) ?>" required></div>
                    <div class="form-group"><label>Type</label><input name="type" value="<?= e($fabric['type']) ?>" placeholder="Cotton, Wool, Silk…"></div>
                    <div class="form-group"><label>Color</label><input name="color" value="<?= e($fabric['color']) ?>"></div>
                    <div class="form-group"><label>Quantity (meters)</label><input type="number" step="0.01" name="quantity_meters" value="<?= e((string) $fabric['quantity_meters']) ?>"></div>
                    <div class="form-group"><label>Price / meter (<?= e(CURRENCY) ?>)</label><input type="number" step="0.01" name="price_per_meter" value="<?= e((string) $fabric['price_per_meter']) ?>"></div>
                    <div class="form-group"><label>Supplier</label><input name="supplier" value="<?= e($fabric['supplier']) ?>"></div>
                </div>
                <div class="form-actions">
                    <button class="btn" type="submit">Save Fabric</button>
                    <a class="btn btn-light" href="<?= e(url('fabrics.php')) ?>">Cancel</a>
                </div>
            </form>
        </div>
    </div>
    <?php
    require __DIR__ . '/includes/footer.php';
    return;
}

$fabrics = $pdo->query('SELECT * FROM fabrics ORDER BY created_at DESC')->fetchAll();
$pageTitle = 'Fabrics Inventory';
require __DIR__ . '/includes/header.php';
?>
<div class="page-actions">
    <span class="muted"><?= count($fabrics) ?> fabric type(s) in stock</span>
    <a class="btn" href="<?= e(url('fabrics.php?action=create')) ?>">+ Add Fabric</a>
</div>
<div class="card">
    <div class="table-wrap">
        <table class="data">
            <thead><tr><th>Name</th><th>Type</th><th>Color</th><th>In Stock</th><th>Price/m</th><th>Stock Value</th><th>Supplier</th><th>Actions</th></tr></thead>
            <tbody>
            <?php if (!$fabrics): ?>
                <tr><td colspan="8" class="empty">No fabrics in inventory.</td></tr>
            <?php else: foreach ($fabrics as $f): ?>
                <tr>
                    <td><?= e($f['name']) ?></td>
                    <td><?= e($f['type']) ?: '—' ?></td>
                    <td><?= e($f['color']) ?: '—' ?></td>
                    <td><?= number_format((float) $f['quantity_meters'], 2) ?> m</td>
                    <td><?= money($f['price_per_meter']) ?></td>
                    <td><?= money($f['quantity_meters'] * $f['price_per_meter']) ?></td>
                    <td><?= e($f['supplier']) ?: '—' ?></td>
                    <td class="actions">
                        <a class="btn btn-sm btn-light" href="<?= e(url('fabrics.php?action=edit&id=' . $f['id'])) ?>">Edit</a>
                        <form method="post" action="<?= e(url('fabrics.php?action=delete&id=' . $f['id'])) ?>" data-confirm="Delete this fabric?">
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
