<?php

declare(strict_types=1);

function countRecentLoginAttempts(string $ip, int $windowMinutes = 15): int
{
    $since = (new DateTimeImmutable('-' . $windowMinutes . ' minutes'))->format('Y-m-d H:i:s');
    $statement = getDatabaseConnection()->prepare(
        'SELECT COUNT(*)
        FROM login_attempts
        WHERE ip = :ip AND attempted_at >= :since'
    );
    $statement->execute([
        ':ip' => $ip,
        ':since' => $since,
    ]);

    return (int) $statement->fetchColumn();
}

function recordFailedLoginAttempt(string $ip): void
{
    $now = (new DateTimeImmutable('now'))->format('Y-m-d H:i:s');
    $statement = getDatabaseConnection()->prepare(
        'INSERT INTO login_attempts (ip, attempted_at)
        VALUES (:ip, :attempted_at)'
    );
    $statement->execute([
        ':ip' => $ip,
        ':attempted_at' => $now,
    ]);
}

function clearLoginAttemptsForIp(string $ip): void
{
    $statement = getDatabaseConnection()->prepare(
        'DELETE FROM login_attempts
        WHERE ip = :ip'
    );
    $statement->execute([':ip' => $ip]);
}

function pruneOldLoginAttempts(int $windowMinutes = 15): void
{
    $cutoff = (new DateTimeImmutable('-' . $windowMinutes . ' minutes'))->format('Y-m-d H:i:s');
    $statement = getDatabaseConnection()->prepare(
        'DELETE FROM login_attempts
        WHERE attempted_at < :cutoff'
    );
    $statement->execute([':cutoff' => $cutoff]);
}
