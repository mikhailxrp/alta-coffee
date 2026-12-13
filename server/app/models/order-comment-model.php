<?php

declare(strict_types=1);

function getOrderComments(int $orderId): array
{
    $statement = getDatabaseConnection()->prepare(
        'SELECT id, order_id, admin_id, author_login, body, created_at
        FROM order_comments
        WHERE order_id = :order_id
        ORDER BY created_at ASC, id ASC'
    );
    $statement->execute([':order_id' => $orderId]);

    return $statement->fetchAll();
}

function createOrderComment(int $orderId, ?int $adminId, string $authorLogin, string $body): int
{
    $pdo = getDatabaseConnection();
    $statement = $pdo->prepare(
        'INSERT INTO order_comments (order_id, admin_id, author_login, body, created_at)
        VALUES (:order_id, :admin_id, :author_login, :body, :created_at)'
    );
    $statement->execute([
        ':order_id' => $orderId,
        ':admin_id' => $adminId,
        ':author_login' => $authorLogin,
        ':body' => $body,
        ':created_at' => (new DateTimeImmutable('now'))->format('Y-m-d H:i:s'),
    ]);

    return (int) $pdo->lastInsertId();
}
