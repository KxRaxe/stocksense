<?php
// Purchase Order Management: list POs and create new Draft POs.
// Inventory Staff can view the list to find deliveries to receive; Managers create POs.
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/po.php';
$me = require_role('Inventory Staff');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_role('Manager');
    $items = [];
    $costs = rows('SELECT product_id, unit_cost FROM products');
    $costs = array_column($costs, 'unit_cost', 'product_id');
    foreach ((array) post('product_id', []) as $k => $pid) {
        $qty = (int) ($_POST['qty'][$k] ?? 0);
        if (!$pid || $qty < 1 || !isset($costs[$pid])) {
            continue; // skip blank rows
        }
        $cost = ($_POST['unit_cost'][$k] ?? '') === '' ? (float) $costs[$pid] : (float) $_POST['unit_cost'][$k];
        $items[] = [(int) $pid, $qty, $cost];
    }
    try {
        if (!val("SELECT COUNT(*) FROM suppliers WHERE supplier_id = ? AND status = 'Active'", [(int) post('supplier_id')])) {
            throw new RuntimeException('Choose an active supplier.');
        }
        db()->beginTransaction();
        $po_id = create_po((int) post('supplier_id'), $items, $me['user_id'], post('expected_date') ?: null, post('remarks'));
        db()->commit();
        flash('Draft purchase order created.');
        redirect("po_view.php?id=$po_id");
    } catch (RuntimeException $ex) {
        if (db()->inTransaction()) {
            db()->rollBack();
        }
        flash($ex->getMessage(), 'error');
        redirect('purchase_orders.php?new=1');
    }
}

$status = $_GET['status'] ?? '';
$pos = rows('SELECT po.*, s.supplier_name, u.full_name FROM purchase_orders po
             JOIN suppliers s ON s.supplier_id = po.supplier_id JOIN users u ON u.user_id = po.created_by
             WHERE (? = "" OR po.status = ?) ORDER BY po.po_id DESC', [$status, $status]);
$manager = has_role('Manager');
$new = $manager && isset($_GET['new']);
if ($new) {
    $suppliers = rows("SELECT * FROM suppliers WHERE status = 'Active' ORDER BY supplier_name");
    $products = rows("SELECT p.*, s.supplier_name FROM products p LEFT JOIN suppliers s ON s.supplier_id = p.supplier_id
                      WHERE p.status = 'Active' ORDER BY s.supplier_name, p.product_name");
}

$title = 'Purchase Orders';
require __DIR__ . '/includes/header.php';
?>
<?php if ($new): ?>
<form method="post" class="card mb-4">
  <?= csrf_field() ?>
  <h2 class="mb-3 font-semibold">New purchase order (saved as Draft)</h2>
  <div class="grid gap-3 md:grid-cols-3">
    <div><label class="label">Supplier</label>
      <select class="input" name="supplier_id" required>
        <?php foreach ($suppliers as $s): ?><option value="<?= $s['supplier_id'] ?>"><?= e($s['supplier_name']) ?></option><?php endforeach; ?>
      </select></div>
    <div><label class="label">Expected delivery</label><input class="input" type="date" name="expected_date"></div>
    <div><label class="label">Remarks</label><input class="input" name="remarks"></div>
  </div>
  <table class="table mt-4">
    <thead><tr><th>Product</th><th class="w-32">Quantity</th><th class="w-40">Unit cost (blank = product cost)</th></tr></thead>
    <tbody id="po-items">
      <tr>
        <td><select class="input" name="product_id[]"><option value="">Choose a product</option>
          <?php foreach ($products as $p): ?><option value="<?= $p['product_id'] ?>"><?= e(($p['supplier_name'] ?? 'No supplier') . ' · ' . $p['sku'] . ' · ' . $p['product_name']) ?> (<?= money($p['unit_cost']) ?>)</option><?php endforeach; ?>
        </select></td>
        <td><input class="input" type="number" min="1" name="qty[]"></td>
        <td><input class="input" type="number" min="0" step="0.01" name="unit_cost[]"></td>
      </tr>
    </tbody>
  </table>
  <div class="mt-3 flex gap-2">
    <button type="button" class="btn btn-light" data-add-row="#po-items">Add item</button>
    <button class="btn">Save as Draft</button>
    <a class="btn btn-light" href="purchase_orders.php">Cancel</a>
  </div>
</form>
<?php endif; ?>

<div class="card overflow-x-auto">
  <div class="no-print mb-3 flex flex-wrap items-center gap-2">
    <form class="flex gap-2">
      <select class="input" name="status" onchange="this.form.submit()">
        <option value="">All statuses</option>
        <?php foreach (PO_STATUSES as $st): ?><option <?= selected($st, $status) ?>><?= e($st) ?></option><?php endforeach; ?>
      </select>
    </form>
    <?php if ($manager && !$new): ?><a class="btn ml-auto" href="?new=1">New purchase order</a><?php endif; ?>
  </div>
  <table class="table">
    <tr><th>PO number</th><th>Supplier</th><th>Order date</th><th>Expected</th><th class="text-right">Total</th><th>Status</th><th>Created by</th><th></th></tr>
    <?php foreach ($pos as $po): ?>
    <tr>
      <td class="font-mono text-xs"><?= e($po['po_number']) ?></td>
      <td><?= e($po['supplier_name']) ?></td>
      <td><?= e($po['order_date']) ?></td>
      <td><?= e($po['expected_date'] ?? '—') ?></td>
      <td class="text-right"><?= money($po['total_amount']) ?></td>
      <td><?= badge($po['status']) ?></td>
      <td><?= e($po['full_name']) ?></td>
      <td><a class="btn btn-light btn-sm" href="po_view.php?id=<?= $po['po_id'] ?>">Open</a></td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$pos): ?><tr><td colspan="8" class="text-center text-slate-500">No purchase orders.</td></tr><?php endif; ?>
  </table>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
