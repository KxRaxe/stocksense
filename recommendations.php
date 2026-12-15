<?php
// Replenishment Recommendation (Owner): risk level and suggested order per product.
// The list is advice only: the Owner decides what to order. The system never orders by itself.
require __DIR__ . '/includes/auth.php';
require __DIR__ . '/includes/replenish.php';
require_role('Owner');

$recs = replenishment_rows();

$title = 'Replenishment Recommendations';
require __DIR__ . '/includes/header.php';
?>
<?php if (!$recs): ?>
  <div class="card max-w-xl">No forecast yet. <a class="underline" href="forecast.php">Generate the sales forecast</a> first.</div>
<?php else: ?>
<div class="card overflow-x-auto">
  <div class="no-print mb-3 flex flex-wrap items-center gap-2 text-sm text-slate-600">
    <span>High: on hand at or below safety stock. Medium: on hand at or below the reorder point. Lead time: <?= (int) config('lead_time_days') ?> days.</span>
    <button type="button" class="btn btn-light ml-auto" onclick="window.print()">Print</button>
  </div>
  <table class="table">
    <tr><th>Product</th><th class="text-right">On hand</th><th class="text-right">Avg daily (forecast)</th><th class="text-right">Safety stock</th><th class="text-right">Reorder point</th><th class="text-right">Suggested</th><th>Risk</th></tr>
    <?php foreach ($recs as $r): ?>
    <tr>
      <td><span class="font-mono text-xs"><?= e($r['sku']) ?></span> <?= e($r['product_name']) ?></td>
      <td class="text-right"><?= (int) $r['stock_on_hand'] ?></td>
      <td class="text-right"><?= number_format($r['avg_daily'], 2) ?></td>
      <td class="text-right"><?= number_format($r['safety_stock'], 1) ?></td>
      <td class="text-right"><?= number_format($r['reorder_point'], 1) ?></td>
      <td class="text-right font-semibold"><?= (int) $r['suggested'] ?></td>
      <td><?= badge($r['risk']) ?></td>
    </tr>
    <?php endforeach; ?>
  </table>
</div>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
