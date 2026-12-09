<?php
// Import Sales History from a CSV file: sale_date, sku, quantity[, unit_price].
// Imported sales are history for the forecast only, so they do not change stock.
// If any row has an error, nothing is imported and every error is listed by row number.
require __DIR__ . '/includes/auth.php';
$me = require_role('Inventory Staff');

$errors = [];
$imported = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $file = $_FILES['csv']['tmp_name'] ?? '';
    if (!$file || !is_uploaded_file($file)) {
        $errors[] = 'Choose a CSV file to upload.';
    } else {
        $skus = [];
        foreach (rows('SELECT product_id, sku, unit_price FROM products') as $p) {
            $skus[strtoupper($p['sku'])] = $p;
        }
        $valid = [];
        $fh = fopen($file, 'r');
        $line = 0;
        while (($cols = fgetcsv($fh)) !== false) {
            $line++;
            if ($cols === [null]) {
                continue; // blank line
            }
            $cols = array_map('trim', $cols);
            if ($line === 1 && strtolower($cols[0]) === 'sale_date') {
                continue; // header row
            }
            if (count($cols) < 3) {
                $errors[] = "Row $line: expected sale_date, sku, quantity.";
                continue;
            }
            [$date, $sku, $qty] = $cols;
            $d = DateTime::createFromFormat('!Y-m-d', $date);
            $product = $skus[strtoupper($sku)] ?? null;
            if (!$d || $d->format('Y-m-d') !== $date || $date > date('Y-m-d')) {
                $errors[] = "Row $line: \"$date\" is not a valid past date (use YYYY-MM-DD).";
            } elseif (!$product) {
                $errors[] = "Row $line: SKU \"$sku\" does not exist.";
            } elseif (!ctype_digit($qty) || (int) $qty < 1) {
                $errors[] = "Row $line: quantity \"$qty\" must be a whole number of at least 1.";
            } elseif (isset($cols[3]) && $cols[3] !== '' && (!is_numeric($cols[3]) || $cols[3] < 0)) {
                $errors[] = "Row $line: unit price \"{$cols[3]}\" is not a valid amount.";
            } else {
                $price = isset($cols[3]) && $cols[3] !== '' ? (float) $cols[3] : (float) $product['unit_price'];
                $valid[] = [$product['product_id'], (int) $qty, $price, (int) $qty * $price, $date, $me['user_id']];
            }
        }
        fclose($fh);
        if (!$errors && !$valid) {
            $errors[] = 'The file has no sales rows.';
        }
        if (!$errors) {
            db()->beginTransaction();
            foreach ($valid as $v) {
                q("INSERT INTO sales (product_id, quantity, unit_price, total_amount, sale_date, source, recorded_by) VALUES (?, ?, ?, ?, ?, 'Import', ?)", $v);
            }
            db()->commit();
            $imported = count($valid);
        }
    }
}

$title = 'Import Sales';
require __DIR__ . '/includes/header.php';
?>
<div class="grid max-w-4xl gap-4 md:grid-cols-2">
  <form method="post" enctype="multipart/form-data" class="card self-start">
    <?= csrf_field() ?>
    <h2 class="mb-3 font-semibold">Upload sales history (CSV)</h2>
    <input class="input mb-4" type="file" name="csv" accept=".csv,text/csv" required>
    <button class="btn">Import</button>
    <?php if ($imported !== null): ?>
      <p class="mt-4 rounded bg-green-50 px-3 py-2 text-sm text-green-800"><?= $imported ?> sales rows imported.</p>
    <?php endif; ?>
    <?php if ($errors): ?>
      <div class="mt-4 rounded bg-red-50 px-3 py-2 text-sm text-red-800">
        <p class="font-semibold">Nothing was imported. Fix these rows and upload again:</p>
        <ul class="mt-1 list-disc pl-5"><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul>
      </div>
    <?php endif; ?>
  </form>
  <div class="card text-sm">
    <h2 class="mb-2 font-semibold">File format</h2>
    <p>One sale per row. The header row is optional. Unit price is optional; the product's price is used when it is blank.</p>
    <pre class="mt-3 rounded bg-slate-100 p-3 text-xs">sale_date,sku,quantity,unit_price
2026-11-02,FB-001,12,15.00
2026-11-02,PC-003,4,</pre>
    <p class="mt-3 text-slate-600">Imported rows are past sales used by the forecast. They do not change stock on hand. Record today's sales on the Sales page.</p>
    <p class="mt-3">Samples: <code>database/samples/sales-sample.csv</code> and <code>database/samples/sales-sample-with-errors.csv</code>.</p>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
