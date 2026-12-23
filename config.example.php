<?php

declare(strict_types=1);

return [
    'app_name' => 'phplink',

    // Leave empty to auto-detect origin and base path (recommended for InfinityFree & local dev)
    'base_url' => '',

    // Database driver: 'sqlite' (local zero-config) or 'mysql' (InfinityFree / shared hosting)
    'driver' => 'sqlite',

    'sqlite' => [
        'path' => __DIR__ . '/phplink.db',
    ],

    'mysql' => [
        'host' => 'sqlXXX.infinityfree.com',
        'port' => 3306,
        'database' => 'if0_XXXXXXXX_phplink',
        'username' => 'if0_XXXXXXXX',
        'password' => '',
        'charset' => 'utf8mb4',
    ],

    'session' => [
        'name' => 'phplink_session',
        'lifetime' => 60 * 60 * 24 * 7, // 7 days
    ],

    'privacy' => [
        // Set to true to store SHA-256 truncated IP hashes instead of raw IP addresses
        'hash_ip' => false,
    ],
];
