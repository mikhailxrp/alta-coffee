<?php

declare(strict_types=1);

return [
    'timezone' => 'Europe/Moscow',
    'root_path' => dirname(__DIR__, 2),
    'templates_path' => dirname(__DIR__) . '/templates',
    'database_path' => dirname(__DIR__) . '/storage/database.sqlite',
    'schema_path' => dirname(__DIR__) . '/database/schema.sql',
    'migrations_path' => dirname(__DIR__) . '/database/migrations',
    'mail_secret_key_path' => dirname(__DIR__) . '/storage/mail-secret.key',
    'log_path' => dirname(__DIR__) . '/storage/logs/app.log',
    'site_url' => 'https://landing.nakode.online',
    'drinks_visible_limit' => 6,
    'pickup' => [
        'step_minutes' => 15,
        'prep_minutes' => [
            'drinks' => 15,
            'beans' => 30,
            'merch' => 30,
        ],
        'max_days_ahead' => 7,
    ],
    'product_button_labels' => [
        'drinks' => 'Забрать с собой',
        'beans' => 'Отложить пачку',
        'merch' => 'Отложить',
    ],
    'auth' => [
        'max_login_attempts' => 5,
        'lockout_minutes' => 15,
        'idle_timeout_seconds' => 30 * 60,
        'absolute_timeout_seconds' => 8 * 60 * 60,
    ],
    'public_form_limits' => [
        'window_seconds' => 15 * 60,
        'order' => 5,
        'question' => 3,
        'subscribe' => 5,
    ],
    'admin_live_poll_seconds' => 15,
    'campaign_batch_size' => 20,
    'campaign_batch_pause_ms' => 1000,
    'asset_bundles' => [
        'assets/css/main.css' => 'assets/build/main.css',
        'assets/js/main.js' => 'assets/build/main.js',
        'assets/css/admin.css' => 'assets/build/admin.css',
        'assets/js/admin.js' => 'assets/build/admin.js',
        'assets/css/editor.css' => 'assets/build/editor.css',
        'assets/js/editor.js' => 'assets/build/editor.js',
    ],
];
