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

function updateSiteSettings(array $data): void
{
    $now = (new DateTimeImmutable('now'))->format('Y-m-d H:i:s');
    $statement = getDatabaseConnection()->prepare(
        'UPDATE site_settings
        SET
            address_street = :address_street,
            address_note = :address_note,
            address_area = :address_area,
            address_city = :address_city,
            opens_at = :opens_at,
            closes_at = :closes_at,
            phone = :phone,
            email = :email,
            telegram_url = :telegram_url,
            vk_url = :vk_url,
            subscribe_discount_percent = :subscribe_discount_percent,
            promo_code = :promo_code,
            rating_value = :rating_value,
            rating_count = :rating_count,
            updated_at = :updated_at
        WHERE id = :id'
    );

    $statement->execute([
        ':address_street' => $data['address_street'],
        ':address_note' => $data['address_note'],
        ':address_area' => $data['address_area'],
        ':address_city' => $data['address_city'],
        ':opens_at' => $data['opens_at'],
        ':closes_at' => $data['closes_at'],
        ':phone' => $data['phone'],
        ':email' => $data['email'],
        ':telegram_url' => $data['telegram_url'],
        ':vk_url' => $data['vk_url'],
        ':subscribe_discount_percent' => $data['subscribe_discount_percent'],
        ':promo_code' => $data['promo_code'],
        ':rating_value' => $data['rating_value'],
        ':rating_count' => $data['rating_count'],
        ':updated_at' => $now,
        ':id' => 1,
    ]);
}
