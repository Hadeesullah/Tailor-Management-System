<?php
require_once __DIR__ . '/includes/auth.php';
require_login();
$pdo = db();

$action = $_GET['action'] ?? 'list';
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

// Handle create / update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $data = [
        'name'    => post('name'),
        'phone'   => post('phone'),
        'email'   => post('email'),
        'gender'  => in_array(post('gender'), ['male','female','other'], true) ? post('gender') : 'male',
        'address' => post('address'),
        'notes'   => post('notes'),
    ];
    $errors = [];
    if ($data['name'] === '') { $errors[] = 'Name is required.'; }

    if (!$errors) {
        if ($id > 0) {
            $stmt = $pdo->prepare('UPDATE customers SET name=?, phone=?, email=?, gender=?, address=?, notes=? WHERE id=?');
            $stmt->execute([$data['name'], $data['phone'], $data['email'], $data['gender'], $data['address'], $data['notes'], $id]);
            set_flash('success', 'Customer updated.');
        } else {
            $stmt = $pdo->prepare('INSERT INTO customers (name, phone, email, gender, address, notes) VALUES (?,?,?,?,?,?)');
            $stmt->execute([$data['name'], $data['phone'], $data['email'], $data['gender'], $data['address'], $data['notes']]);
            set_flash('success', 'Customer added.');
        }
        redirect('customers.php');
    }
    foreach ($errors as $err) { set_flash('error', $err); }
}

// Handle delete
if ($action === 'delete' && $id > 0) {
    verify_csrf();
    $stmt = $pdo->prepare('DELETE FROM customers WHERE id=?');
    $stmt->execute([$id]);
    set_flash('success', 'Customer deleted.');
    redirect('customers.php');
}

// Form view (create / edit)
if ($action === 'create' || $action === 'edit') {
    $customer = ['name'=>'','phone'=>'','email'=>'','gender'=>'male','address'=>'','notes'=>''];
    if ($action === 'edit' && $id > 0) {
        $stmt = $pdo->prepare('SELECT * FROM customers WHERE id=?');
        $stmt->execute([$id]);
        $customer = $stmt->fetch();
        if (!$customer) { set_flash('error', 'Customer not found.'); redirect('customers.php'); }
    }
    $pageTitle = $action === 'edit' ? 'Edit Customer' : 'Add Customer';
    require __DIR__ . '/includes/header.php';
    ?>
    <div class="card">
        <div class="card-header"><h2><?= e($pageTitle) ?></h2><a class="btn btn-sm btn-light" href="<?= e(url('customers.php')) ?>">Back</a></div>
        <div class="card-body">
            <form method="post" action="<?= e(url('customers.php?action=' . $action . ($id ? '&id=' . $id : ''))) ?>">
                <?= csrf_field() ?>
                <div class="form-grid">
                    <div class="form-group"><label>Name *</label><input name="name" value="<?= e($customer['name']) ?>" required></div>
                    <div class="form-group"><label>Phone</label><input name="phone" value="<?= e($customer['phone']) ?>"></div>
                    <div class="form-group"><label>Email</label><input type="email" name="email" value="<?= e($customer['email']) ?>"></div>
                    <div class="form-group"><label>Gender</label>
                        <select name="gender">
                            <?php foreach (['male','female','other'] as $g): ?>
                                <option value="<?= $g ?>" <?= $customer['gender']===$g?'selected':'' ?>><?= ucfirst($g) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group full"><label>Address</label><input name="address" value="<?= e($customer['address']) ?>"></div>
                    <div class="form-group full"><label>Notes</label><textarea name="notes"><?= e($customer['notes']) ?></textarea></div>
                </div>
                <div class="form-actions">
                    <button class="btn" type="submit">Save Customer</button>
                    <a class="btn btn-light" href="<?= e(url('customers.php')) ?>">Cancel</a>
                </div>
            </form>
        </div>
    </div>
    <?php
    require __DIR__ . '/includes/footer.php';
    return;
}

// List view
$search = trim($_GET['q'] ?? '');
if ($search !== '') {
    $stmt = $pdo->prepare('SELECT * FROM customers WHERE name LIKE ? OR phone LIKE ? OR email LIKE ? ORDER BY created_at DESC');
    $like = '%' . $search . '%';
    $stmt->execute([$like, $like, $like]);
    $customers = $stmt->fetchAll();
} else {
    $customers = $pdo->query('SELECT * FROM customers ORDER BY created_at DESC')->fetchAll();
}

$pageTitle = 'Customers';
require __DIR__ . '/includes/header.php';
?>
<div class="page-actions">
    <form class="search-box" method="get" action="<?= e(url('customers.php')) ?>">
        <input type="text" name="q" placeholder="Search name, phone, email…" value="<?= e($search) ?>">
        <button class="btn btn-light" type="submit">Search</button>
    </form>
    <a class="btn" href="<?= e(url('customers.php?action=create')) ?>">+ Add Customer</a>
</div>

<div class="card">
    <div class="table-wrap">
        <table class="data">
            <thead><tr><th>Name</th><th>Phone</th><th>Email</th><th>Gender</th><th>Address</th><th>Actions</th></tr></thead>
            <tbody>
            <?php if (!$customers): ?>
                <tr><td colspan="6" class="empty">No customers found.</td></tr>
            <?php else: foreach ($customers as $c): ?>
                <tr>
                    <td><?= e($c['name']) ?></td>
                    <td><?= e($c['phone']) ?: '—' ?></td>
                    <td><?= e($c['email']) ?: '—' ?></td>
                    <td><?= e(ucfirst($c['gender'])) ?></td>
                    <td><?= e($c['address']) ?: '—' ?></td>
                    <td class="actions">
                        <a class="btn btn-sm btn-outline" href="<?= e(url('measurements.php?customer_id=' . $c['id'])) ?>">Measurements</a>
                        <a class="btn btn-sm btn-light" href="<?= e(url('customers.php?action=edit&id=' . $c['id'])) ?>">Edit</a>
                        <form method="post" action="<?= e(url('customers.php?action=delete&id=' . $c['id'])) ?>" data-confirm="Delete this customer and all related records?">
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
