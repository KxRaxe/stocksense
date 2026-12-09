<?php
// Sales Management: record a sale. A manual sale deducts stock and logs a stock movement.
require __DIR__ . '/includes/auth.php';
$me = require_role('Inventory Staff');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) post('product_id');
    $qty = (int) post('quantity');
    $date = post('sale_date');
    $p = row("SELECT * FROM products WHERE product_id = ? AND status = 'Active'", [$id]);
    if (!$p || $qty <= 0) {
        flash('Choose a product and enter a quantity of at least 1.', 'error');
    } elseif (!strtotime($date) || $date > date('Y-m-d')) {
        flash('Enter a valid sale date that is not in the future.', 'error');
    } elseif ($qty > $p['stock_on_hand']) {
        flash("Insufficient stock: only {$p['stock_on_hand']} {$p['unit']} of {$p['product_name']} on hand.", 'error');
    } else {
        db()->beginTransaction();
        q("INSERT INTO sales (product_id, quantity, unit_price, total_amount, sale_date, source, recorded_by) VALUES (?, ?, ?, ?, ?, 'Manual', ?)",
            [$id, $qty, $p['unit_price'], $qty * $p['unit_price'], $date, $me['user_id']]);
        $ref = 'SALE-' . db()->lastInsertId();
        q('UPDATE products SET stock_on_hand = stock_on_hand - ? WHERE product_id = ?', [$qty, $id]);
        q("INSERT INTO stock_movements (product_id, movement_type, quantity, reference_no, user_id) VALUES (?, 'Sale', ?, ?, ?)",
            [$id, -$qty, $ref, $me['user_id']]);
        db()->commit();
        flash("Sale recorded ($ref).");
    }
    redirect('sales.php');
}

$products = rows("SELECT * FROM products WHERE status = 'Active' ORDER BY product_name");
$sales = rows('SELECT s.*, p.sku, p.product_name, u.full_name FROM sales s
               JOIN products p ON p.product_id = s.product_id JOIN users u ON u.user_id = s.recorded_by
               ORDER BY s.sale_date DESC, s.sale_id DESC LIMIT 50');

$title = 'Sales';
require __DIR__ . '/includes/header.php';
?>
<div class="grid gap-4 lg:grid-cols-3">
  <form method="post" class="card self-start">
    <?= csrf_field() ?>
    <h2 class="mb-3 font-semibold">Record a sale</h2>
    <label class="label">Product</label>
    <select class="input mb-3" name="product_id" required>
      <?php foreach ($products as $p): ?><option value="<?= $p['product_id'] ?>"><?= e($p['sku'] . ' · ' . $p['product_name']) ?> (<?= (int) $p['stock_on_hand'] ?> on hand, <?= money($p['unit_price']) ?>)</option><?php endforeach; ?>
    </select>
    <label class="label">Quantity</label>
    <input class="input mb-3" type="number" min="1" name="quantity" required>
    <label class="label">Sale date</label>
    <input class="input mb-4" type="date" name="sale_date" value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>" required>
    <button class="btn">Record sale</button>
    <p class="mt-3 text-xs text-slate-500">To load past sales from a spreadsheet, use <a class="underline" href="sales_import.php">Import Sales</a>.</p>
  </form>
  <div class="card overflow-x-auto lg:col-span-2">
    <h2 class="mb-3 font-semibold">Latest sales</h2>
    <table class="table">
      <tr><th>Date</th><th>Product</th><th class="text-right">Qty</th><th class="text-right">Total</th><th>Source</th><th>By</th></tr>
      <?php foreach ($sales as $s): ?>
      <tr>
        <td class="whitespace-nowrap"><?= e($s['sale_date']) ?></td>
        <td><?= e($s['sku'] . ' · ' . $s['product_name']) ?></td>
        <td class="text-right"><?= (int) $s['quantity'] ?></td>
        <td class="text-right"><?= money($s['total_amount']) ?></td>
        <td><?= e($s['source']) ?></td>
        <td><?= e($s['full_name']) ?></td>
      </tr>
      <?php endforeach; ?>
    </table>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
