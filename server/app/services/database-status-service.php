<?php

declare(strict_types=1);

function getMigrationDescriptions(): array
{
    static $descriptions = null;

    if ($descriptions === null) {
        $descriptions = require dirname(__DIR__, 2) . '/config/migrations.php';
    }

    return $descriptions;
}

function getDatabaseStatus(): array
{
    $descriptions = getMigrationDescriptions();
    $appliedMap = [];
    foreach (getAppliedMigrations() as $migration) {
        $appliedMap[(string) $migration['name']] = (string) $migration['applied_at'];
    }

    $migrationFiles = glob(APP_CONFIG['migrations_path'] . '/*.sql');
    $migrationFiles = $migrationFiles === false ? [] : $migrationFiles;
    sort($migrationFiles, SORT_STRING);

    $fileNames = [];
    $migrations = [];
    $pendingNames = [];
    $appliedCount = 0;
    $databaseVersion = 0;

    foreach ($migrationFiles as $filePath) {
        $fileName = basename($filePath);
        $fileNames[$fileName] = true;
        $number = getMigrationNumber($fileName);
        $isApplied = array_key_exists($fileName, $appliedMap);

        if ($isApplied) {
            $appliedCount++;
            $databaseVersion = max($databaseVersion, $number);
        } else {
            $pendingNames[] = $fileName;
        }

        $migrations[] = buildMigrationRow(
            $fileName,
            $number,
            $isApplied,
            (string) ($appliedMap[$fileName] ?? ''),
            $descriptions
        );
    }

    $missingNames = [];
    foreach ($appliedMap as $fileName => $appliedAt) {
        if (isset($fileNames[$fileName])) {
            continue;
        }

        $missingNames[] = $fileName;
        $migrations[] = [
            'name' => $fileName,
            'number_label' => '—',
            'title' => 'Файла нет на диске',
            'description' => 'Миграция записана в журнале, но файл удалён из server/database/migrations/.',
            'is_applied' => true,
            'is_missing' => true,
            'applied_at_label' => formatMigrationAppliedAt($appliedAt),
        ];
    }

    $databaseSize = is_file(APP_CONFIG['database_path']) ? filesize(APP_CONFIG['database_path']) : false;
    $notices = [];

    if ($pendingNames !== []) {
        $notices[] = [
            'type' => 'error',
            'message' => 'Есть неприменённые миграции: ' . implode(', ', $pendingNames)
                . '. Запусти php server/bin/migrate.php — версия БД обновится.',
        ];
    }

    if ($missingNames !== []) {
        $notices[] = [
            'type' => 'error',
            'message' => 'В журнале есть миграции без файлов на диске: ' . implode(', ', $missingNames) . '.',
        ];
    }

    if ($notices === []) {
        $notices[] = [
            'type' => 'success',
            'message' => 'Все миграции применены, схема БД актуальна.',
        ];
    }

    return [
        'databaseVersionLabel' => $databaseVersion > 0 ? (string) $databaseVersion : '—',
        'appliedCount' => $appliedCount,
        'totalCount' => count($migrationFiles),
        'pendingNames' => $pendingNames,
        'missingNames' => $missingNames,
        'notices' => $notices,
        'migrations' => $migrations,
        'tablesCount' => countDatabaseTables(),
        'databasePath' => APP_CONFIG['database_path'],
        'databaseSizeLabel' => formatDatabaseSize($databaseSize === false ? 0 : $databaseSize),
    ];
}

function buildMigrationRow(
    string $fileName,
    int $number,
    bool $isApplied,
    string $appliedAt,
    array $descriptions
): array {
    $description = $descriptions[$fileName] ?? [];

    return [
        'name' => $fileName,
        'number_label' => $number > 0 ? str_pad((string) $number, 3, '0', STR_PAD_LEFT) : '—',
        'title' => (string) ($description['title'] ?? 'Без описания'),
        'description' => (string) ($description['description'] ?? ''),
        'is_applied' => $isApplied,
        'is_missing' => false,
        'applied_at_label' => $isApplied ? formatMigrationAppliedAt($appliedAt) : '',
    ];
}

function getMigrationNumber(string $fileName): int
{
    if (preg_match('~\A(\d{3})-~', $fileName, $matches) !== 1) {
        return 0;
    }

    return (int) $matches[1];
}

function formatMigrationAppliedAt(string $appliedAt): string
{
    $parsed = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $appliedAt);
    if ($parsed === false) {
        return $appliedAt;
    }

    return $parsed->format('d.m.Y H:i');
}

function formatDatabaseSize(int $bytes): string
{
    if ($bytes < 1024) {
        return $bytes . ' Б';
    }

    if ($bytes < 1024 * 1024) {
        return number_format($bytes / 1024, 1, ',', ' ') . ' КБ';
    }

    return number_format($bytes / (1024 * 1024), 2, ',', ' ') . ' МБ';
}
