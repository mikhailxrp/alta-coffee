<?php

declare(strict_types=1);

function countSubscribers(): int
{
    $statement = getDatabaseConnection()->prepare(
        'SELECT COUNT(*) FROM subscribers WHERE unsubscribed_at IS NULL'
    );
    $statement->execute();

    return (int) $statement->fetchColumn();
}

function getAllSubscribers(?string $statusFilter = null): array
{
    $whereClause = '';
    if ($statusFilter === 'active') {
        $whereClause = 'WHERE unsubscribed_at IS NULL';
    } elseif ($statusFilter === 'unsubscribed') {
        $whereClause = 'WHERE unsubscribed_at IS NOT NULL';
    }

    $statement = getDatabaseConnection()->prepare(
        "SELECT
            id,
            email,
            unsubscribe_token,
            unsubscribed_at,
            created_at
        FROM subscribers
        {$whereClause}
        ORDER BY created_at DESC, id DESC"
    );
    $statement->execute();

    return $statement->fetchAll();
}

function getSubscriberCountsByStatus(): array
{
    $statement = getDatabaseConnection()->prepare(
        'SELECT
            COUNT(*) AS total,
            SUM(CASE WHEN unsubscribed_at IS NULL THEN 1 ELSE 0 END) AS active,
            SUM(CASE WHEN unsubscribed_at IS NOT NULL THEN 1 ELSE 0 END) AS unsubscribed
        FROM subscribers'
    );
    $statement->execute();
    $row = $statement->fetch();

    return [
        'all' => (int) ($row['total'] ?? 0),
        'active' => (int) ($row['active'] ?? 0),
        'unsubscribed' => (int) ($row['unsubscribed'] ?? 0),
    ];
}

function findSubscriberByUnsubscribeToken(string $token): ?array
{
    $statement = getDatabaseConnection()->prepare(
        'SELECT
            id,
            email,
            unsubscribe_token,
            unsubscribed_at,
            created_at
        FROM subscribers
        WHERE unsubscribe_token = :token
        LIMIT 1'
    );
    $statement->execute([':token' => $token]);
    $subscriber = $statement->fetch();

    return is_array($subscriber) ? $subscriber : null;
}

function markSubscriberUnsubscribedByToken(string $token): bool
{
    $subscriber = findSubscriberByUnsubscribeToken($token);
    if ($subscriber === null) {
        return false;
    }

    if ($subscriber['unsubscribed_at'] === null) {
        $now = (new DateTimeImmutable('now'))->format('Y-m-d H:i:s');
        $statement = getDatabaseConnection()->prepare(
            'UPDATE subscribers
            SET unsubscribed_at = :unsubscribed_at
            WHERE id = :id AND unsubscribed_at IS NULL'
        );
        $statement->execute([
            ':unsubscribed_at' => $now,
            ':id' => (int) $subscriber['id'],
        ]);
    }

    return true;
}

function createSubscriberIfNotExists(string $email): void
{
    $pdo = getDatabaseConnection();
    $findStatement = $pdo->prepare(
        'SELECT id, unsubscribe_token, unsubscribed_at
        FROM subscribers
        WHERE email = :email
        LIMIT 1'
    );
    $findStatement->execute([':email' => $email]);
    $existing = $findStatement->fetch();

    if (is_array($existing)) {
        $token = (string) ($existing['unsubscribe_token'] ?? '');
        if ($existing['unsubscribed_at'] !== null || $token === '') {
            $updateStatement = $pdo->prepare(
                'UPDATE subscribers
                SET
                    unsubscribed_at = NULL,
                    unsubscribe_token = :token
                WHERE id = :id'
            );
            $updateStatement->execute([
                ':token' => $token !== '' ? $token : bin2hex(random_bytes(16)),
                ':id' => (int) $existing['id'],
            ]);
        }

        return;
    }

    $now = (new DateTimeImmutable('now'))->format('Y-m-d H:i:s');
    $insertStatement = $pdo->prepare(
        'INSERT OR IGNORE INTO subscribers (email, unsubscribe_token, unsubscribed_at, created_at)
        VALUES (:email, :unsubscribe_token, NULL, :created_at)'
    );
    $insertStatement->execute([
        ':email' => $email,
        ':unsubscribe_token' => bin2hex(random_bytes(16)),
        ':created_at' => $now,
    ]);
}
