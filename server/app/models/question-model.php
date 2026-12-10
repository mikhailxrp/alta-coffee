<?php

declare(strict_types=1);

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
