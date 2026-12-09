<?php
// Sales forecasting: least-squares linear regression on weekly sales, with a moving-average fallback.
require_once __DIR__ . '/replenish.php';

// Pure. Fit y = a + b·x by least squares, where x = 1, 2, ..., n. Returns [a, b].
function linear_regression(array $y): array
{
    $y = array_values($y);
    $n = count($y);
    if ($n === 0) {
        return [0.0, 0.0];
    }
    $sx = $sy = $sxy = $sxx = 0;
    foreach ($y as $i => $v) {
        $x = $i + 1;
        $sx += $x;
        $sy += $v;
        $sxy += $x * $v;
        $sxx += $x * $x;
    }
    $den = $n * $sxx - $sx * $sx;
    if ($den == 0) {
        return [(float) $y[0], 0.0]; // only one point: flat line
    }
    $b = ($n * $sxy - $sx * $sy) / $den;
    $a = ($sy - $b * $sx) / $n;
    return [$a, $b];
}

// Pure.
function moving_average(array $y): float
{
    return $y ? array_sum($y) / count($y) : 0.0;
}

// Pure. Mean absolute error.
function mae(array $actual, array $predicted): float
{
    $actual = array_values($actual);
    $predicted = array_values($predicted);
    $sum = 0;
    foreach ($actual as $i => $v) {
        $sum += abs($v - $predicted[$i]);
    }
    return $actual ? $sum / count($actual) : 0.0;
}

// Pure. Forecast the next $ahead weeks from weekly sales (oldest first).
// Weeks before the product's first sale are ignored. 8+ weeks of data: regression; fewer: moving average.
function forecast_next(array $weekly, int $ahead = 4): array
{
    $weekly = array_values($weekly);
    while ($weekly && $weekly[0] == 0) {
        array_shift($weekly);
    }
    $n = count($weekly);
    $values = [];
    if ($n >= 8) {
        [$a, $b] = linear_regression($weekly);
        for ($k = 1; $k <= $ahead; $k++) {
            $values[] = max(0, (int) round($a + $b * ($n + $k)));
        }
        return ['values' => $values, 'method' => 'Linear Regression', 'weeks_used' => $n];
    }
    $avg = max(0, (int) round(moving_average($weekly)));
    return ['values' => array_fill(0, $ahead, $avg), 'method' => 'Moving Average', 'weeks_used' => $n];
}

// Pure. Backtest on 12 weeks: fit on weeks 1-8, predict weeks 9-12.
// Compares regression with a 4-week moving average (mean of weeks 5-8). Returns MAE of each, or null.
function forecast_accuracy(array $weekly): ?array
{
    $weekly = array_values($weekly);
    if (count($weekly) < 12) {
        return null;
    }
    $train = array_slice($weekly, 0, 8);
    $actual = array_slice($weekly, 8, 4);
    [$a, $b] = linear_regression($train);
    $reg = [];
    foreach ([9, 10, 11, 12] as $x) {
        $reg[] = max(0, round($a + $b * $x));
    }
    $ma = array_fill(0, 4, moving_average(array_slice($train, 4, 4)));
    return ['regression' => mae($actual, $reg), 'moving_average' => mae($actual, $ma)];
}

// Weekly sales for every product, oldest week first: [product_id => [w1, ..., wN]].
// Week N is the 7 days ending today.
function weekly_sales_all(int $weeks): array
{
    $out = [];
    $sql = 'SELECT product_id, FLOOR(DATEDIFF(CURDATE(), sale_date) / 7) AS w, SUM(quantity) AS qty FROM sales
            WHERE sale_date > CURDATE() - INTERVAL ? DAY AND sale_date <= CURDATE()
            GROUP BY product_id, w';
    foreach (rows($sql, [$weeks * 7]) as $r) {
        $out[$r['product_id']] = $out[$r['product_id']] ?? array_fill(0, $weeks, 0);
        $out[$r['product_id']][$weeks - 1 - (int) $r['w']] = (int) $r['qty'];
    }
    return $out;
}

// "Generate Forecast": replace all stored forecasts and set each product's reorder level to its reorder point.
function generate_forecasts(int $user_id): int
{
    $weeks = config('history_weeks');
    $ahead = config('forecast_weeks');
    $weekly = weekly_sales_all($weeks);
    $stats = daily_sales_stats($weeks * 7);
    $on_order = on_order_qty();
    $products = rows("SELECT p.product_id, p.stock_on_hand, COALESCE(s.lead_time_days, 7) AS lead_time
                      FROM products p LEFT JOIN suppliers s ON s.supplier_id = p.supplier_id WHERE p.status = 'Active'");

    db()->beginTransaction();
    q('DELETE FROM forecasts');
    foreach ($products as $p) {
        $id = $p['product_id'];
        $f = forecast_next($weekly[$id] ?? array_fill(0, $weeks, 0), $ahead);
        foreach ($f['values'] as $k => $qty) {
            q('INSERT INTO forecasts (product_id, week_start, forecast_qty, method, generated_by) VALUES (?, CURDATE() + INTERVAL ? DAY, ?, ?, ?)',
                [$id, 1 + 7 * $k, $qty, $f['method'], $user_id]);
        }
        [$max, $avg] = $stats[$id] ?? [0, 0];
        $r = replenish_calc(array_sum($f['values']), $max, $avg, (int) $p['lead_time'], (int) $p['stock_on_hand'], $on_order[$id] ?? 0);
        q('UPDATE products SET reorder_level = ? WHERE product_id = ?', [(int) ceil(round($r['reorder_point'], 6)), $id]);
    }
    db()->commit();
    return count($products);
}
