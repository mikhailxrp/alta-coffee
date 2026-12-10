<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Скрипт запускается только из командной строки.\n");
}

$config = require dirname(__DIR__) . '/config/app.php';
date_default_timezone_set($config['timezone']);

require_once dirname(__DIR__) . '/app/core/database.php';
require_once dirname(__DIR__) . '/database/seed.php';

$isReset = in_array('--reset', array_slice($argv, 1), true);
$databasePath = $config['database_path'];
$schemaPath = $config['schema_path'];

if (!extension_loaded('pdo_sqlite')) {
    fwrite(STDERR, "Ошибка: не подключено расширение pdo_sqlite. Запускай PHP 8.3 из OSPanel.\n");
    exit(1);
}

if (!is_file($schemaPath)) {
    fwrite(STDERR, "Ошибка: файл схемы не найден: {$schemaPath}\n");
    exit(1);
}

if (is_file($databasePath)) {
    if (!$isReset) {
        fwrite(STDOUT, "База данных уже существует: {$databasePath}\n");
        fwrite(STDOUT, "Для пересоздания запусти с флагом --reset.\n");
        exit(0);
    }

    foreach ([$databasePath, $databasePath . '-wal', $databasePath . '-shm'] as $file) {
        if (is_file($file) && !unlink($file)) {
            fwrite(STDERR, "Ошибка: не удалось удалить файл {$file}\n");
            exit(1);
        }
    }
}

$storageDirectory = dirname($databasePath);
if (!is_dir($storageDirectory) && !mkdir($storageDirectory, 0775, true) && !is_dir($storageDirectory)) {
    fwrite(STDERR, "Ошибка: не удалось создать каталог {$storageDirectory}\n");
    exit(1);
}

$schemaSql = file_get_contents($schemaPath);
if ($schemaSql === false) {
    fwrite(STDERR, "Ошибка: не удалось прочитать схему {$schemaPath}\n");
    exit(1);
}

try {
    $pdo = createDatabaseConnection($databasePath);
    $pdo->exec($schemaSql);
    seedDatabase($pdo);
} catch (Throwable $exception) {
    fwrite(STDERR, 'Ошибка инициализации БД: ' . $exception->getMessage() . "\n");
    exit(1);
}

$action = $isReset ? 'пересоздана' : 'создана';
fwrite(STDOUT, "База данных {$action} и заполнена: {$databasePath}\n");
