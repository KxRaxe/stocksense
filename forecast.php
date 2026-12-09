<?php
// Sales Forecasting (Manager): generate 4-week forecasts and compare regression with the moving average.
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/forecast.php';
$me = require_role('Manager');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $n = generate_forecasts($me['user_id']);
    flash("Forecast generated for $n products. Reorder levels were updated.");
    redirect('forecast.php');
}

$weeks = config('history_weeks');
$weekly = weekly_sales_all($weeks);
$products = rows("SELECT product_id, sku, product_name FROM products WHERE status = 'Active' ORDER BY product_name");
$stored = [];
foreach (rows('SELECT * FROM forecasts ORDER BY week_start') as $f) {
    $stored[$f['product_id']]['values'][] = (int) $f['forecast_qty'];
    $stored[$f['product_id']]['method'] = $f['method'];
}
$generated = val('SELECT MAX(created_at) FROM forecasts');

$mae_reg = $mae_ma = [];
foreach ($products as &$p) {
    $p['weekly'] = $weekly[$p['product_id']] ?? array_fill(0, $weeks, 0);
    $p['accuracy'] = array_sum($p['weekly']) ? forecast_accuracy($p['weekly']) : null;
    if ($p['accuracy']) {
        $mae_reg[] = $p['accuracy']['regression'];
        $mae_ma[] = $p['accuracy']['moving_average'];
    }
}
unset($p);

$chart_id = (int) ($_GET['product'] ?? ($products[0]['product_id'] ?? 0));
$chart = null;
foreach ($products as $p) {
    if ((int) $p['product_id'] === $chart_id) {
        $chart = $p;
    }
}

$title = 'Sales Forecast';
require __DIR__ . '/includes/header.php';
?>
<div class="mb-4 grid gap-4 md:grid-cols-3">
  <form method="post" class="card">
    <?= csrf_field() ?>
    <h2 class="font-semibold">Generate forecast</h2>
    <p class="mt-1 text-sm text-slate-600">Uses the last <?= $weeks ?> weeks of sales to forecast the next <?= config('forecast_weeks') ?> weeks. Replaces the stored forecast and updates reorder levels.</p>
    <p class="mt-2 text-xs text-slate-500">Last generated: <?= $generated ? e(date('M j, Y g:i A', strtotime($generated))) : 'never' ?></p>
    <button class="btn mt-3">Generate Forecast</button>
  </form>
  <div class="card">
    <div class="label">Average error, linear regression</div>
    <div class="text-2xl font-semibold"><?= $mae_reg ? number_format(moving_average($mae_reg), 2) : '—' ?> <span class="text-sm font-normal text-slate-500">units/week</span></div>
    <p class="mt-1 text-xs text-slate-500">Mean absolute error when weeks 1-8 predict weeks 9-12, across <?= count($mae_reg) ?> products.</p>
  </div>
  <div class="card">
    <div class="label">Average error, 4-week moving average</div>
    <div class="text-2xl font-semibold"><?= $mae_ma ? number_format(moving_average($mae_ma), 2) : '—' ?> <span class="text-sm font-normal text-slate-500">units/week</span></div>
    <p class="mt-1 text-xs text-slate-500">Lower is better. This is the baseline the regression should beat.</p>
  </div>
</div>

<?php if ($chart): ?>
<div class="card mb-4">
  <form class="no-print mb-3 flex items-center gap-2">
    <label class="label mb-0">Product</label>
    <select class="input max-w-md" name="product" onchange="this.form.submit()">
      <?php foreach ($products as $p): ?><option value="<?= $p['product_id'] ?>" <?= selected($p['product_id'], $chart_id) ?>><?= e($p['sku'] . ' · ' . $p['product_name']) ?></option><?php endforeach; ?>
    </select>
  </form>
  <canvas id="forecast-chart" height="90"></canvas>
</div>
<script src="assets/vendor/chart.umd.min.js"></script>
<script>
  var actual = <?= json_encode(array_values($chart['weekly']), JSON_HEX_TAG) ?>;
  var future = <?= json_encode($stored[$chart_id]['values'] ?? [], JSON_HEX_TAG) ?>;
  var labels = actual.map(function (_, i) { return 'Week ' + (i + 1); }).concat(future.map(function (_, i) { return 'Next ' + (i + 1); }));
  new Chart(document.getElementById('forecast-chart'), {
    type: 'line',
    data: { labels: labels, datasets: [
      { label: 'Actual weekly sales', data: actual, borderColor: '#1f5e41', backgroundColor: '#1f5e41' },
      { label: 'Forecast', data: actual.map(function () { return null; }).slice(0, -1).concat([actual[actual.length - 1]], future),
        borderColor: '#d97706', backgroundColor: '#d97706', borderDash: [6, 4] }
    ] },
    options: { scales: { y: { beginAtZero: true, title: { display: true, text: 'Units' } } } }
  });
</script>
<?php endif; ?>

<div class="card overflow-x-auto">
  <table class="table">
    <tr><th>SKU</th><th>Product</th><th>Method</th><?php for ($k = 1; $k <= config('forecast_weeks'); $k++): ?><th class="text-right">Week +<?= $k ?></th><?php endfor; ?><th class="text-right">Total</th><th class="text-right">MAE regression</th><th class="text-right">MAE moving avg</th></tr>
    <?php foreach ($products as $p): $f = $stored[$p['product_id']] ?? null; ?>
    <tr>
      <td class="font-mono text-xs"><a class="underline" href="?product=<?= $p['product_id'] ?>"><?= e($p['sku']) ?></a></td>
      <td><?= e($p['product_name']) ?></td>
      <td><?= e($f['method'] ?? 'Not generated') ?></td>
      <?php for ($k = 0; $k < config('forecast_weeks'); $k++): ?><td class="text-right"><?= $f ? (int) $f['values'][$k] : '—' ?></td><?php endfor; ?>
      <td class="text-right font-medium"><?= $f ? array_sum($f['values']) : '—' ?></td>
      <td class="text-right"><?= $p['accuracy'] ? number_format($p['accuracy']['regression'], 2) : '—' ?></td>
      <td class="text-right"><?= $p['accuracy'] ? number_format($p['accuracy']['moving_average'], 2) : '—' ?></td>
    </tr>
    <?php endforeach; ?>
  </table>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
