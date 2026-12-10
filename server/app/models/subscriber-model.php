<?php

declare(strict_types=1);

function countSubscribers(): int
{
    $statement = getDatabaseConnection()->prepare('SELECT COUNT(*) FROM subscribers');
    $statement->execute();

    return (int) $statement->fetchColumn();
}

function getAllSubscribers(): array
{
    $statement = getDatabaseConnection()->prepare(
        'SELECT
            id,
            email,
            created_at
        FROM subscribers
        ORDER BY created_at DESC, id DESC'
    );
    $statement->execute();

    return $statement->fetchAll();
}

function createSubscriberIfNotExists(string $email): void
{
    $now = (new DateTimeImmutable('now'))->format('Y-m-d H:i:s');
    $statement = getDatabaseConnection()->prepare(
        'INSERT OR IGNORE INTO subscribers (email, created_at)
        VALUES (:email, :created_at)'
    );
    $statement->execute([
        ':email' => $email,
        ':created_at' => $now,
    ]);
}
