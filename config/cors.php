<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Cross-Origin Resource Sharing (CORS) Configuration
    |--------------------------------------------------------------------------
    */

    // Apply CORS to these paths
    'paths' => ['api/*', 'oauth/token'],

    // Allow all HTTP methods
    'allowed_methods' => ['*'],

    // Allow local frontend and application origins.
    'allowed_origins' => [
        'http://localhost:5173',
        'http://127.0.0.1:5173',
        'http://localhost:8080',
    ],

    'allowed_origins_patterns' => [
        '#^https?://(localhost|127\\.0\\.0\\.1)(:\\d+)?$#',
    ],

    // Allow all headers
    'allowed_headers' => ['*'],

    // Headers exposed to frontend
    'exposed_headers' => [],

    // How long the results of a preflight request can be cached
    'max_age' => 0,

    // If your frontend needs to send cookies/auth headers, set true
    'supports_credentials' => true,
];
