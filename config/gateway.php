<?php

return [
    'base_url' => env('GATEWAY_BASE_URL'),
    'api_prefix' => trim(env('GATEWAY_API_PREFIX', '/api'), '/'),
    'client_id' => env('GATEWAY_ADMIN_CLIENT_ID'),
    'api_key' => env('GATEWAY_ADMIN_API_KEY'),
    'timeout' => (int) env('GATEWAY_TIMEOUT', 30),
    'connect_timeout' => (int) env('GATEWAY_CONNECT_TIMEOUT', 10),
    'verify_ssl' => filter_var(env('GATEWAY_VERIFY_SSL', true), FILTER_VALIDATE_BOOL),
    'default_page_size' => min(200, max(1, (int) env('GATEWAY_DEFAULT_PAGE_SIZE', 100))),
    'request_id_header' => env('GATEWAY_REQUEST_ID_HEADER', 'X-Correlation-ID'),
    'payout_callback_token' => env('GATEWAY_PAYOUT_CALLBACK_TOKEN'),
];
