<?php

declare(strict_types=1);

function getMailLogKindLabels(): array
{
    return [
        'order' => 'Заказ',
        'question' => 'Вопрос',
        'test' => 'Тест',
    ];
}

function addMailLogEntry(string $kind, string $recipients, string $subject, string $status, string $error = ''): void
{
    $now = (new DateTimeImmutable('now'))->format('Y-m-d H:i:s');
    $pdo = getDatabaseConnection();

    $statement = $pdo->prepare(
        'INSERT INTO mail_log (kind, recipients, subject, status, error, created_at)
        VALUES (:kind, :recipients, :subject, :status, :error, :created_at)'
    );
    $statement->execute([
        ':kind' => $kind,
        ':recipients' => $recipients,
        ':subject' => $subject,
        ':status' => $status,
        ':error' => $error,
        ':created_at' => $now,
    ]);

    $pruneStatement = $pdo->prepare(
        'DELETE FROM mail_log
        WHERE id NOT IN (
            SELECT id FROM mail_log ORDER BY id DESC LIMIT 200
        )'
    );
    $pruneStatement->execute();
}

function getRecentMailLogEntries(int $limit = 20): array
{
    $statement = getDatabaseConnection()->prepare(
        'SELECT
            id,
            kind,
            recipients,
            subject,
            status,
            error,
            created_at
        FROM mail_log
        ORDER BY id DESC
        LIMIT :limit'
    );
    $statement->bindValue(':limit', max(1, $limit), PDO::PARAM_INT);
    $statement->execute();

    return $statement->fetchAll();
}
