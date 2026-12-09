<?php
// Reports: Inventory (everyone), Sales and Purchasing (Manager). Printed from the browser.
require __DIR__ . '/includes/auth.php';
require_role('Inventory Staff');

$manager = has_role('Manager');
$type = $_GET['type'] ?? 'inventory';
if ($type !== 'inventory') {
    require_role('Manager');
}
$from = $_GET['from'] ?? date('Y-m-01');
$to = $_GET['to'] ?? date('Y-m-d');
if (!strtotime($from) || !strtotime($to)) {
    [$from, $to] = [date('Y-m-01'), date('Y-m-d')];
}

if ($type === 'sales') {
    $data = rows('SELECT p.sku, p.product_name, c.category_name, SUM(s.quantity) AS qty, SUM(s.total_amount) AS amount
                  FROM sales s JOIN products p ON p.product_id = s.product_id JOIN categories c ON c.category_id = p.category_id
                  WHERE s.sale_date BETWEEN ? AND ? GROUP BY p.product_id ORDER BY amount DESC', [$from, $to]);
} elseif ($type === 'purchasing') {
    $data = rows('SELECT po.po_number, po.order_date, po.status, po.total_amount, s.supplier_name, si.invoice_amount, si.is_compliant
                  FROM purchase_orders po JOIN suppliers s ON s.supplier_id = po.supplier_id
                  LEFT JOIN supplier_invoices si ON si.po_id = po.po_id
                  WHERE po.order_date BETWEEN ? AND ? ORDER BY po.order_date, po.po_id', [$from, $to]);
} else {
    $type = 'inventory';
    $data = rows("SELECT p.sku, p.product_name, c.category_name, p.unit, p.stock_on_hand, p.reorder_level, p.unit_cost
                  FROM products p JOIN categories c ON c.category_id = p.category_id
                  WHERE p.status = 'Active' ORDER BY c.category_name, p.product_name");
}
$names = ['inventory' => 'Inventory Report', 'sales' => 'Sales Report', 'purchasing' => 'Purchasing Report'];

$title = 'Reports';
require __DIR__ . '/includes/header.php';
?>
<div class="no-print mb-4 flex flex-wrap items-end gap-2">
  <?php foreach ($names as $key => $name): if ($key !== 'inventory' && !$manager) continue; ?>
    <a class="btn <?= $type === $key ? '' : 'btn-light' ?>" href="?type=<?= $key ?>"><?= e($name) ?></a>
  <?php endforeach; ?>
  <?php if ($type !== 'inventory'): ?>
  <form class="ml-4 flex items-end gap-2">
    <input type="hidden" name="type" value="<?= e($type) ?>">
    <div><label class="label">From</label><input class="input" type="date" name="from" value="<?= e($from) ?>"></div>
    <div><label class="label">To</label><input class="input" type="date" name="to" value="<?= e($to) ?>"></div>
    <button class="btn btn-light">Apply</button>
  </form>
  <?php endif; ?>
  <button type="button" class="btn btn-light ml-auto" onclick="window.print()">Print Report</button>
</div>

<div class="card overflow-x-auto">
  <div class="mb-4">
    <h2 class="text-lg font-semibold"><?= e(config('app_name') . ' · ' . $names[$type]) ?></h2>
    <p class="text-sm text-slate-600"><?= $type === 'inventory' ? 'As of ' . date('M j, Y g:i A') : 'Period: ' . e($from) . ' to ' . e($to) ?> · Prepared by <?= e(current_user()['full_name']) ?></p>
  </div>

  <?php if ($type === 'inventory'): $value = 0; ?>
  <table class="table">
    <tr><th>Category</th><th>SKU</th><th>Product</th><th class="text-right">On hand</th><th class="text-right">Reorder level</th><th class="text-right">Unit cost</th><th class="text-right">Stock value</th><th>Status</th></tr>
    <?php foreach ($data as $r): $value += $r['stock_on_hand'] * $r['unit_cost']; ?>
    <tr><td><?= e($r['category_name']) ?></td><td class="font-mono text-xs"><?= e($r['sku']) ?></td><td><?= e($r['product_name']) ?></td>
        <td class="text-right"><?= (int) $r['stock_on_hand'] ?> <?= e($r['unit']) ?></td><td class="text-right"><?= (int) $r['reorder_level'] ?></td>
        <td class="text-right"><?= money($r['unit_cost']) ?></td><td class="text-right"><?= money($r['stock_on_hand'] * $r['unit_cost']) ?></td>
        <td><?= $r['stock_on_hand'] <= $r['reorder_level'] ? '<span class="font-semibold text-red-700">Reorder</span>' : 'OK' ?></td></tr>
    <?php endforeach; ?>
    <tr><td colspan="6" class="text-right font-semibold">Total stock value</td><td class="text-right font-semibold"><?= money($value) ?></td><td></td></tr>
  </table>

  <?php elseif ($type === 'sales'): ?>
  <table class="table">
    <tr><th>SKU</th><th>Product</th><th>Category</th><th class="text-right">Units sold</th><th class="text-right">Sales amount</th></tr>
    <?php foreach ($data as $r): ?>
    <tr><td class="font-mono text-xs"><?= e($r['sku']) ?></td><td><?= e($r['product_name']) ?></td><td><?= e($r['category_name']) ?></td>
        <td class="text-right"><?= (int) $r['qty'] ?></td><td class="text-right"><?= money($r['amount']) ?></td></tr>
    <?php endforeach; ?>
    <tr><td colspan="3" class="text-right font-semibold">Total</td><td class="text-right font-semibold"><?= array_sum(array_column($data, 'qty')) ?></td>
        <td class="text-right font-semibold"><?= money(array_sum(array_column($data, 'amount'))) ?></td></tr>
  </table>

  <?php else: ?>
  <table class="table">
    <tr><th>PO number</th><th>Order date</th><th>Supplier</th><th>Status</th><th class="text-right">PO amount</th><th class="text-right">Invoice amount</th><th>Invoice</th></tr>
    <?php foreach ($data as $r): ?>
    <tr><td class="font-mono text-xs"><?= e($r['po_number']) ?></td><td><?= e($r['order_date']) ?></td><td><?= e($r['supplier_name']) ?></td>
        <td><?= e($r['status']) ?></td><td class="text-right"><?= money($r['total_amount']) ?></td>
        <td class="text-right"><?= $r['invoice_amount'] === null ? '—' : money($r['invoice_amount']) ?></td>
        <td><?= $r['is_compliant'] === null ? '—' : ($r['is_compliant'] ? 'Compliant' : 'Non-Compliant') ?></td></tr>
    <?php endforeach; ?>
    <tr><td colspan="4" class="text-right font-semibold">Total (<?= count($data) ?> POs)</td><td class="text-right font-semibold"><?= money(array_sum(array_column($data, 'total_amount'))) ?></td><td colspan="2"></td></tr>
  </table>
  <?php endif; ?>
  <?php if (!$data): ?><p class="mt-3 text-sm text-slate-500">No records for this report.</p><?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
