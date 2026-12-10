<?php

declare(strict_types=1);

function getAllowedProductCategories(): array
{
    return ['drinks', 'beans', 'merch'];
}

function getPublishedProducts(): array
{
    $statement = getDatabaseConnection()->prepare(
        'SELECT
            id,
            category,
            title,
            badge,
            variant,
            description,
            price,
            image_path,
            image_alt,
            image_width,
            image_height,
            sort_order
        FROM products
        WHERE is_published = :is_published
        ORDER BY sort_order, id'
    );
    $statement->execute([':is_published' => 1]);

    return $statement->fetchAll();
}

function getPublishedProductsByCategory(string $category): array
{
    $statement = getDatabaseConnection()->prepare(
        'SELECT
            id,
            category,
            title,
            badge,
            variant,
            description,
            price,
            image_path,
            image_alt,
            image_width,
            image_height,
            sort_order
        FROM products
        WHERE category = :category AND is_published = :is_published
        ORDER BY sort_order, id'
    );
    $statement->execute([
        ':category' => $category,
        ':is_published' => 1,
    ]);

    return $statement->fetchAll();
}

function getProductsByCategory(string $category): array
{
    $statement = getDatabaseConnection()->prepare(
        'SELECT
            id,
            category,
            title,
            badge,
            variant,
            description,
            price,
            image_path,
            image_alt,
            image_width,
            image_height,
            sort_order,
            is_published,
            created_at,
            updated_at
        FROM products
        WHERE category = :category
        ORDER BY sort_order, id'
    );
    $statement->execute([':category' => $category]);

    return $statement->fetchAll();
}

function getProductCountsByCategory(): array
{
    $counts = [
        'drinks' => 0,
        'beans' => 0,
        'merch' => 0,
    ];

    $statement = getDatabaseConnection()->prepare(
        'SELECT category, COUNT(*) AS total
        FROM products
        GROUP BY category'
    );
    $statement->execute();

    foreach ($statement->fetchAll() as $row) {
        $category = (string) $row['category'];
        if (array_key_exists($category, $counts)) {
            $counts[$category] = (int) $row['total'];
        }
    }

    return $counts;
}

function findProductById(int $id): ?array
{
    $statement = getDatabaseConnection()->prepare(
        'SELECT
            id,
            category,
            title,
            badge,
            variant,
            description,
            price,
            image_path,
            image_alt,
            image_width,
            image_height,
            sort_order,
            is_published,
            created_at,
            updated_at
        FROM products
        WHERE id = :id
        LIMIT 1'
    );
    $statement->execute([':id' => $id]);
    $product = $statement->fetch();

    return is_array($product) ? $product : null;
}

function findPublishedProductById(int $id): ?array
{
    $statement = getDatabaseConnection()->prepare(
        'SELECT
            id,
            category,
            title,
            variant,
            price
        FROM products
        WHERE id = :id AND is_published = :is_published
        LIMIT 1'
    );
    $statement->execute([
        ':id' => $id,
        ':is_published' => 1,
    ]);
    $product = $statement->fetch();

    return is_array($product) ? $product : null;
}

function getNextProductSortOrder(PDO $pdo, string $category): int
{
    $statement = $pdo->prepare(
        'SELECT COALESCE(MAX(sort_order), 0) + 1
        FROM products
        WHERE category = :category'
    );
    $statement->execute([':category' => $category]);

    return (int) $statement->fetchColumn();
}

function createProduct(array $data): int
{
    $pdo = getDatabaseConnection();
    $now = (new DateTimeImmutable('now'))->format('Y-m-d H:i:s');

    $pdo->beginTransaction();

    try {
        $sortOrder = getNextProductSortOrder($pdo, (string) $data['category']);
        $statement = $pdo->prepare(
            'INSERT INTO products (
                category,
                title,
                badge,
                variant,
                description,
                price,
                image_path,
                image_alt,
                image_width,
                image_height,
                sort_order,
                is_published,
                created_at,
                updated_at
            ) VALUES (
                :category,
                :title,
                :badge,
                :variant,
                :description,
                :price,
                :image_path,
                :image_alt,
                :image_width,
                :image_height,
                :sort_order,
                :is_published,
                :created_at,
                :updated_at
            )'
        );
        $statement->execute([
            ':category' => $data['category'],
            ':title' => $data['title'],
            ':badge' => $data['badge'],
            ':variant' => $data['variant'],
            ':description' => $data['description'],
            ':price' => $data['price'],
            ':image_path' => $data['image_path'],
            ':image_alt' => $data['image_alt'],
            ':image_width' => $data['image_width'],
            ':image_height' => $data['image_height'],
            ':sort_order' => $sortOrder,
            ':is_published' => $data['is_published'],
            ':created_at' => $now,
            ':updated_at' => $now,
        ]);

        $productId = (int) $pdo->lastInsertId();
        $pdo->commit();

        return $productId;
    } catch (Throwable $exception) {
        $pdo->rollBack();
        throw $exception;
    }
}

function updateProduct(int $id, array $data, bool $categoryChanged): void
{
    $pdo = getDatabaseConnection();
    $now = (new DateTimeImmutable('now'))->format('Y-m-d H:i:s');

    $pdo->beginTransaction();

    try {
        if ($categoryChanged) {
            $sortOrder = getNextProductSortOrder($pdo, (string) $data['category']);
            $statement = $pdo->prepare(
                'UPDATE products
                SET
                    category = :category,
                    title = :title,
                    badge = :badge,
                    variant = :variant,
                    description = :description,
                    price = :price,
                    image_path = :image_path,
                    image_alt = :image_alt,
                    image_width = :image_width,
                    image_height = :image_height,
                    sort_order = :sort_order,
                    is_published = :is_published,
                    updated_at = :updated_at
                WHERE id = :id'
            );
            $statement->execute([
                ':category' => $data['category'],
                ':title' => $data['title'],
                ':badge' => $data['badge'],
                ':variant' => $data['variant'],
                ':description' => $data['description'],
                ':price' => $data['price'],
                ':image_path' => $data['image_path'],
                ':image_alt' => $data['image_alt'],
                ':image_width' => $data['image_width'],
                ':image_height' => $data['image_height'],
                ':sort_order' => $sortOrder,
                ':is_published' => $data['is_published'],
                ':updated_at' => $now,
                ':id' => $id,
            ]);
        } else {
            $statement = $pdo->prepare(
                'UPDATE products
                SET
                    category = :category,
                    title = :title,
                    badge = :badge,
                    variant = :variant,
                    description = :description,
                    price = :price,
                    image_path = :image_path,
                    image_alt = :image_alt,
                    image_width = :image_width,
                    image_height = :image_height,
                    is_published = :is_published,
                    updated_at = :updated_at
                WHERE id = :id'
            );
            $statement->execute([
                ':category' => $data['category'],
                ':title' => $data['title'],
                ':badge' => $data['badge'],
                ':variant' => $data['variant'],
                ':description' => $data['description'],
                ':price' => $data['price'],
                ':image_path' => $data['image_path'],
                ':image_alt' => $data['image_alt'],
                ':image_width' => $data['image_width'],
                ':image_height' => $data['image_height'],
                ':is_published' => $data['is_published'],
                ':updated_at' => $now,
                ':id' => $id,
            ]);
        }

        $pdo->commit();
    } catch (Throwable $exception) {
        $pdo->rollBack();
        throw $exception;
    }
}

function deleteProductById(int $id): void
{
    $statement = getDatabaseConnection()->prepare(
        'DELETE FROM products WHERE id = :id'
    );
    $statement->execute([':id' => $id]);
}

function toggleProductPublished(int $id): ?int
{
    $product = findProductById($id);
    if ($product === null) {
        return null;
    }

    $nextState = (int) $product['is_published'] === 1 ? 0 : 1;
    $now = (new DateTimeImmutable('now'))->format('Y-m-d H:i:s');

    $statement = getDatabaseConnection()->prepare(
        'UPDATE products
        SET is_published = :is_published, updated_at = :updated_at
        WHERE id = :id'
    );
    $statement->execute([
        ':is_published' => $nextState,
        ':updated_at' => $now,
        ':id' => $id,
    ]);

    return $nextState;
}

function moveProductInCategory(int $id, string $category, string $direction, ?int $targetId = null): bool
{
    $allowedDirections = $targetId === null ? ['up', 'down'] : ['before', 'after'];
    if (!in_array($direction, $allowedDirections, true) || ($targetId !== null && $targetId < 1)) {
        return false;
    }

    $pdo = getDatabaseConnection();
    $now = (new DateTimeImmutable('now'))->format('Y-m-d H:i:s');

    $pdo->beginTransaction();

    try {
        $listStatement = $pdo->prepare(
            'SELECT id
            FROM products
            WHERE category = :category
            ORDER BY sort_order, id'
        );
        $listStatement->execute([':category' => $category]);
        $orderedIds = array_map('intval', $listStatement->fetchAll(PDO::FETCH_COLUMN));

        $currentIndex = array_search($id, $orderedIds, true);
        if ($currentIndex === false) {
            $pdo->commit();
            return false;
        }

        if ($targetId !== null) {
            if ($targetId === $id || !in_array($targetId, $orderedIds, true)) {
                $pdo->commit();
                return false;
            }

            array_splice($orderedIds, $currentIndex, 1);
            $targetIndex = array_search($targetId, $orderedIds, true);
            array_splice($orderedIds, $targetIndex + ($direction === 'after' ? 1 : 0), 0, [$id]);
        } else {
            $targetIndex = $direction === 'up' ? $currentIndex - 1 : $currentIndex + 1;
            if (!isset($orderedIds[$targetIndex])) {
                $pdo->commit();
                return false;
            }

            [$orderedIds[$currentIndex], $orderedIds[$targetIndex]] = [
                $orderedIds[$targetIndex],
                $orderedIds[$currentIndex],
            ];
        }

        $updateStatement = $pdo->prepare(
            'UPDATE products
            SET sort_order = :sort_order, updated_at = :updated_at
            WHERE id = :id'
        );
        foreach ($orderedIds as $index => $itemId) {
            $updateStatement->execute([
                ':sort_order' => $index + 1,
                ':updated_at' => $now,
                ':id' => $itemId,
            ]);
        }

        $pdo->commit();
        return true;
    } catch (Throwable $exception) {
        $pdo->rollBack();
        throw $exception;
    }
}
