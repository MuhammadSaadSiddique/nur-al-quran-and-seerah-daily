<?php

$configured = array_values(array_filter(array_map(
    'trim',
    explode(',', (string) env('CORS_ALLOWED_ORIGINS', ''))
)));

$appUrl = rtrim((string) env('APP_URL', ''), '/');
if ($appUrl !== '') {
    $configured[] = $appUrl;
}

if (env('APP_ENV') === 'local') {
    $configured = array_merge($configured, [
        'http://localhost',
        'http://localhost:8000',
        'http://127.0.0.1',
        'http://127.0.0.1:8000',
    ]);
}

$allowedOrigins = array_values(array_unique(array_filter($configured)));

return [

    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['*'],

    'allowed_origins' => $allowedOrigins,

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => false,

];
