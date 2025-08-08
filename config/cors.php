<?php

return [
    'paths' => [
        'api/*',
        'cms/*',
        '*'
    ],

    'allowed_methods' => ['*'],

    'allowed_origins' => [
        'https://admin.jewellabel.in',
        'http://admin.jewellabel.in',
        'http://localhost:3000',      // for local development
        'https://localhost:3000',     // for local development
        'http://localhost:3001',  // for local development
        'https://localhost:3001',  // for local development
        'https://cms.jewellabel.in'
    ],

    'allowed_origins_patterns' => [],

    'allowed_headers' => [
        '*',
        'Accept',
        'Authorization',
        'Content-Type',
        'X-Requested-With',
        'X-CSRF-TOKEN',
        'X-XSRF-TOKEN',
    ],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => true,
];
