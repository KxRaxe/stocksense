<?php
// KPI Dashboard (Manager): replenishment cycle time, invoice compliance, PO defect rate, and PO status counts.
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/kpi.php';
require_role('Manager');

$from = $_GET['from'] ?? date('Y-m-d', strtotime('-90 days'));
$to = $_GET['to'] ?? date('Y-m-d');
if (!strtotime($from) || !strtotime($to)) {
    [$from, $to] = [date('Y-m-d', strtotime('-90 days')), date('Y-m-d')];
}
$supplier = (int) ($_GET['supplier'] ?? 0);
$k = kpi_report($from, $to, $supplier);
$t = config('kpi_targets');
$suppliers = rows('SELECT supplier_id, supplier_name FROM suppliers ORDER BY supplier_name');

$cards = [
    ['Inventory Replenishment Cycle Time', $k['cycle_time'], ' days', "Target: at most {$t['cycle_time']} days", $k['cycle_time'] !== null && $k['cycle_time'] <= $t['cycle_time'],
     'Average days from PO creation to Fully Received, for POs fully received in the period.'],
    ['Supplier Invoice Compliance Rate', $k['compliance'], '%', "Target: at least {$t['compliance']}%", $k['compliance'] !== null && $k['compliance'] >= $t['compliance'],
     'Invoices within ₱' . number_format(config('invoice_tolerance'), 2) . ' of the received amount, out of all invoices dated in the period.'],
    ['Purchase Order Defect Rate', $k['defect_rate'], '%', "Target: at most {$t['defect_rate']}%", $k['defect_rate'] !== null && $k['defect_rate'] <= $t['defect_rate'],
     'POs with any defective unit, out of POs with a delivery in the period.'],
];

$title = 'KPI Dashboard';
require __DIR__ . '/includes/header.php';
?>
<form class="no-print card mb-4 flex flex-wrap items-end gap-3">
  <div><label class="label">From</label><input class="input" type="date" name="from" value="<?= e($from) ?>"></div>
  <div><label class="label">To</label><input class="input" type="date" name="to" value="<?= e($to) ?>"></div>
  <div><label class="label">Supplier</label>
    <select class="input" name="supplier"><option value="0">All suppliers</option>
      <?php foreach ($suppliers as $s): ?><option value="<?= $s['supplier_id'] ?>" <?= selected($s['supplier_id'], $supplier) ?>><?= e($s['supplier_name']) ?></option><?php endforeach; ?>
    </select></div>
  <button class="btn">Apply</button>
  <button type="button" class="btn btn-light" onclick="window.print()">Print KPI Report</button>
</form>
<p class="mb-3 text-sm text-slate-600">Period: <?= e($from) ?> to <?= e($to) ?><?= $supplier ? ' · ' . e(array_column($suppliers, 'supplier_name', 'supplier_id')[$supplier] ?? '') : ' · All suppliers' ?></p>

<div class="mb-4 grid gap-4 md:grid-cols-3">
  <?php foreach ($cards as [$name, $value, $unit, $target, $met, $help]): ?>
  <div class="card">
    <div class="label"><?= e($name) ?></div>
    <div class="text-3xl font-semibold"><?= $value === null ? '—' : e(number_format($value, 2) . $unit) ?></div>
    <div class="mt-1 text-sm"><?= e($target) ?> · <?= $value === null ? '<span class="text-slate-500">No data</span>' : ($met ? '<span class="text-green-700">Met</span>' : '<span class="text-red-700">Not met</span>') ?></div>
    <p class="mt-2 text-xs text-slate-500"><?= e($help) ?></p>
  </div>
  <?php endforeach; ?>
</div>

<div class="card">
  <h2 class="mb-3 font-semibold">KPI Inventory Status (purchase orders created in the period)</h2>
  <div class="mb-4 grid grid-cols-2 gap-2 md:grid-cols-5">
    <?php foreach ($k['status'] as $status => $n): ?>
    <a href="purchase_orders.php?status=<?= urlencode($status) ?>" class="rounded border border-slate-200 p-3 hover:bg-slate-50">
      <div class="text-xs text-slate-500"><?= e($status) ?></div><div class="text-xl font-semibold"><?= $n ?></div>
    </a>
    <?php endforeach; ?>
  </div>
  <canvas id="status-chart" height="80"></canvas>
</div>
<script src="assets/vendor/chart.umd.min.js"></script>
<script>
  new Chart(document.getElementById('status-chart'), {
    type: 'bar',
    data: { labels: <?= json_encode(array_keys($k['status']), JSON_HEX_TAG) ?>,
            datasets: [{ label: 'Purchase orders', data: <?= json_encode(array_values($k['status'])) ?>, backgroundColor: '#2f8a5f' }] },
    options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
  });
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
