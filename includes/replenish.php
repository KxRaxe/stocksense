<?php
// Replenishment rules: safety stock, reorder point, suggested order quantity, and risk level.
require_once __DIR__ . '/po.php';

// Pure. All demand figures are units per day.
//   $forecast_total  sum of the next 4 weekly forecasts
//   $max_daily       highest single-day sales in the last 12 weeks
//   $avg_daily_sales average daily sales in the last 12 weeks
function replenish_calc(float $forecast_total, float $max_daily, float $avg_daily_sales, int $lead_time, int $on_hand, int $on_order): array
{
    $avg_daily = $forecast_total / 28;
    $safety_stock = ($max_daily - $avg_daily_sales) * $lead_time;
    $reorder_point = $avg_daily * $lead_time + $safety_stock;
    // round() first so float noise like 10.0000000001 does not ceil to 11
    $suggested = max(0, (int) ceil(round($avg_daily * ($lead_time + 28) + $safety_stock - $on_hand - $on_order, 6)));

    if ($on_hand <= 0 || $on_hand <= $safety_stock) {
        $risk = 'High';
    } elseif ($on_hand + $on_order <= $reorder_point) {
        $risk = 'Medium';
    } else {
        $risk = 'Low';
    }
    return [
        'avg_daily'     => $avg_daily,
        'safety_stock'  => $safety_stock,
        'reorder_point' => $reorder_point,
        'suggested'     => $suggested,
        'risk'          => $risk,
    ];
}

// Daily sales statistics per product over the last $days days: [product_id => [max_daily, avg_daily]].
function daily_sales_stats(int $days = 84): array
{
    $out = [];
    $sql = 'SELECT product_id, MAX(daily) AS max_daily, SUM(daily) / ? AS avg_daily FROM (
              SELECT product_id, sale_date, SUM(quantity) AS daily FROM sales
              WHERE sale_date > CURDATE() - INTERVAL ? DAY AND sale_date <= CURDATE()
              GROUP BY product_id, sale_date) d
            GROUP BY product_id';
    foreach (rows($sql, [$days, $days]) as $r) {
        $out[$r['product_id']] = [(float) $r['max_daily'], (float) $r['avg_daily']];
    }
    return $out;
}

// Unreceived quantity on open POs: [product_id => qty].
function on_order_qty(): array
{
    $in = implode(',', array_fill(0, count(PO_OPEN_STATUSES), '?'));
    $sql = "SELECT i.product_id, SUM(i.qty_ordered - i.qty_received) AS qty FROM purchase_order_items i
            JOIN purchase_orders po ON po.po_id = i.po_id WHERE po.status IN ($in) GROUP BY i.product_id";
    $out = [];
    foreach (rows($sql, PO_OPEN_STATUSES) as $r) {
        $out[$r['product_id']] = (int) $r['qty'];
    }
    return $out;
}

// One recommendation row per active product that has a stored forecast, riskiest first.
function replenishment_rows(): array
{
    $stats = daily_sales_stats(config('history_weeks') * 7);
    $on_order = on_order_qty();
    $products = rows("SELECT p.*, s.supplier_name, COALESCE(s.lead_time_days, 7) AS lead_time, f.forecast_total
                      FROM products p
                      JOIN (SELECT product_id, SUM(forecast_qty) AS forecast_total FROM forecasts GROUP BY product_id) f ON f.product_id = p.product_id
                      LEFT JOIN suppliers s ON s.supplier_id = p.supplier_id
                      WHERE p.status = 'Active'");
    $out = [];
    foreach ($products as $p) {
        [$max, $avg] = $stats[$p['product_id']] ?? [0, 0];
        $p['on_order'] = $on_order[$p['product_id']] ?? 0;
        $out[] = $p + replenish_calc((float) $p['forecast_total'], $max, $avg, (int) $p['lead_time'], (int) $p['stock_on_hand'], $p['on_order']);
    }
    $rank = ['High' => 0, 'Medium' => 1, 'Low' => 2];
    usort($out, fn($a, $b) => [$rank[$a['risk']], -$a['suggested']] <=> [$rank[$b['risk']], -$b['suggested']]);
    return $out;
}
