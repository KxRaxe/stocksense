<?php
// Left navigation. Each link shows only for the roles that may open it.
$menu = [
    'Main' => [
        ['Dashboard', 'dashboard.php', 'Inventory Staff'],
        ['Reports', 'reports.php', 'Inventory Staff'],
    ],
    'Inventory' => [
        ['Products', 'products.php', 'Inventory Staff'],
        ['Inventory', 'inventory.php', 'Inventory Staff'],
        ['Sales', 'sales.php', 'Inventory Staff'],
        ['Import Sales', 'sales_import.php', 'Inventory Staff'],
        ['Categories', 'categories.php', 'Manager'],
    ],
    'Purchasing' => [
        ['Purchase Orders', 'purchase_orders.php', 'Inventory Staff'],
        ['Suppliers', 'suppliers.php', 'Manager'],
    ],
    'Analytics' => [
        ['Sales Forecast', 'forecast.php', 'Manager'],
        ['Recommendations', 'recommendations.php', 'Manager'],
        ['KPI Dashboard', 'kpi.php', 'Manager'],
    ],
    'Admin' => [
        ['Users', 'users.php', 'Owner'],
        ['My Account', 'account.php', 'Inventory Staff'],
    ],
];
$here = basename($_SERVER['SCRIPT_NAME']);
?>
<aside class="no-print fixed inset-y-0 left-0 flex w-60 flex-col bg-brand-900 text-brand-50">
  <div class="flex items-center gap-2 border-b border-brand-800 px-4 py-4">
    <img src="assets/img/logo.svg" alt="" class="h-8 w-8">
    <span class="font-semibold">StockSense AI</span>
  </div>
  <nav class="flex-1 overflow-y-auto px-2 py-3 text-sm">
    <?php foreach ($menu as $group => $links): ?>
      <?php $links = array_filter($links, fn($l) => has_role($l[2])); if (!$links) continue; ?>
      <div class="mt-3 px-2 text-xs font-semibold uppercase text-brand-200"><?= e($group) ?></div>
      <?php foreach ($links as [$label, $url]): ?>
        <a href="<?= e($url) ?>" class="mt-0.5 block rounded px-2 py-1.5 <?= $here === $url ? 'bg-brand-700 text-white' : 'hover:bg-brand-800' ?>"><?= e($label) ?></a>
      <?php endforeach; ?>
    <?php endforeach; ?>
  </nav>
  <form method="post" action="logout.php" class="border-t border-brand-800 p-3">
    <?= csrf_field() ?>
    <button class="w-full rounded px-2 py-1.5 text-left text-sm hover:bg-brand-800">Log out</button>
  </form>
</aside>
