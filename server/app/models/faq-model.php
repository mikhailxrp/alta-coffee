<?php

declare(strict_types=1);

function getPublishedFaqItems(): array
{
    $statement = getDatabaseConnection()->prepare(
        'SELECT
            id,
            question,
            answer,
            sort_order
        FROM faq_items
        WHERE is_published = :is_published
        ORDER BY sort_order, id'
    );
    $statement->execute([':is_published' => 1]);

    return $statement->fetchAll();
}
