<?php

declare(strict_types=1);

function load_config(): array
{
    static $config = null;
    if ($config !== null) {
        return $config;
    }

    $defaults = [
        'app_name' => 'phplink',
        'base_url' => '',
        'driver' => 'sqlite',
        'sqlite' => [
            'path' => __DIR__ . '/../phplink.db',
        ],
        'mysql' => [
            'host' => '127.0.0.1',
            'port' => 3306,
            'database' => '',
            'username' => '',
            'password' => '',
            'charset' => 'utf8mb4',
        ],
        'session' => [
            'name' => 'phplink_session',
            'lifetime' => 60 * 60 * 24 * 7,
        ],
        'privacy' => [
            'hash_ip' => false,
        ],
    ];

    $localConfig = __DIR__ . '/../config.php';
    $exampleConfig = __DIR__ . '/../config.example.php';

    if (is_file($localConfig)) {
        $loaded = require $localConfig;
        $config = is_array($loaded) ? array_replace_recursive($defaults, $loaded) : $defaults;
    } elseif (is_file($exampleConfig)) {
        $loaded = require $exampleConfig;
        $config = is_array($loaded) ? array_replace_recursive($defaults, $loaded) : $defaults;
    } else {
        $config = $defaults;
    }

    return $config;
}

function get_db(array $config): PDO
{
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    $driver = strtolower((string) ($config['driver'] ?? 'sqlite'));

    if ($driver === 'mysql') {
        $mysql = $config['mysql'] ?? [];
        $host = (string) ($mysql['host'] ?? '127.0.0.1');
        $port = (int) ($mysql['port'] ?? 3306);
        $database = (string) ($mysql['database'] ?? '');
        $username = (string) ($mysql['username'] ?? '');
        $password = (string) ($mysql['password'] ?? '');
        $charset = (string) ($mysql['charset'] ?? 'utf8mb4');

        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $host, $port, $database, $charset);
        $pdo = new PDO($dsn, $username, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    } else {
        $path = (string) ($config['sqlite']['path'] ?? (__DIR__ . '/../phplink.db'));
        $pdo = new PDO('sqlite:' . $path, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $pdo->exec('PRAGMA journal_mode = WAL');
        $pdo->exec('PRAGMA foreign_keys = ON');
        $pdo->exec('PRAGMA busy_timeout = 5000');
    }

    bootstrap_schema($pdo, $driver);
    return $pdo;
}

function bootstrap_schema(PDO $pdo, string $driver): void
{
    if ($driver === 'mysql') {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `users` (
              `id` CHAR(36) NOT NULL,
              `email` VARCHAR(255) NOT NULL,
              `password_hash` VARCHAR(255) NOT NULL,
              `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
              PRIMARY KEY (`id`),
              UNIQUE KEY `uq_users_email` (`email`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `links` (
              `id` CHAR(36) NOT NULL,
              `original_url` TEXT NOT NULL,
              `short_code` VARCHAR(32) NOT NULL,
              `user_id` CHAR(36) DEFAULT NULL,
              `clicks` INT UNSIGNED NOT NULL DEFAULT 0,
              `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
              PRIMARY KEY (`id`),
              UNIQUE KEY `uq_links_short_code` (`short_code`),
              KEY `idx_links_user_id` (`user_id`),
              CONSTRAINT `fk_links_user_id`
                FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
                ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `analytics` (
              `id` CHAR(36) NOT NULL,
              `link_id` CHAR(36) NOT NULL,
              `os` VARCHAR(64) DEFAULT NULL,
              `os_version` VARCHAR(64) DEFAULT NULL,
              `browser` VARCHAR(64) DEFAULT NULL,
              `browser_version` VARCHAR(64) DEFAULT NULL,
              `device_type` VARCHAR(32) DEFAULT NULL,
              `referrer` VARCHAR(512) DEFAULT NULL,
              `ip` VARCHAR(64) DEFAULT NULL,
              `country` VARCHAR(64) DEFAULT NULL,
              `city` VARCHAR(128) DEFAULT NULL,
              `isp` VARCHAR(255) DEFAULT NULL,
              `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
              PRIMARY KEY (`id`),
              KEY `idx_analytics_link_id` (`link_id`),
              KEY `idx_analytics_created_at` (`created_at`),
              CONSTRAINT `fk_analytics_link_id`
                FOREIGN KEY (`link_id`) REFERENCES `links` (`id`)
                ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
        return;
    }

    $pdo->exec('
        CREATE TABLE IF NOT EXISTS users (
            id TEXT PRIMARY KEY,
            email TEXT UNIQUE NOT NULL,
            password_hash TEXT NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );

        CREATE TABLE IF NOT EXISTS links (
            id TEXT PRIMARY KEY,
            original_url TEXT NOT NULL,
            short_code TEXT UNIQUE NOT NULL,
            user_id TEXT,
            clicks INTEGER DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
        );

        CREATE TABLE IF NOT EXISTS analytics (
            id TEXT PRIMARY KEY,
            link_id TEXT NOT NULL,
            os TEXT,
            os_version TEXT,
            browser TEXT,
            browser_version TEXT,
            device_type TEXT,
            referrer TEXT,
            ip TEXT,
            country TEXT,
            city TEXT,
            isp TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (link_id) REFERENCES links(id) ON DELETE CASCADE
        );

        CREATE INDEX IF NOT EXISTS idx_links_short_code ON links(short_code);
        CREATE INDEX IF NOT EXISTS idx_links_user_id ON links(user_id);
        CREATE INDEX IF NOT EXISTS idx_analytics_link_id ON analytics(link_id);
        CREATE INDEX IF NOT EXISTS idx_analytics_created_at ON analytics(created_at);
    ');
}
