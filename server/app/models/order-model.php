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

function createOrder(array $data): int
{
    $now = (new DateTimeImmutable('now'))->format('Y-m-d H:i:s');
    $pdo = getDatabaseConnection();
    $statement = $pdo->prepare(
        'INSERT INTO orders (
            product_id,
            item_title,
            item_price,
            category,
            pickup_at,
            note,
            name,
            phone,
            status,
            created_at,
            updated_at
        ) VALUES (
            :product_id,
            :item_title,
            :item_price,
            :category,
            :pickup_at,
            :note,
            :name,
            :phone,
            :status,
            :created_at,
            :updated_at
        )'
    );
    $statement->execute([
        ':product_id' => $data['product_id'],
        ':item_title' => $data['item_title'],
        ':item_price' => $data['item_price'],
        ':category' => $data['category'],
        ':pickup_at' => $data['pickup_at'],
        ':note' => $data['note'],
        ':name' => $data['name'],
        ':phone' => $data['phone'],
        ':status' => 'new',
        ':created_at' => $now,
        ':updated_at' => $now,
    ]);

    return (int) $pdo->lastInsertId();
}
