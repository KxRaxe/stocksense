<?php
// Dashboard: today's figures, purchase orders needing action, and low-stock alerts.
require __DIR__ . '/includes/auth.php';
$me = require_role('Inventory Staff');

$cards = [
    ['Active products', val("SELECT COUNT(*) FROM products WHERE status = 'Active'"), 'products.php'],
    ['Low-stock products', val("SELECT COUNT(*) FROM products WHERE status = 'Active' AND stock_on_hand <= reorder_level"), 'inventory.php'],
    ["Today's sales", money(val('SELECT COALESCE(SUM(total_amount), 0) FROM sales WHERE sale_date = CURDATE()')), 'sales.php'],
    ['Deliveries to receive', val("SELECT COUNT(*) FROM purchase_orders WHERE status IN ('Confirmed', 'Partially Received')"), 'purchase_orders.php?status=Confirmed'],
];
if (has_role('Owner')) {
    $cards[] = ['POs waiting for your approval', val("SELECT COUNT(*) FROM purchase_orders WHERE status = 'Pending Approval'"), 'purchase_orders.php?status=Pending+Approval'];
}
$low = rows("SELECT sku, product_name, stock_on_hand, reorder_level, unit FROM products
             WHERE status = 'Active' AND stock_on_hand <= reorder_level ORDER BY stock_on_hand - reorder_level LIMIT 10");
$trend = has_role('Manager') ? rows('SELECT sale_date, SUM(total_amount) AS amount FROM sales
             WHERE sale_date > CURDATE() - INTERVAL 30 DAY GROUP BY sale_date ORDER BY sale_date') : [];

$title = 'Dashboard';
require __DIR__ . '/includes/header.php';
?>
<div class="mb-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
  <?php foreach ($cards as [$label, $value, $url]): ?>
  <a href="<?= e($url) ?>" class="card hover:border-brand-700">
    <div class="label"><?= e($label) ?></div>
    <div class="text-2xl font-semibold"><?= e($value) ?></div>
  </a>
  <?php endforeach; ?>
</div>

<div class="grid gap-4 lg:grid-cols-2">
  <div class="card overflow-x-auto">
    <h2 class="mb-3 font-semibold">Low-stock alerts</h2>
    <table class="table">
      <tr><th>SKU</th><th>Product</th><th class="text-right">On hand</th><th class="text-right">Reorder level</th></tr>
      <?php foreach ($low as $p): ?>
      <tr><td class="font-mono text-xs"><?= e($p['sku']) ?></td><td><?= e($p['product_name']) ?></td>
          <td class="text-right font-semibold text-red-700"><?= (int) $p['stock_on_hand'] ?> <?= e($p['unit']) ?></td><td class="text-right"><?= (int) $p['reorder_level'] ?></td></tr>
      <?php endforeach; ?>
      <?php if (!$low): ?><tr><td colspan="4" class="text-center text-slate-500">No low-stock products.</td></tr><?php endif; ?>
    </table>
    <?php if ($low && has_role('Manager')): ?><a class="btn mt-3" href="recommendations.php">See replenishment recommendations</a><?php endif; ?>
  </div>
  <?php if ($trend): ?>
  <div class="card">
    <h2 class="mb-3 font-semibold">Sales in the last 30 days</h2>
    <canvas id="sales-chart" height="160"></canvas>
  </div>
  <script src="assets/vendor/chart.umd.min.js"></script>
  <script>
    new Chart(document.getElementById('sales-chart'), {
      type: 'bar',
      data: { labels: <?= json_encode(array_column($trend, 'sale_date'), JSON_HEX_TAG) ?>,
              datasets: [{ label: 'Sales (₱)', data: <?= json_encode(array_map('floatval', array_column($trend, 'amount'))) ?>, backgroundColor: '#2f8a5f' }] },
      options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
    });
  </script>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
