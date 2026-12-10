<?php

declare(strict_types=1);

function getOrderStatusLabels(): array
{
    return [
        'new' => 'Новый',
        'confirmed' => 'Подтверждён',
        'done' => 'Выдан',
        'cancelled' => 'Отменён',
    ];
}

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

function getFilteredOrders(?string $dateFilter, bool $onlyUpcoming, string $todayYmd, ?string $statusFilter): array
{
    $conditions = [];
    $params = [];

    if ($onlyUpcoming) {
        $conditions[] = 'substr(pickup_at, 1, 10) >= :today';
        $params[':today'] = $todayYmd;
    } elseif ($dateFilter !== null && $dateFilter !== '') {
        $conditions[] = 'substr(pickup_at, 1, 10) = :pickup_date';
        $params[':pickup_date'] = $dateFilter;
    }

    if ($statusFilter !== null && $statusFilter !== '') {
        $conditions[] = 'status = :status';
        $params[':status'] = $statusFilter;
    }

    $whereClause = $conditions !== [] ? 'WHERE ' . implode(' AND ', $conditions) : '';
    $sql = "SELECT
            id,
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
        FROM orders
        {$whereClause}
        ORDER BY pickup_at ASC, id ASC";

    $statement = getDatabaseConnection()->prepare($sql);
    $statement->execute($params);

    return $statement->fetchAll();
}

function findOrderById(int $id): ?array
{
    $statement = getDatabaseConnection()->prepare(
        'SELECT
            id,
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
        FROM orders
        WHERE id = :id
        LIMIT 1'
    );
    $statement->execute([':id' => $id]);
    $order = $statement->fetch();

    return is_array($order) ? $order : null;
}

function updateOrderStatus(int $id, string $status): void
{
    $now = (new DateTimeImmutable('now'))->format('Y-m-d H:i:s');
    $statement = getDatabaseConnection()->prepare(
        'UPDATE orders
        SET status = :status, updated_at = :updated_at
        WHERE id = :id'
    );
    $statement->execute([
        ':status' => $status,
        ':updated_at' => $now,
        ':id' => $id,
    ]);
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
