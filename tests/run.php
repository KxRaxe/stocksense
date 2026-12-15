<?php
// Logic checks for the business rules. No database needed.
// Run from the project folder:  C:\xampp\php\php.exe tests\run.php
require __DIR__ . '/../includes/forecast.php'; // also loads replenish.php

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
$r = replenish_calc(56, 5, 2, 7, 10);
check('safety stock = (5 - 2) × 7 = 21', near($r['safety_stock'], 21));
check('reorder point = 2 × 7 + 21 = 35', near($r['reorder_point'], 35));
check('suggested = ceil(2 × 35 + 21 - 10) = 81', $r['suggested'] === 81);
check('on hand 10 <= safety stock 21 is High risk', $r['risk'] === 'High');
check('on hand 30, ROP 35 is Medium risk', replenish_calc(56, 5, 2, 7, 30)['risk'] === 'Medium');
$r = replenish_calc(56, 5, 2, 7, 40);
check('on hand 40 above ROP 35 is Low risk, suggests 51', $r['risk'] === 'Low' && $r['suggested'] === 51);
check('zero stock is always High risk', replenish_calc(0, 0, 0, 7, 0)['risk'] === 'High');
check('suggested is never negative', replenish_calc(28, 1, 1, 7, 500)['suggested'] === 0);

echo PHP_EOL . ($failed ? "$failed check(s) FAILED" : 'All checks passed') . PHP_EOL;
exit($failed ? 1 : 0);
