<?php

// The site and admin call the API from the same origin, so cross-origin
// access is limited to the configured app URL (plus any extra origins
// listed in CORS_ALLOWED_ORIGINS, comma separated).
return [
    'paths' => ['api/*'],
    'allowed_methods' => ['*'],
    'allowed_origins' => array_values(array_filter(array_merge(
        [rtrim((string) env('APP_URL', 'http://localhost:8000'), '/')],
        explode(',', (string) env('CORS_ALLOWED_ORIGINS', '')),
    ))),
    'allowed_origins_patterns' => [],
    'allowed_headers' => ['*'],
    'exposed_headers' => [],
    'max_age' => 0,
    'supports_credentials' => false,
];
