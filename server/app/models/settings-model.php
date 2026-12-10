<?php

declare(strict_types=1);

function getSiteSettings(): array
{
    $statement = getDatabaseConnection()->prepare(
        'SELECT
            id,
            address_street,
            address_note,
            address_area,
            address_city,
            opens_at,
            closes_at,
            phone,
            email,
            telegram_url,
            vk_url,
            subscribe_discount_percent,
            promo_code,
            rating_value,
            rating_count,
            updated_at
        FROM site_settings
        WHERE id = :id
        LIMIT 1'
    );
    $statement->execute([':id' => 1]);
    $settings = $statement->fetch();

    if (!is_array($settings)) {
        throw new RuntimeException('Настройки сайта не найдены в базе данных.');
    }

    return $settings;
}
