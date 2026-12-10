<?php

declare(strict_types=1);

function validateSettingsData(array $input): array
{
    $values = [
        'address_street' => trimInputString($input['address_street'] ?? ''),
        'address_note' => trimInputString($input['address_note'] ?? ''),
        'address_area' => trimInputString($input['address_area'] ?? ''),
        'address_city' => trimInputString($input['address_city'] ?? ''),
        'opens_at' => trimInputString($input['opens_at'] ?? ''),
        'closes_at' => trimInputString($input['closes_at'] ?? ''),
        'phone' => trimInputString($input['phone'] ?? ''),
        'email' => trimInputString($input['email'] ?? ''),
        'telegram_url' => trimInputString($input['telegram_url'] ?? ''),
        'vk_url' => trimInputString($input['vk_url'] ?? ''),
        'subscribe_discount_percent' => trimInputString($input['subscribe_discount_percent'] ?? ''),
        'promo_code' => strtoupper(trimInputString($input['promo_code'] ?? '')),
        'rating_value' => trimInputString($input['rating_value'] ?? ''),
        'rating_count' => trimInputString($input['rating_count'] ?? ''),
    ];

    $errors = [];

    $addressFields = [
        'address_street' => 'Улица и дом',
        'address_note' => 'Пояснение к адресу',
        'address_area' => 'Район',
        'address_city' => 'Город',
    ];
    foreach ($addressFields as $field => $label) {
        $length = mb_strlen($values[$field], 'UTF-8');
        if ($length < 1 || $length > 120) {
            $errors[$field] = "{$label}: от 1 до 120 символов.";
        }
    }

    $opensMinutes = parseQuarterHourMinutes($values['opens_at']);
    if ($opensMinutes === null) {
        $errors['opens_at'] = 'Укажи время в формате ЧЧ:ММ, кратно 15 минутам.';
    }

    $closesMinutes = parseQuarterHourMinutes($values['closes_at']);
    if ($closesMinutes === null) {
        $errors['closes_at'] = 'Укажи время в формате ЧЧ:ММ, кратно 15 минутам.';
    }

    if ($opensMinutes !== null && $closesMinutes !== null && $opensMinutes >= $closesMinutes) {
        $errors['closes_at'] = 'Время закрытия должно быть позже времени открытия.';
    }

    $phoneDigits = preg_replace('/\D+/', '', $values['phone']) ?? '';
    $phoneDigitsLength = strlen($phoneDigits);
    if ($phoneDigitsLength < 10 || $phoneDigitsLength > 15 || mb_strlen($values['phone'], 'UTF-8') > 30) {
        $errors['phone'] = 'Укажи телефон от 10 до 15 цифр (не длиннее 30 символов).';
    }

    if (
        $values['email'] === ''
        || mb_strlen($values['email'], 'UTF-8') > 254
        || filter_var($values['email'], FILTER_VALIDATE_EMAIL) === false
    ) {
        $errors['email'] = 'Укажи корректный адрес электронной почты.';
    }

    foreach (['telegram_url', 'vk_url'] as $urlField) {
        if (!isValidHttpsUrl($values[$urlField])) {
            $errors[$urlField] = 'Укажи корректную ссылку, начинающуюся с https://.';
        }
    }

    $discountPercent = null;
    if (preg_match('/^\d+$/', $values['subscribe_discount_percent']) === 1) {
        $parsedDiscount = (int) $values['subscribe_discount_percent'];
        if ($parsedDiscount >= 1 && $parsedDiscount <= 90) {
            $discountPercent = $parsedDiscount;
        }
    }
    if ($discountPercent === null) {
        $errors['subscribe_discount_percent'] = 'Укажи целое число от 1 до 90.';
    }

    if (preg_match('/^[A-Z0-9]{3,20}$/', $values['promo_code']) !== 1) {
        $errors['promo_code'] = 'Промокод: от 3 до 20 латинских букв и цифр.';
    }

    $ratingValue = parseRatingValue($values['rating_value']);
    if ($ratingValue === null) {
        $errors['rating_value'] = 'Укажи рейтинг от 1.0 до 5.0 с шагом 0.1.';
    }

    $ratingCount = null;
    if (preg_match('/^\d+$/', $values['rating_count']) === 1) {
        $parsedCount = (int) $values['rating_count'];
        if ($parsedCount >= 0 && $parsedCount <= 100000) {
            $ratingCount = $parsedCount;
        }
    }
    if ($ratingCount === null) {
        $errors['rating_count'] = 'Укажи целое число от 0 до 100000.';
    }

    $data = [
        'address_street' => $values['address_street'],
        'address_note' => $values['address_note'],
        'address_area' => $values['address_area'],
        'address_city' => $values['address_city'],
        'opens_at' => $values['opens_at'],
        'closes_at' => $values['closes_at'],
        'phone' => $values['phone'],
        'email' => $values['email'],
        'telegram_url' => $values['telegram_url'],
        'vk_url' => $values['vk_url'],
        'subscribe_discount_percent' => $discountPercent ?? 0,
        'promo_code' => $values['promo_code'],
        'rating_value' => $ratingValue ?? 0.0,
        'rating_count' => $ratingCount ?? 0,
    ];

    return [
        'values' => $values,
        'data' => $data,
        'errors' => $errors,
    ];
}

function trimInputString(mixed $value): string
{
    return is_string($value) ? trim($value) : '';
}

function parseQuarterHourMinutes(string $time): ?int
{
    if (preg_match('/^([01]\d|2[0-3]):(00|15|30|45)$/', $time, $matches) !== 1) {
        return null;
    }

    return ((int) $matches[1]) * 60 + (int) $matches[2];
}

function isValidHttpsUrl(string $url): bool
{
    if ($url === '' || !str_starts_with($url, 'https://')) {
        return false;
    }

    if (filter_var($url, FILTER_VALIDATE_URL) === false) {
        return false;
    }

    $host = parse_url($url, PHP_URL_HOST);

    return is_string($host) && $host !== '';
}

function parseRatingValue(string $rawValue): ?float
{
    $normalized = str_replace(',', '.', $rawValue);
    if (preg_match('/^\d+(?:\.\d)?$/', $normalized) !== 1) {
        return null;
    }

    $tenths = (int) round(((float) $normalized) * 10);
    if ($tenths < 10 || $tenths > 50) {
        return null;
    }

    return $tenths / 10;
}
