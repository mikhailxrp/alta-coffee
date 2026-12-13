<?php

declare(strict_types=1);

function showAdminDatabaseStatus(): void
{
    $status = getDatabaseStatus();
    $hasProblems = $status['pendingNames'] !== [] || $status['missingNames'] !== [];
    $newVersionNotice = pullNewDatabaseVersionNotice((int) $status['databaseVersion'], $hasProblems);

    if ($newVersionNotice !== null) {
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
function pullNewDatabaseVersionNotice(int $currentVersion, bool $hasProblems): ?array
{
    // Пока есть неприменённые миграции или потерянные файлы, версию не запоминаем:
    // иначе уведомление о ней пропадёт, когда проблема будет устранена.
    if ($hasProblems) {
        return null;
    }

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
    $snapshotMethod = getDatabaseSnapshotMethod();

    renderAdminLayout('admin/database-backup', [
        'databasePath' => $status['databasePath'],
        'databaseSizeLabel' => $status['databaseSizeLabel'],
        'tablesCount' => $status['tablesCount'],
        'backupDirectory' => getDatabaseBackupDirectory(),
        'backupFileName' => 'alta-coffee-' . $now->format('Y-m-d-Hi') . '.sqlite',
        'sqliteVersion' => getSqliteVersion(),
        'isSnapshotSupported' => $snapshotMethod !== null,
        'snapshotMethodLabel' => getDatabaseSnapshotMethodLabel($snapshotMethod),
        'isSqlite3Available' => isSqlite3ExtensionAvailable(),
        'isBackupWritable' => isDatabaseBackupWritable(),
        'csrfToken' => getCsrfToken(),
    ], 'Резервная копия БД — Админка Альта-Кофе', 'database');
}

function downloadAdminDatabaseBackup(): void
{
    if (!isDatabaseSnapshotSupported()) {
        setFlashMessage(
            'error',
            'Для копии нужна SQLite 3.27+ или PHP-расширение sqlite3. На сервере: SQLite '
                . getSqliteVersion() . ', расширения sqlite3 нет.'
        );
        redirect('/admin/database/backup', 303);
    }

    try {
        $snapshotPath = createDatabaseSnapshot();
    } catch (Throwable $exception) {
        error_log('Не удалось создать резервную копию БД: ' . $exception->getMessage());
        setFlashMessage('error', 'Не удалось создать резервную копию базы. Попробуй ещё раз.');
        redirect('/admin/database/backup', 303);
    }

    $snapshotSize = filesize($snapshotPath);
    $stream = $snapshotSize !== false ? fopen($snapshotPath, 'rb') : false;
    if ($snapshotSize === false || $stream === false) {
        removeTemporarySnapshot($snapshotPath);
        setFlashMessage('error', 'Не удалось подготовить файл копии. Попробуй ещё раз.');
        redirect('/admin/database/backup', 303);
    }

    register_shutdown_function(static function () use ($snapshotPath): void {
        removeTemporarySnapshot($snapshotPath);
    });

    session_write_close();

    $fileName = 'alta-coffee-' . (new DateTimeImmutable('now'))->format('Y-m-d-Hi') . '.sqlite';

    header('Content-Type: application/vnd.sqlite3');
    header('Content-Disposition: attachment; filename="' . $fileName . '"');
    header('Content-Length: ' . (string) $snapshotSize);
    header('Cache-Control: no-cache, no-store, must-revalidate');
    header('X-Content-Type-Options: nosniff');

    fpassthru($stream);
    fclose($stream);
}

function removeTemporarySnapshot(string $snapshotPath): void
{
    if (!is_file($snapshotPath)) {
        return;
    }

    try {
        unlink($snapshotPath);
    } catch (Throwable $exception) {
        error_log('Не удалось удалить временную резервную копию БД: ' . $exception->getMessage());
    }
}
