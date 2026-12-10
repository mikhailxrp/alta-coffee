<?php

declare(strict_types=1);

return [
    'timezone' => 'Europe/Moscow',
    'root_path' => dirname(__DIR__, 2),
    'templates_path' => dirname(__DIR__) . '/templates',
    'log_path' => dirname(__DIR__) . '/storage/logs/app.log',
    'asset_bundles' => [
        'assets/css/main.css' => 'assets/build/main.css',
        'assets/js/main.js' => 'assets/build/main.js',
    ],
];
