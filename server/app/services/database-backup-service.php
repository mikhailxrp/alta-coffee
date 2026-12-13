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

/**
 * Способ создания копии: VACUUM INTO (SQLite 3.27+) или SQLite3::backup()
 * (расширение sqlite3, работает и на более старой SQLite). null — копию сделать нечем.
 */
function getDatabaseSnapshotMethod(): ?string
{
    if (version_compare(getSqliteVersion(), '3.27.0', '>=')) {
        return 'vacuum';
    }

    if (class_exists('SQLite3') && method_exists('SQLite3', 'backup')) {
        return 'backup-api';
    }

    return null;
}

function getDatabaseSnapshotMethodLabel(?string $method): string
{
    return match ($method) {
        'vacuum' => 'командой VACUUM INTO',
        'backup-api' => 'через SQLite Online Backup API (SQLite3::backup)',
        default => '',
    };
}

function isDatabaseSnapshotSupported(): bool
{
    return getDatabaseSnapshotMethod() !== null;
}

function isSqlite3ExtensionAvailable(): bool
{
    return class_exists('SQLite3');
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

    $method = getDatabaseSnapshotMethod();

    try {
        // Оба способа дают согласованную копию даже во время работы сайта.
        if ($method === 'vacuum') {
            $pdo = getDatabaseConnection();
            $pdo->exec('VACUUM INTO ' . $pdo->quote($path));
        } elseif ($method === 'backup-api') {
            copyDatabaseWithBackupApi(APP_CONFIG['database_path'], $path);
        } else {
            throw new RuntimeException('Нет способа создать копию: нужна SQLite 3.27+ или расширение sqlite3.');
        }

        if (!is_file($path)) {
            throw new RuntimeException('Не удалось создать резервную копию базы данных.');
        }
    } catch (Throwable $exception) {
        if (is_file($path)) {
            try {
                unlink($path);
            } catch (Throwable $unlinkException) {
                error_log('Не удалось удалить неполную резервную копию БД: ' . $unlinkException->getMessage());
            }
        }

        throw $exception;
    }

    try {
        chmod($path, 0600);
    } catch (Throwable $exception) {
        error_log('Не удалось ограничить права резервной копии БД: ' . $exception->getMessage());
    }

    return $path;
}

/**
 * Копия через Online Backup API SQLite: работает на SQLite старше 3.27,
 * где нет VACUUM INTO. Источник открывается без флага CREATE — пустая БД не создастся.
 */
function copyDatabaseWithBackupApi(string $sourcePath, string $targetPath): void
{
    $source = new SQLite3($sourcePath, SQLITE3_OPEN_READWRITE);
    $target = null;

    try {
        $source->enableExceptions(true);
        $source->busyTimeout(5000);

        $target = new SQLite3($targetPath, SQLITE3_OPEN_READWRITE | SQLITE3_OPEN_CREATE);
        $target->enableExceptions(true);

        if (!$source->backup($target)) {
            throw new RuntimeException('SQLite3::backup() вернул ошибку: ' . $source->lastErrorMsg());
        }
    } finally {
        if ($target instanceof SQLite3) {
            $target->close();
        }
        $source->close();
    }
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
