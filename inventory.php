<?php
// Inventory Management: stock levels, manual adjustments, and the stock movement log.
require __DIR__ . '/includes/auth.php';
$me = require_role('Inventory Staff');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) post('product_id');
    $qty = (int) post('quantity');
    $p = row('SELECT * FROM products WHERE product_id = ?', [$id]);
    if (!$p || $qty === 0) {
        flash('Choose a product and enter a quantity other than zero.', 'error');
    } elseif (post('remarks') === '') {
        flash('Give a reason for the adjustment.', 'error');
    } elseif ($p['stock_on_hand'] + $qty < 0) {
        flash('Stock cannot go below zero. Only ' . $p['stock_on_hand'] . ' on hand.', 'error');
    } else {
        db()->beginTransaction();
        q('UPDATE products SET stock_on_hand = stock_on_hand + ? WHERE product_id = ?', [$qty, $id]);
        q("INSERT INTO stock_movements (product_id, movement_type, quantity, remarks, user_id) VALUES (?, 'Adjustment', ?, ?, ?)",
            [$id, $qty, post('remarks'), $me['user_id']]);
        db()->commit();
        flash('Stock adjusted.');
    }
    redirect('inventory.php');
}

$products = rows("SELECT product_id, sku, product_name, stock_on_hand, reorder_level, unit FROM products WHERE status = 'Active' ORDER BY product_name");
$movements = rows('SELECT m.*, p.sku, p.product_name, u.full_name FROM stock_movements m
                   JOIN products p ON p.product_id = m.product_id JOIN users u ON u.user_id = m.user_id
                   ORDER BY m.movement_id DESC LIMIT 50');

$title = 'Inventory';
require __DIR__ . '/includes/header.php';
?>
<div class="grid gap-4 lg:grid-cols-3">
  <form method="post" class="card self-start">
    <?= csrf_field() ?>
    <h2 class="mb-3 font-semibold">Adjust stock</h2>
    <label class="label">Product</label>
    <select class="input mb-3" name="product_id" required>
      <?php foreach ($products as $p): ?><option value="<?= $p['product_id'] ?>"><?= e($p['sku'] . ' · ' . $p['product_name']) ?> (<?= (int) $p['stock_on_hand'] ?>)</option><?php endforeach; ?>
    </select>
    <label class="label">Quantity (use a minus sign to remove stock)</label>
    <input class="input mb-3" type="number" name="quantity" required>
    <label class="label">Reason</label>
    <input class="input mb-4" name="remarks" placeholder="e.g. physical count, damaged, expired" required>
    <button class="btn">Save adjustment</button>
  </form>
  <div class="card overflow-x-auto lg:col-span-2">
    <h2 class="mb-3 font-semibold">Stock levels</h2>
    <table class="table">
      <tr><th>SKU</th><th>Product</th><th class="text-right">On hand</th><th class="text-right">Reorder level</th><th></th></tr>
      <?php foreach ($products as $p): ?>
      <tr>
        <td class="font-mono text-xs"><?= e($p['sku']) ?></td>
        <td><?= e($p['product_name']) ?></td>
        <td class="text-right"><?= (int) $p['stock_on_hand'] ?> <?= e($p['unit']) ?></td>
        <td class="text-right"><?= (int) $p['reorder_level'] ?></td>
        <td><?= $p['stock_on_hand'] <= $p['reorder_level'] ? badge('High') . ' <span class="text-xs text-slate-500">Low stock</span>' : '' ?></td>
      </tr>
      <?php endforeach; ?>
    </table>
  </div>
  <div class="card overflow-x-auto lg:col-span-3">
    <h2 class="mb-3 font-semibold">Latest stock movements</h2>
    <table class="table">
      <tr><th>Date</th><th>Product</th><th>Type</th><th class="text-right">Qty</th><th>Reference</th><th>Remarks</th><th>By</th></tr>
      <?php foreach ($movements as $m): ?>
      <tr>
        <td class="whitespace-nowrap"><?= e(date('M j, Y g:i A', strtotime($m['created_at']))) ?></td>
        <td><?= e($m['sku'] . ' · ' . $m['product_name']) ?></td>
        <td><?= e($m['movement_type']) ?></td>
        <td class="text-right <?= $m['quantity'] < 0 ? 'text-red-700' : 'text-green-700' ?>"><?= $m['quantity'] > 0 ? '+' : '' ?><?= (int) $m['quantity'] ?></td>
        <td><?= e($m['reference_no']) ?></td>
        <td><?= e($m['remarks']) ?></td>
        <td><?= e($m['full_name']) ?></td>
      </tr>
      <?php endforeach; ?>
    </table>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
