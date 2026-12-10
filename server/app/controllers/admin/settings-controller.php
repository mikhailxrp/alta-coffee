<?php

declare(strict_types=1);

function showAdminSettings(): void
{
    $settings = getSiteSettings();
    $values = formatSettingsFormValues($settings);

    renderAdminLayout('admin/settings', [
        'csrfToken' => getCsrfToken(),
        'values' => $values,
        'errors' => [],
    ], 'Настройки — Админка Альта-Кофе', 'settings');
}

function updateAdminSettings(): void
{
    $validation = validateSettingsData($_POST);

    if ($validation['errors'] !== []) {
        renderAdminLayout('admin/settings', [
            'csrfToken' => getCsrfToken(),
            'values' => $validation['values'],
            'errors' => $validation['errors'],
        ], 'Настройки — Админка Альта-Кофе', 'settings', 422);
        return;
    }

    updateSiteSettings($validation['data']);
    setFlashMessage('success', 'Настройки сохранены.');
    redirect('/admin/settings', 303);
}

function formatSettingsFormValues(array $settings): array
{
    return [
        'address_street' => (string) $settings['address_street'],
        'address_note' => (string) $settings['address_note'],
        'address_area' => (string) $settings['address_area'],
        'address_city' => (string) $settings['address_city'],
        'opens_at' => (string) $settings['opens_at'],
        'closes_at' => (string) $settings['closes_at'],
        'phone' => (string) $settings['phone'],
        'email' => (string) $settings['email'],
        'telegram_url' => (string) $settings['telegram_url'],
        'vk_url' => (string) $settings['vk_url'],
        'subscribe_discount_percent' => (string) $settings['subscribe_discount_percent'],
        'promo_code' => (string) $settings['promo_code'],
        'rating_value' => number_format((float) $settings['rating_value'], 1, '.', ''),
        'rating_count' => (string) $settings['rating_count'],
    ];
}
