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

$arguments = array_slice($argv, 1);
$isReset = in_array('--reset', $arguments, true);
$databasePath = $config['database_path'];
foreach ($arguments as $argument) {
    if (str_starts_with($argument, '--db=')) {
        $customPath = substr($argument, 5);
        if ($customPath !== '') {
            $databasePath = $customPath;
        }
    }
}

$schemaPath = $config['schema_path'];
$migrationsPath = $config['migrations_path'];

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

function recordAppliedMigrations(PDO $pdo, string $migrationsPath): void
{
    if (!is_dir($migrationsPath)) {
        return;
    }

    $files = glob($migrationsPath . '/*.sql');
    if ($files === false || $files === []) {
        return;
    }

    $migrationNames = array_map('basename', $files);
    sort($migrationNames, SORT_STRING);

    $now = date('Y-m-d H:i:s');
    $statement = $pdo->prepare(
        'INSERT INTO schema_migrations (name, applied_at) VALUES (:name, :applied_at)'
    );

    foreach ($migrationNames as $migrationName) {
        $statement->execute([
            ':name' => $migrationName,
            ':applied_at' => $now,
        ]);
    }
}

try {
    $pdo = createDatabaseConnection($databasePath);
    $pdo->exec($schemaSql);
    seedDatabase($pdo);
    recordAppliedMigrations($pdo, $migrationsPath);
} catch (Throwable $exception) {
    fwrite(STDERR, 'Ошибка инициализации БД: ' . $exception->getMessage() . "\n");
    exit(1);
}

$action = $isReset ? 'пересоздана' : 'создана';
fwrite(STDOUT, "База данных {$action} и заполнена: {$databasePath}\n");
