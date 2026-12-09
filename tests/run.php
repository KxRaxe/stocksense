<?php
// Logic checks for the business rules. No database needed.
// Run from the project folder:  C:\xampp\php\php.exe tests\run.php
require __DIR__ . '/../includes/forecast.php'; // also loads replenish.php and po.php
require __DIR__ . '/../includes/kpi.php';

$failed = 0;
function check(string $name, bool $ok): void
{
    global $failed;
    echo ($ok ? 'PASS ' : 'FAIL ') . $name . PHP_EOL;
    $failed += $ok ? 0 : 1;
}
function near(float $a, float $b): bool
{
    return abs($a - $b) < 0.0001;
}

// Forecast
[$a, $b] = linear_regression([3, 5, 7, 9, 11, 13, 15, 17]); // y = 2x + 1
check('regression on y = 2x + 1 gives a = 1, b = 2', near($a, 1) && near($b, 2));
$f = forecast_next([3, 5, 7, 9, 11, 13, 15, 17]);
check('8 weeks of data uses linear regression', $f['method'] === 'Linear Regression');
check('regression forecasts weeks 9-12 as 19, 21, 23, 25', $f['values'] === [19, 21, 23, 25]);
$f = forecast_next([0, 0, 0, 0, 0, 0, 4, 6, 5, 7, 0, 8]);
check('fewer than 8 weeks since first sale falls back to moving average', $f['method'] === 'Moving Average' && $f['weeks_used'] === 6);
check('moving average of 4, 6, 5, 7, 0, 8 is 5 per week', $f['values'] === [5, 5, 5, 5]);
check('a falling trend never forecasts below zero', min(forecast_next([20, 17, 14, 11, 8, 5, 3, 1])['values']) === 0);
check('no sales at all forecasts zero', forecast_next(array_fill(0, 12, 0))['values'] === [0, 0, 0, 0]);
check('MAE of [10, 20] vs [12, 17] is 2.5', near(mae([10, 20], [12, 17]), 2.5));
$acc = forecast_accuracy([1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12]);
check('backtest on a straight line: regression MAE 0, moving average (6.5) MAE 4', near($acc['regression'], 0) && near($acc['moving_average'], 4));

// Replenishment worked example: 56 units forecast in 4 weeks = 2/day, max day 5, average day 2, lead time 7
$r = replenish_calc(56, 5, 2, 7, 10, 0);
check('safety stock = (5 - 2) × 7 = 21', near($r['safety_stock'], 21));
check('reorder point = 2 × 7 + 21 = 35', near($r['reorder_point'], 35));
check('suggested = ceil(2 × 35 + 21 - 10 - 0) = 81', $r['suggested'] === 81);
check('on hand 10 <= safety stock 21 is High risk', $r['risk'] === 'High');
check('on hand 30, nothing on order, ROP 35 is Medium risk', replenish_calc(56, 5, 2, 7, 30, 0)['risk'] === 'Medium');
$r = replenish_calc(56, 5, 2, 7, 30, 10);
check('on hand 30 + on order 10 above ROP 35 is Low risk, suggests 51', $r['risk'] === 'Low' && $r['suggested'] === 51);
check('zero stock is always High risk', replenish_calc(0, 0, 0, 7, 0, 0)['risk'] === 'High');
check('suggested is never negative', replenish_calc(28, 1, 1, 7, 500, 0)['suggested'] === 0);

// Purchase order workflow
check('Draft can be submitted for approval', po_can_transition('Draft', 'Pending Approval'));
check('Pending Approval can be approved or rejected', po_can_transition('Pending Approval', 'Approved') && po_can_transition('Pending Approval', 'Rejected'));
check('Draft cannot skip to Approved', !po_can_transition('Draft', 'Approved'));
check('Approved cannot jump to Fully Received', !po_can_transition('Approved', 'Fully Received'));
check('Pending Approval cannot be cancelled (it must be rejected)', !po_can_transition('Pending Approval', 'Cancelled'));
check('Sent to Supplier can be cancelled', po_can_transition('Sent to Supplier', 'Cancelled'));
check('Fully Received can only be closed', PO_TRANSITIONS['Fully Received'] === ['Closed']);
check('Closed, Rejected, and Cancelled are final', !PO_TRANSITIONS['Closed'] && !PO_TRANSITIONS['Rejected'] && !PO_TRANSITIONS['Cancelled']);
check('every status has a transition entry', array_keys(PO_TRANSITIONS) === PO_STATUSES);
$items = [['qty_ordered' => 10, 'qty_received' => 10], ['qty_ordered' => 5, 'qty_received' => 2]];
check('one item short means Partially Received', po_status_after_receiving($items) === 'Partially Received');
$items[1]['qty_received'] = 5;
check('every item delivered means Fully Received', po_status_after_receiving($items) === 'Fully Received');

// Invoice compliance
$items = [['qty_received' => 10, 'qty_defective' => 2, 'unit_cost' => 12.50], ['qty_received' => 5, 'qty_defective' => 0, 'unit_cost' => 40]];
check('expected amount = 8 × 12.50 + 5 × 40 = 300', near(invoice_expected_amount($items), 300));
check('₱301.00 against ₱300 is compliant', invoice_is_compliant(301.00, 300));
check('₱301.01 against ₱300 is not compliant', !invoice_is_compliant(301.01, 300));
check('₱299.00 against ₱300 is compliant', invoice_is_compliant(299.00, 300));

// KPIs on fixed data
$pos = [
    ['created_at' => '2026-11-01 08:00:00', 'fully_received_at' => '2026-11-07 17:00:00'], // 6 days
    ['created_at' => '2026-11-03 15:00:00', 'fully_received_at' => '2026-11-12 09:00:00'], // 9 days
    ['created_at' => '2026-11-10 10:00:00', 'fully_received_at' => '2026-11-13 10:00:00'], // 3 days
];
check('cycle time of 6, 9, 3 days is 6 days', near(kpi_cycle_time($pos), 6));
check('cycle time with no received POs is empty', kpi_cycle_time([]) === null);
check('3 of 4 invoices compliant is 75%', near(kpi_compliance_rate([['is_compliant' => 1], ['is_compliant' => 1], ['is_compliant' => 0], ['is_compliant' => 1]]), 75));
check('2 of 6 received POs with defects is 33.33%', near(kpi_defect_rate([['defective' => 2], ['defective' => 0], ['defective' => 1], ['defective' => 0], ['defective' => 0], ['defective' => 0]]), 33.33));
$counts = kpi_status_counts([['status' => 'Closed', 'n' => 3], ['status' => 'Draft', 'n' => 1]]);
check('status counts list all 10 statuses with zeros filled in', count($counts) === 10 && $counts['Closed'] === 3 && $counts['Rejected'] === 0);

echo PHP_EOL . ($failed ? "$failed check(s) FAILED" : 'All checks passed') . PHP_EOL;
exit($failed ? 1 : 0);
