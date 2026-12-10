<?php

declare(strict_types=1);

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
