<?php
// Application settings.
return [
    'app_name'          => 'StockSense AI',
    'history_weeks'     => 12,   // weeks of sales used by the forecast
    'forecast_weeks'    => 4,    // weeks ahead to forecast
    'invoice_tolerance' => 1.00, // pesos an invoice may differ from the expected amount
    'kpi_targets'       => [
        'cycle_time'  => 7,  // days, at most
        'compliance'  => 95, // percent, at least
        'defect_rate' => 2,  // percent, at most
    ],
];
