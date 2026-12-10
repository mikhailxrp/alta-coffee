<?php

declare(strict_types=1);

function createDatabaseConnection(string $databasePath): PDO
{
    $pdo = new PDO('sqlite:' . $databasePath, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    $pdo->exec('PRAGMA foreign_keys = ON;');
    $pdo->exec('PRAGMA busy_timeout = 5000;');

    return $pdo;
}

function getDatabaseConnection(): PDO
{
    static $connection = null;

    if ($connection instanceof PDO) {
        return $connection;
    }

    $databasePath = APP_CONFIG['database_path'];
    if (!is_file($databasePath)) {
        throw new RuntimeException('База данных не найдена. Запусти server/bin/init-db.php');
    }

    $connection = createDatabaseConnection($databasePath);

    return $connection;
}
