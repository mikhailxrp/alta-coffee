<?php

declare(strict_types=1);

function getDatabaseBackupDirectory(): string
{
    return dirname(APP_CONFIG['database_path']) . '/backups';
}

function getSqliteVersion(): string
{
    $version = getDatabaseConnection()->query('SELECT sqlite_version()')->fetchColumn();

    return is_string($version) ? $version : '';
}

function isDatabaseSnapshotSupported(): bool
{
    return version_compare(getSqliteVersion(), '3.27.0', '>=');
}

function isDatabaseBackupWritable(): bool
{
    $directory = getDatabaseBackupDirectory();

    if (is_dir($directory)) {
        return is_writable($directory);
    }

    return is_writable(dirname($directory));
}

function createDatabaseSnapshot(?string $directory = null): string
{
    $targetDirectory = $directory ?? getDatabaseBackupDirectory();
    ensureDatabaseBackupDirectory($targetDirectory);
    removeExpiredDatabaseSnapshots($targetDirectory);

    $fileName = 'alta-coffee-'
        . (new DateTimeImmutable('now'))->format('Y-m-d-Hi')
        . '-'
        . bin2hex(random_bytes(4))
        . '.sqlite';
    $path = $targetDirectory . '/' . $fileName;

    // VACUUM INTO создаёт согласованную копию даже во время работы сайта.
    $pdo = getDatabaseConnection();
    $pdo->exec('VACUUM INTO ' . $pdo->quote($path));

    if (!is_file($path)) {
        throw new RuntimeException('Не удалось создать резервную копию базы данных.');
    }

    try {
        chmod($path, 0600);
    } catch (Throwable $exception) {
        error_log('Не удалось ограничить права резервной копии БД: ' . $exception->getMessage());
    }

    return $path;
}

function removeExpiredDatabaseSnapshots(?string $directory = null, int $lifetimeSeconds = 3600): void
{
    $targetDirectory = $directory ?? getDatabaseBackupDirectory();
    $files = glob($targetDirectory . '/alta-coffee-*.sqlite');
    if ($files === false) {
        return;
    }

    $now = time();
    foreach ($files as $file) {
        if (preg_match('~\Aalta-coffee-\d{4}-\d{2}-\d{2}-\d{4}-[a-f0-9]{8}\.sqlite\z~', basename($file)) !== 1) {
            continue;
        }

        if (!is_file($file) || $now - (int) filemtime($file) <= $lifetimeSeconds) {
            continue;
        }

        try {
            unlink($file);
        } catch (Throwable $exception) {
            error_log('Не удалось удалить старую резервную копию БД: ' . $exception->getMessage());
        }
    }
}

function ensureDatabaseBackupDirectory(string $directory): void
{
    if (is_dir($directory)) {
        return;
    }

    try {
        $isCreated = mkdir($directory, 0775, true);
    } catch (Throwable $exception) {
        $isCreated = false;
    }

    if (!$isCreated && !is_dir($directory)) {
        throw new RuntimeException('Не удалось создать каталог для резервных копий: ' . $directory);
    }
}
