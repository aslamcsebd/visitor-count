<?php
return [
    'view_id' => env('ANALYTICS_VIEW_ID'),

    'service_account_credentials_json' => storage_path('app/google-analytics/service-account-credentials.json'),

    'cache_lifetime_in_minutes' => 60,
];
