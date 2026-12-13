<?php

declare(strict_types=1);

function showAdminDatabaseStatus(): void
{
    $status = getDatabaseStatus();
    $newVersionNotice = pullNewDatabaseVersionNotice((int) $status['databaseVersion']);

    if ($newVersionNotice !== null && $status['pendingNames'] === [] && $status['missingNames'] === []) {
        array_unshift($status['notices'], $newVersionNotice);
    }

    renderAdminLayout(
        'admin/database',
        $status,
        'База данных — Админка Альта-Кофе',
        'database'
    );
}

/**
 * Показывает успех один раз — только если версия БД выросла с прошлого просмотра.
 */
function pullNewDatabaseVersionNotice(int $currentVersion): ?array
{
    $hasSeenVersion = isset($_SESSION['admin_database_seen_version']);
    $seenVersion = $hasSeenVersion ? (int) $_SESSION['admin_database_seen_version'] : 0;
    $_SESSION['admin_database_seen_version'] = $currentVersion;

    if (!$hasSeenVersion || $currentVersion <= $seenVersion) {
        return null;
    }

    return [
        'type' => 'success',
        'message' => 'Применены новые миграции — версия БД ' . $currentVersion . '.',
    ];
}

function showAdminDatabaseBackup(): void
{
    $status = getDatabaseStatus();
    $now = new DateTimeImmutable('now');

    renderAdminLayout('admin/database-backup', [
        'databasePath' => $status['databasePath'],
        'databaseSizeLabel' => $status['databaseSizeLabel'],
        'tablesCount' => $status['tablesCount'],
        'backupDirectory' => getDatabaseBackupDirectory(),
        'backupFileName' => 'alta-coffee-' . $now->format('Y-m-d-Hi') . '.sqlite',
        'isBackupWritable' => isDatabaseBackupWritable(),
    ], 'Резервная копия БД — Админка Альта-Кофе', 'database');
}

function downloadAdminDatabaseBackup(): void
{
    session_write_close();

    $snapshotPath = createDatabaseSnapshot();
    register_shutdown_function(static function () use ($snapshotPath): void {
        if (!is_file($snapshotPath)) {
            return;
        }

        try {
            unlink($snapshotPath);
        } catch (Throwable $exception) {
            error_log('Не удалось удалить временную резервную копию БД: ' . $exception->getMessage());
        }
    });

    $fileName = 'alta-coffee-' . (new DateTimeImmutable('now'))->format('Y-m-d-Hi') . '.sqlite';

    header('Content-Type: application/vnd.sqlite3');
    header('Content-Disposition: attachment; filename="' . $fileName . '"');
    header('Content-Length: ' . (string) filesize($snapshotPath));
    header('Cache-Control: no-cache, no-store, must-revalidate');
    header('X-Content-Type-Options: nosniff');

    $stream = fopen($snapshotPath, 'rb');
    if ($stream === false) {
        throw new RuntimeException('Не удалось открыть резервную копию базы данных.');
    }

    fpassthru($stream);
    fclose($stream);
}
