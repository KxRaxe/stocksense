<?php
// Application settings.
return [
    'app_name'          => 'StockSense AI',
    'history_weeks'     => 12,   // weeks of sales used by the forecast
    'forecast_weeks'    => 4,    // weeks ahead to forecast
    'lead_time_days'    => 7,    // days from ordering stock to having it on the shelf
];
