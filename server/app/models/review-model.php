<?php

declare(strict_types=1);

function getPublishedReviews(): array
{
    $statement = getDatabaseConnection()->prepare(
        'SELECT
            id,
            author_name,
            text,
            rating,
            photo_path,
            photo_alt,
            photo_width,
            photo_height,
            sort_order
        FROM reviews
        WHERE is_published = :is_published
        ORDER BY sort_order, id'
    );
    $statement->execute([':is_published' => 1]);

    return $statement->fetchAll();
}
