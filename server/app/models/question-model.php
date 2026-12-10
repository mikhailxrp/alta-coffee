<?php

declare(strict_types=1);

function getQuestionStatusLabels(): array
{
    return [
        'new' => 'Новый',
        'answered' => 'Отвечен',
    ];
}

function countNewQuestions(): int
{
    $statement = getDatabaseConnection()->prepare(
        'SELECT COUNT(*)
        FROM questions
        WHERE status = :status'
    );
    $statement->execute([':status' => 'new']);

    return (int) $statement->fetchColumn();
}

function getQuestionsByStatus(?string $statusFilter): array
{
    if ($statusFilter !== null && $statusFilter !== '') {
        $statement = getDatabaseConnection()->prepare(
            'SELECT
                id,
                name,
                contact,
                message,
                status,
                created_at,
                updated_at
            FROM questions
            WHERE status = :status
            ORDER BY created_at DESC, id DESC'
        );
        $statement->execute([':status' => $statusFilter]);

        return $statement->fetchAll();
    }

    $statement = getDatabaseConnection()->prepare(
        'SELECT
            id,
            name,
            contact,
            message,
            status,
            created_at,
            updated_at
        FROM questions
        ORDER BY created_at DESC, id DESC'
    );
    $statement->execute();

    return $statement->fetchAll();
}

function getQuestionCountsByStatus(): array
{
    $counts = [
        'all' => 0,
        'new' => 0,
        'answered' => 0,
    ];

    $statement = getDatabaseConnection()->prepare(
        'SELECT status, COUNT(*) AS total
        FROM questions
        GROUP BY status'
    );
    $statement->execute();

    foreach ($statement->fetchAll() as $row) {
        $status = (string) $row['status'];
        $total = (int) $row['total'];
        $counts['all'] += $total;
        if (array_key_exists($status, $counts)) {
            $counts[$status] = $total;
        }
    }

    return $counts;
}

function findQuestionById(int $id): ?array
{
    $statement = getDatabaseConnection()->prepare(
        'SELECT
            id,
            name,
            contact,
            message,
            status,
            created_at,
            updated_at
        FROM questions
        WHERE id = :id
        LIMIT 1'
    );
    $statement->execute([':id' => $id]);
    $question = $statement->fetch();

    return is_array($question) ? $question : null;
}

function updateQuestionStatus(int $id, string $status): void
{
    $now = (new DateTimeImmutable('now'))->format('Y-m-d H:i:s');
    $statement = getDatabaseConnection()->prepare(
        'UPDATE questions
        SET status = :status, updated_at = :updated_at
        WHERE id = :id'
    );
    $statement->execute([
        ':status' => $status,
        ':updated_at' => $now,
        ':id' => $id,
    ]);
}

function createQuestion(array $data): int
{
    $now = (new DateTimeImmutable('now'))->format('Y-m-d H:i:s');
    $pdo = getDatabaseConnection();
    $statement = $pdo->prepare(
        'INSERT INTO questions (
            name,
            contact,
            message,
            status,
            created_at,
            updated_at
        ) VALUES (
            :name,
            :contact,
            :message,
            :status,
            :created_at,
            :updated_at
        )'
    );
    $statement->execute([
        ':name' => $data['name'],
        ':contact' => $data['contact'],
        ':message' => $data['message'],
        ':status' => 'new',
        ':created_at' => $now,
        ':updated_at' => $now,
    ]);

    return (int) $pdo->lastInsertId();
}
