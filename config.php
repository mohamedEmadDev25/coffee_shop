<?php
return [
    'db' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'name' => 'coffee_shop',
        'user' => 'root',
        'pass' => '',
    ],
    'jwt_secret' => 'change-me-to-a-long-random-string',
    'jwt_ttl_seconds' => 60 * 60 * 24 * 30,
];
