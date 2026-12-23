<?php

return [
    'global_interval_minutes' => (int) env('CAMPAIGN_GLOBAL_INTERVAL_MINUTES', 5),
    'global_daily_limit' => (int) env('CAMPAIGN_GLOBAL_DAILY_LIMIT', 100),
];
