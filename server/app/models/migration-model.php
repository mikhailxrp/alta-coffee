<?php

declare(strict_types=1);

function getAppliedMigrations(): array
{
    $statement = getDatabaseConnection()->query(
        'SELECT name, applied_at
        FROM schema_migrations
        ORDER BY name ASC'
    );

    return $statement->fetchAll();
}

function countDatabaseTables(): int
{
    $statement = getDatabaseConnection()->query(
        "SELECT COUNT(*)
        FROM sqlite_master
        WHERE type = 'table' AND name NOT LIKE 'sqlite_%'"
    );

    return (int) $statement->fetchColumn();
}
