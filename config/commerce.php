<?php

return [
    'driver' => env('COMMERCE_DRIVER', 'demo'),
    'company_id' => env('COMMERCE_COMPANY_ID', 'rec-demo'),
    'url' => env('COMMERCE_URL'),
    'token' => env('COMMERCE_TOKEN'),
    'orders_enabled' => env('COMMERCE_ORDERS_ENABLED', false),
    'demo_catalog' => database_path('demo/catalog.json'),
];
