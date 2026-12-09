<?php
// Supplier Management (Manager).
require __DIR__ . '/includes/auth.php';
require_role('Manager');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) post('supplier_id');
    if (post('action') === 'toggle') {
        q("UPDATE suppliers SET status = IF(status = 'Active', 'Inactive', 'Active') WHERE supplier_id = ?", [$id]);
        flash('Supplier status changed.');
    } else {
        $data = [post('supplier_name'), post('contact_person'), post('phone'), post('email'), post('address'), max(1, (int) post('lead_time_days'))];
        if ($data[0] === '') {
            flash('The supplier name is required.', 'error');
        } elseif ($data[3] !== '' && !filter_var($data[3], FILTER_VALIDATE_EMAIL)) {
            flash('The email address is not valid.', 'error');
        } elseif ($id) {
            q('UPDATE suppliers SET supplier_name = ?, contact_person = ?, phone = ?, email = ?, address = ?, lead_time_days = ? WHERE supplier_id = ?', array_merge($data, [$id]));
            flash('Supplier updated.');
        } else {
            q('INSERT INTO suppliers (supplier_name, contact_person, phone, email, address, lead_time_days) VALUES (?, ?, ?, ?, ?, ?)', $data);
            flash('Supplier added.');
        }
    }
    redirect('suppliers.php');
}

$edit = isset($_GET['edit']) ? row('SELECT * FROM suppliers WHERE supplier_id = ?', [(int) $_GET['edit']]) : null;
$suppliers = rows('SELECT * FROM suppliers ORDER BY status, supplier_name');

$title = 'Suppliers';
require __DIR__ . '/includes/header.php';
?>
<div class="grid gap-4 lg:grid-cols-3">
  <div class="card overflow-x-auto lg:col-span-2">
    <table class="table">
      <tr><th>Supplier</th><th>Contact</th><th>Lead time</th><th>Status</th><th></th></tr>
      <?php foreach ($suppliers as $s): ?>
      <tr>
        <td><div class="font-medium"><?= e($s['supplier_name']) ?></div><div class="text-xs text-slate-500"><?= e($s['address']) ?></div></td>
        <td><?= e($s['contact_person']) ?><div class="text-xs text-slate-500"><?= e($s['phone']) ?> <?= e($s['email']) ?></div></td>
        <td><?= (int) $s['lead_time_days'] ?> days</td>
        <td><?= badge($s['status']) ?></td>
        <td class="whitespace-nowrap">
          <a class="btn btn-light btn-sm" href="?edit=<?= $s['supplier_id'] ?>">Edit</a>
          <form method="post" class="inline">
            <?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="supplier_id" value="<?= $s['supplier_id'] ?>">
            <button class="btn btn-light btn-sm"><?= $s['status'] === 'Active' ? 'Deactivate' : 'Activate' ?></button>
          </form>
        </td>
      </tr>
      <?php endforeach; ?>
    </table>
  </div>
  <form method="post" class="card self-start">
    <?= csrf_field() ?>
    <input type="hidden" name="supplier_id" value="<?= e($edit['supplier_id'] ?? 0) ?>">
    <h2 class="mb-3 font-semibold"><?= $edit ? 'Edit supplier' : 'Add supplier' ?></h2>
    <label class="label">Supplier name</label>
    <input class="input mb-3" name="supplier_name" value="<?= e($edit['supplier_name'] ?? '') ?>" required>
    <label class="label">Contact person</label>
    <input class="input mb-3" name="contact_person" value="<?= e($edit['contact_person'] ?? '') ?>">
    <label class="label">Phone</label>
    <input class="input mb-3" name="phone" value="<?= e($edit['phone'] ?? '') ?>">
    <label class="label">Email</label>
    <input class="input mb-3" type="email" name="email" value="<?= e($edit['email'] ?? '') ?>">
    <label class="label">Address</label>
    <input class="input mb-3" name="address" value="<?= e($edit['address'] ?? '') ?>">
    <label class="label">Lead time (days)</label>
    <input class="input mb-4" type="number" min="1" name="lead_time_days" value="<?= e($edit['lead_time_days'] ?? 7) ?>" required>
    <button class="btn"><?= $edit ? 'Save changes' : 'Add supplier' ?></button>
    <?php if ($edit): ?><a class="btn btn-light" href="suppliers.php">Cancel</a><?php endif; ?>
  </form>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
