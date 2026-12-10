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
