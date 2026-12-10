<?php

declare(strict_types=1);

function validateOrderRequestData(array $input, array $settings, ?DateTimeImmutable $now = null): array
{
    $rawProductId = is_string($input['product_id'] ?? null) ? trim($input['product_id']) : '';
    $pickupDate = is_string($input['pickup_date'] ?? null) ? trim($input['pickup_date']) : '';
    $pickupTime = is_string($input['pickup_time'] ?? null) ? trim($input['pickup_time']) : '';
    $note = is_string($input['note'] ?? null) ? trim($input['note']) : '';
    $name = is_string($input['name'] ?? null) ? trim($input['name']) : '';
    $phone = is_string($input['phone'] ?? null) ? trim($input['phone']) : '';

    $errors = [];
    $product = null;

    if (preg_match('/^[1-9]\d*$/', $rawProductId) === 1) {
        $product = findPublishedProductById((int) $rawProductId);
    }

    if ($product === null) {
        $errors['form'] = 'Выбранная позиция сейчас недоступна. Обнови страницу и выбери товар заново.';
    }

    $pickupAt = null;
    if ($product !== null) {
        $slotResult = validatePickupSlot(
            (string) $product['category'],
            $pickupDate,
            $pickupTime,
            $settings,
            $now
        );
        if ($slotResult['error'] !== null) {
            $errors['pickup_time'] = $slotResult['error'];
        } else {
            $pickupAt = $slotResult['pickup_at'];
        }
    }

    $nameLength = mb_strlen($name, 'UTF-8');
    if ($nameLength < 1 || $nameLength > 60) {
        $errors['name'] = 'Укажи имя (от 1 до 60 символов).';
    }

    $phoneDigits = preg_replace('/\D+/', '', $phone) ?? '';
    $phoneDigitsLength = strlen($phoneDigits);
    if ($phoneDigitsLength < 10 || $phoneDigitsLength > 15 || mb_strlen($phone, 'UTF-8') > 30) {
        $errors['phone'] = 'Укажи номер телефона (от 10 до 15 цифр, до 30 символов).';
    }

    if (mb_strlen($note, 'UTF-8') > 200) {
        $errors['note'] = 'Пожелание не должно превышать 200 символов.';
    }

    $itemTitle = '';
    if ($product !== null) {
        $variant = trim((string) $product['variant']);
        $itemTitle = $variant !== ''
            ? (string) $product['title'] . ', ' . $variant
            : (string) $product['title'];
    }

    return [
        'data' => [
            'product_id' => $product !== null ? (int) $product['id'] : 0,
            'item_title' => $itemTitle,
            'item_price' => $product !== null ? (int) $product['price'] : 0,
            'category' => $product !== null ? (string) $product['category'] : '',
            'pickup_date' => $pickupDate,
            'pickup_time' => $pickupTime,
            'pickup_at' => $pickupAt ?? '',
            'note' => $note,
            'name' => $name,
            'phone' => $phone,
        ],
        'errors' => $errors,
    ];
}
