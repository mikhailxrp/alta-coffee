<?php

declare(strict_types=1);

function countNewOrdersForDate(string $dateYmd): int
{
    $statement = getDatabaseConnection()->prepare(
        'SELECT COUNT(*)
        FROM orders
        WHERE status = :status AND substr(pickup_at, 1, 10) = :pickup_date'
    );
    $statement->execute([
        ':status' => 'new',
        ':pickup_date' => $dateYmd,
    ]);

    return (int) $statement->fetchColumn();
}
