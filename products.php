<?php
// Product Management. Everyone can view and search; Managers add, edit, and deactivate.
require __DIR__ . '/includes/auth.php';
$me = require_role('Inventory Staff');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_role('Manager');
    $id = (int) post('product_id');
    if (post('action') === 'toggle') {
        q("UPDATE products SET status = IF(status = 'Active', 'Inactive', 'Active') WHERE product_id = ?", [$id]);
        flash('Product status changed.');
        redirect('products.php');
    }
    $sku = post('sku');
    $supplier = post('supplier_id') === '' ? null : (int) post('supplier_id');
    $data = [$sku, post('product_name'), (int) post('category_id'), $supplier, post('unit') ?: 'pc',
             (float) post('unit_cost'), (float) post('unit_price'), max(0, (int) post('reorder_level'))];
    if ($sku === '' || $data[1] === '' || !$data[2]) {
        flash('SKU, product name, and category are required.', 'error');
    } elseif (val('SELECT COUNT(*) FROM products WHERE sku = ? AND product_id <> ?', [$sku, $id])) {
        flash('That SKU is already used by another product.', 'error');
    } elseif ($data[5] < 0 || $data[6] < 0) {
        flash('Cost and price cannot be negative.', 'error');
    } elseif ($id) {
        q('UPDATE products SET sku = ?, product_name = ?, category_id = ?, supplier_id = ?, unit = ?, unit_cost = ?, unit_price = ?, reorder_level = ? WHERE product_id = ?', array_merge($data, [$id]));
        flash('Product updated.');
    } else {
        $stock = max(0, (int) post('stock_on_hand'));
        db()->beginTransaction();
        q('INSERT INTO products (sku, product_name, category_id, supplier_id, unit, unit_cost, unit_price, reorder_level, stock_on_hand) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)', array_merge($data, [$stock]));
        q("INSERT INTO stock_movements (product_id, movement_type, quantity, remarks, user_id) VALUES (?, 'Initial', ?, 'Opening stock', ?)",
            [db()->lastInsertId(), $stock, $me['user_id']]);
        db()->commit();
        flash('Product added.');
    }
    redirect('products.php');
}

$search = trim($_GET['q'] ?? '');
$cat = (int) ($_GET['category'] ?? 0);
$products = rows('SELECT p.*, c.category_name, s.supplier_name FROM products p
                  JOIN categories c ON c.category_id = p.category_id
                  LEFT JOIN suppliers s ON s.supplier_id = p.supplier_id
                  WHERE (p.sku LIKE ? OR p.product_name LIKE ?) AND (? = 0 OR p.category_id = ?)
                  ORDER BY p.status, p.product_name', ["%$search%", "%$search%", $cat, $cat]);
$categories = rows('SELECT * FROM categories ORDER BY category_name');
$suppliers = rows("SELECT * FROM suppliers WHERE status = 'Active' ORDER BY supplier_name");
$edit = isset($_GET['edit']) ? row('SELECT * FROM products WHERE product_id = ?', [(int) $_GET['edit']]) : null;
$manager = has_role('Manager');

$title = 'Products';
require __DIR__ . '/includes/header.php';
?>
<div class="grid gap-4 <?= $manager ? 'xl:grid-cols-4' : '' ?>">
  <div class="card overflow-x-auto xl:col-span-3">
    <form class="no-print mb-3 flex flex-wrap gap-2">
      <input class="input max-w-xs" name="q" value="<?= e($search) ?>" placeholder="Search SKU or name">
      <select class="input max-w-xs" name="category">
        <option value="0">All categories</option>
        <?php foreach ($categories as $c): ?><option value="<?= $c['category_id'] ?>" <?= selected($c['category_id'], $cat) ?>><?= e($c['category_name']) ?></option><?php endforeach; ?>
      </select>
      <button class="btn btn-light">Search</button>
    </form>
    <table class="table">
      <tr><th>SKU</th><th>Product</th><th>Category</th><th>Supplier</th><th class="text-right">Cost</th><th class="text-right">Price</th><th class="text-right">On hand</th><th class="text-right">Reorder</th><th>Status</th><?= $manager ? '<th></th>' : '' ?></tr>
      <?php foreach ($products as $p): ?>
      <tr>
        <td class="font-mono text-xs"><?= e($p['sku']) ?></td>
        <td><?= e($p['product_name']) ?></td>
        <td><?= e($p['category_name']) ?></td>
        <td><?= e($p['supplier_name'] ?? '—') ?></td>
        <td class="text-right"><?= money($p['unit_cost']) ?></td>
        <td class="text-right"><?= money($p['unit_price']) ?></td>
        <td class="text-right <?= $p['stock_on_hand'] <= $p['reorder_level'] ? 'font-semibold text-red-700' : '' ?>"><?= (int) $p['stock_on_hand'] ?> <?= e($p['unit']) ?></td>
        <td class="text-right"><?= (int) $p['reorder_level'] ?></td>
        <td><?= badge($p['status']) ?></td>
        <?php if ($manager): ?>
        <td class="whitespace-nowrap">
          <a class="btn btn-light btn-sm" href="?edit=<?= $p['product_id'] ?>">Edit</a>
          <form method="post" class="inline">
            <?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="product_id" value="<?= $p['product_id'] ?>">
            <button class="btn btn-light btn-sm"><?= $p['status'] === 'Active' ? 'Deactivate' : 'Activate' ?></button>
          </form>
        </td>
        <?php endif; ?>
      </tr>
      <?php endforeach; ?>
      <?php if (!$products): ?><tr><td colspan="10" class="text-center text-slate-500">No products found.</td></tr><?php endif; ?>
    </table>
  </div>
  <?php if ($manager): ?>
  <form method="post" class="card self-start">
    <?= csrf_field() ?>
    <input type="hidden" name="product_id" value="<?= e($edit['product_id'] ?? 0) ?>">
    <h2 class="mb-3 font-semibold"><?= $edit ? 'Edit product' : 'Add product' ?></h2>
    <label class="label">SKU</label>
    <input class="input mb-3" name="sku" value="<?= e($edit['sku'] ?? '') ?>" required>
    <label class="label">Product name</label>
    <input class="input mb-3" name="product_name" value="<?= e($edit['product_name'] ?? '') ?>" required>
    <label class="label">Category</label>
    <select class="input mb-3" name="category_id" required>
      <?php foreach ($categories as $c): ?><option value="<?= $c['category_id'] ?>" <?= selected($c['category_id'], $edit['category_id'] ?? '') ?>><?= e($c['category_name']) ?></option><?php endforeach; ?>
    </select>
    <label class="label">Supplier</label>
    <select class="input mb-3" name="supplier_id">
      <option value="">None</option>
      <?php foreach ($suppliers as $s): ?><option value="<?= $s['supplier_id'] ?>" <?= selected($s['supplier_id'], $edit['supplier_id'] ?? '') ?>><?= e($s['supplier_name']) ?></option><?php endforeach; ?>
    </select>
    <div class="grid grid-cols-2 gap-2">
      <div><label class="label">Unit</label><input class="input mb-3" name="unit" value="<?= e($edit['unit'] ?? 'pc') ?>"></div>
      <div><label class="label">Reorder level</label><input class="input mb-3" type="number" min="0" name="reorder_level" value="<?= e($edit['reorder_level'] ?? 0) ?>"></div>
      <div><label class="label">Unit cost</label><input class="input mb-3" type="number" step="0.01" min="0" name="unit_cost" value="<?= e($edit['unit_cost'] ?? '') ?>" required></div>
      <div><label class="label">Unit price</label><input class="input mb-3" type="number" step="0.01" min="0" name="unit_price" value="<?= e($edit['unit_price'] ?? '') ?>" required></div>
    </div>
    <?php if (!$edit): ?>
    <label class="label">Opening stock</label>
    <input class="input mb-3" type="number" min="0" name="stock_on_hand" value="0">
    <?php else: ?>
    <p class="mb-3 text-xs text-slate-500">Change stock on the Inventory page so every change is recorded.</p>
    <?php endif; ?>
    <button class="btn"><?= $edit ? 'Save changes' : 'Add product' ?></button>
    <?php if ($edit): ?><a class="btn btn-light" href="products.php">Cancel</a><?php endif; ?>
  </form>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
