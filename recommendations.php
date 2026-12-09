<?php
// Replenishment Recommendation (Manager): risk level and suggested order per product.
// The Manager picks rows and creates Draft POs (one per supplier). The system never orders by itself.
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/replenish.php';
$me = require_role('Manager');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $picked = array_map('intval', (array) post('pick', []));
    $by_supplier = [];
    foreach (replenishment_rows() as $r) {
        if (in_array((int) $r['product_id'], $picked, true) && $r['supplier_id'] && $r['suggested'] > 0) {
            $by_supplier[$r['supplier_id']][] = [(int) $r['product_id'], $r['suggested'], (float) $r['unit_cost']];
        }
    }
    if (!$by_supplier) {
        flash('Select at least one product that has a supplier and a suggested quantity.', 'error');
        redirect('recommendations.php');
    }
    db()->beginTransaction();
    foreach ($by_supplier as $supplier_id => $items) {
        create_po((int) $supplier_id, $items, $me['user_id'], null, 'From replenishment recommendations');
    }
    db()->commit();
    flash(count($by_supplier) . ' Draft purchase order(s) created. Review and submit them for approval.');
    redirect('purchase_orders.php?status=Draft');
}

$recs = replenishment_rows();

$title = 'Replenishment Recommendations';
require __DIR__ . '/includes/header.php';
?>
<?php if (!$recs): ?>
  <div class="card max-w-xl">No forecast yet. <a class="underline" href="forecast.php">Generate the sales forecast</a> first.</div>
<?php else: ?>
<form method="post" class="card overflow-x-auto">
  <?= csrf_field() ?>
  <div class="no-print mb-3 flex flex-wrap items-center gap-2 text-sm text-slate-600">
    <span>High: on hand at or below safety stock. Medium: on hand plus on order at or below the reorder point.</span>
    <button class="btn ml-auto">Create Draft PO from selected</button>
  </div>
  <table class="table">
    <tr><th class="no-print"></th><th>Product</th><th>Supplier</th><th class="text-right">On hand</th><th class="text-right">On order</th><th class="text-right">Avg daily (forecast)</th><th class="text-right">Lead time</th><th class="text-right">Safety stock</th><th class="text-right">Reorder point</th><th class="text-right">Suggested</th><th>Risk</th></tr>
    <?php foreach ($recs as $r): ?>
    <tr>
      <td class="no-print"><input type="checkbox" name="pick[]" value="<?= $r['product_id'] ?>" <?= $r['risk'] !== 'Low' && $r['suggested'] > 0 && $r['supplier_id'] ? 'checked' : '' ?> <?= $r['supplier_id'] && $r['suggested'] > 0 ? '' : 'disabled' ?>></td>
      <td><span class="font-mono text-xs"><?= e($r['sku']) ?></span> <?= e($r['product_name']) ?></td>
      <td><?= e($r['supplier_name'] ?? 'No supplier') ?></td>
      <td class="text-right"><?= (int) $r['stock_on_hand'] ?></td>
      <td class="text-right"><?= (int) $r['on_order'] ?></td>
      <td class="text-right"><?= number_format($r['avg_daily'], 2) ?></td>
      <td class="text-right"><?= (int) $r['lead_time'] ?> d</td>
      <td class="text-right"><?= number_format($r['safety_stock'], 1) ?></td>
      <td class="text-right"><?= number_format($r['reorder_point'], 1) ?></td>
      <td class="text-right font-semibold"><?= (int) $r['suggested'] ?></td>
      <td><?= badge($r['risk']) ?></td>
    </tr>
    <?php endforeach; ?>
  </table>
</form>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
