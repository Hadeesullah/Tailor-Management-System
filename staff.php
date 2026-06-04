<?php
require_once __DIR__ . '/includes/auth.php';
require_login();
$pdo = db();

$action = $_GET['action'] ?? 'list';
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $data = [
        'name'      => post('name'),
        'phone'     => post('phone'),
        'specialty' => post('specialty'),
        'salary'    => (float) post('salary', '0'),
        'status'    => in_array(post('status'), ['active','inactive'], true) ? post('status') : 'active',
    ];
    $errors = [];
    if ($data['name'] === '') { $errors[] = 'Name is required.'; }

    if (!$errors) {
        if ($id > 0) {
            $stmt = $pdo->prepare('UPDATE staff SET name=?, phone=?, specialty=?, salary=?, status=? WHERE id=?');
            $stmt->execute([$data['name'], $data['phone'], $data['specialty'], $data['salary'], $data['status'], $id]);
            set_flash('success', 'Staff member updated.');
        } else {
            $stmt = $pdo->prepare('INSERT INTO staff (name, phone, specialty, salary, status) VALUES (?,?,?,?,?)');
            $stmt->execute([$data['name'], $data['phone'], $data['specialty'], $data['salary'], $data['status']]);
            set_flash('success', 'Staff member added.');
        }
        redirect('staff.php');
    }
    foreach ($errors as $err) { set_flash('error', $err); }
}

if ($action === 'delete' && $id > 0) {
    verify_csrf();
    $stmt = $pdo->prepare('DELETE FROM staff WHERE id=?');
    $stmt->execute([$id]);
    set_flash('success', 'Staff member deleted.');
    redirect('staff.php');
}

if ($action === 'create' || $action === 'edit') {
    $staff = ['name'=>'','phone'=>'','specialty'=>'','salary'=>'','status'=>'active'];
    if ($action === 'edit' && $id > 0) {
        $stmt = $pdo->prepare('SELECT * FROM staff WHERE id=?');
        $stmt->execute([$id]);
        $staff = $stmt->fetch();
        if (!$staff) { set_flash('error', 'Staff member not found.'); redirect('staff.php'); }
    }
    $pageTitle = $action === 'edit' ? 'Edit Staff' : 'Add Staff';
    require __DIR__ . '/includes/header.php';
    ?>
    <div class="card">
        <div class="card-header"><h2><?= e($pageTitle) ?></h2><a class="btn btn-sm btn-light" href="<?= e(url('staff.php')) ?>">Back</a></div>
        <div class="card-body">
            <form method="post" action="<?= e(url('staff.php?action=' . $action . ($id ? '&id=' . $id : ''))) ?>">
                <?= csrf_field() ?>
                <div class="form-grid">
                    <div class="form-group"><label>Name *</label><input name="name" value="<?= e($staff['name']) ?>" required></div>
                    <div class="form-group"><label>Phone</label><input name="phone" value="<?= e($staff['phone']) ?>"></div>
                    <div class="form-group"><label>Specialty</label><input name="specialty" value="<?= e($staff['specialty']) ?>" placeholder="e.g. Suits, Shirts"></div>
                    <div class="form-group"><label>Salary (<?= e(CURRENCY) ?>)</label><input type="number" step="0.01" name="salary" value="<?= e((string) $staff['salary']) ?>"></div>
                    <div class="form-group"><label>Status</label>
                        <select name="status">
                            <?php foreach (['active','inactive'] as $s): ?>
                                <option value="<?= $s ?>" <?= $staff['status']===$s?'selected':'' ?>><?= ucfirst($s) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-actions">
                    <button class="btn" type="submit">Save Staff</button>
                    <a class="btn btn-light" href="<?= e(url('staff.php')) ?>">Cancel</a>
                </div>
            </form>
        </div>
    </div>
    <?php
    require __DIR__ . '/includes/footer.php';
    return;
}

$staffList = $pdo->query('SELECT * FROM staff ORDER BY created_at DESC')->fetchAll();
$pageTitle = 'Staff / Tailors';
require __DIR__ . '/includes/header.php';
?>
<div class="page-actions">
    <span class="muted"><?= count($staffList) ?> staff member(s)</span>
    <a class="btn" href="<?= e(url('staff.php?action=create')) ?>">+ Add Staff</a>
</div>
<div class="card">
    <div class="table-wrap">
        <table class="data">
            <thead><tr><th>Name</th><th>Phone</th><th>Specialty</th><th>Salary</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            <?php if (!$staffList): ?>
                <tr><td colspan="6" class="empty">No staff yet.</td></tr>
            <?php else: foreach ($staffList as $s): ?>
                <tr>
                    <td><?= e($s['name']) ?></td>
                    <td><?= e($s['phone']) ?: '—' ?></td>
                    <td><?= e($s['specialty']) ?: '—' ?></td>
                    <td><?= money($s['salary']) ?></td>
                    <td><span class="badge badge-<?= e($s['status']) ?>"><?= e(ucfirst($s['status'])) ?></span></td>
                    <td class="actions">
                        <a class="btn btn-sm btn-light" href="<?= e(url('staff.php?action=edit&id=' . $s['id'])) ?>">Edit</a>
                        <form method="post" action="<?= e(url('staff.php?action=delete&id=' . $s['id'])) ?>" data-confirm="Delete this staff member?">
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
