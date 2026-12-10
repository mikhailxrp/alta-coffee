<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Скрипт запускается только из командной строки.\n");
}

$config = require dirname(__DIR__) . '/config/app.php';
date_default_timezone_set($config['timezone']);

require_once dirname(__DIR__) . '/app/core/database.php';

$databasePath = $config['database_path'];
foreach (array_slice($argv, 1) as $argument) {
    if (str_starts_with($argument, '--db=')) {
        $customPath = substr($argument, 5);
        if ($customPath !== '') {
            $databasePath = $customPath;
        }
    }
}

$migrationsPath = $config['migrations_path'];

if (!extension_loaded('pdo_sqlite')) {
    fwrite(STDERR, "Ошибка: не подключено расширение pdo_sqlite. Запускай PHP 8.3 из OSPanel.\n");
    exit(1);
}

if (!is_file($databasePath)) {
    fwrite(STDERR, "Ошибка: база данных не найдена: {$databasePath}. Сначала запусти server/bin/init-db.php.\n");
    exit(1);
}

if (!is_dir($migrationsPath)) {
    fwrite(STDERR, "Ошибка: каталог миграций не найден: {$migrationsPath}\n");
    exit(1);
}

$files = glob($migrationsPath . '/*.sql');
if ($files === false) {
    fwrite(STDERR, "Ошибка: не удалось прочитать каталог миграций: {$migrationsPath}\n");
    exit(1);
}

$migrationNames = array_map('basename', $files);
sort($migrationNames, SORT_STRING);

try {
    $pdo = createDatabaseConnection($databasePath);
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS schema_migrations (
            name       TEXT PRIMARY KEY,
            applied_at TEXT NOT NULL
        )'
    );

    $appliedNames = $pdo->query('SELECT name FROM schema_migrations')->fetchAll(PDO::FETCH_COLUMN);
    $appliedMap = [];
    foreach ($appliedNames as $appliedName) {
        $appliedMap[(string) $appliedName] = true;
    }

    $pendingNames = array_values(array_filter(
        $migrationNames,
        static fn(string $name): bool => !isset($appliedMap[$name])
    ));

    if ($pendingNames === []) {
        fwrite(STDOUT, "Нет новых миграций.\n");
        exit(0);
    }

    $insertStatement = $pdo->prepare(
        'INSERT INTO schema_migrations (name, applied_at) VALUES (:name, :applied_at)'
    );

    foreach ($pendingNames as $migrationName) {
        $migrationFile = $migrationsPath . '/' . $migrationName;
        $sql = file_get_contents($migrationFile);
        if ($sql === false) {
            throw new RuntimeException("Не удалось прочитать файл миграции: {$migrationName}");
        }

        $pdo->beginTransaction();
        try {
            $pdo->exec($sql);
            $insertStatement->execute([
                ':name' => $migrationName,
                ':applied_at' => date('Y-m-d H:i:s'),
            ]);
            $pdo->commit();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw new RuntimeException(
                "Миграция {$migrationName} не применена: " . $exception->getMessage(),
                0,
                $exception
            );
        }

        fwrite(STDOUT, "Применена миграция: {$migrationName}\n");
    }
} catch (Throwable $exception) {
    fwrite(STDERR, 'Ошибка миграции БД: ' . $exception->getMessage() . "\n");
    exit(1);
}
