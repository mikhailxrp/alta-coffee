<?php

declare(strict_types=1);

function validateProductData(array $input, ?array $imageFile, bool $isImageRequired): array
{
    $rawDescription = is_string($input['description'] ?? null)
        ? trim(str_replace(["\r\n", "\r"], "\n", $input['description']))
        : '';

    $values = [
        'category' => is_string($input['category'] ?? null) ? trim($input['category']) : '',
        'title' => is_string($input['title'] ?? null) ? trim($input['title']) : '',
        'badge' => is_string($input['badge'] ?? null) ? trim($input['badge']) : '',
        'variant' => is_string($input['variant'] ?? null) ? trim($input['variant']) : '',
        'description' => $rawDescription,
        'price' => is_string($input['price'] ?? null) ? trim($input['price']) : '',
        'image_alt' => is_string($input['image_alt'] ?? null) ? trim($input['image_alt']) : '',
        'is_published' => isset($input['is_published']) && (string) $input['is_published'] === '1' ? '1' : '0',
    ];

    $errors = [];

    if (!in_array($values['category'], getAllowedProductCategories(), true)) {
        $errors['category'] = 'Выбери корректную категорию товара.';
    }

    $titleLength = mb_strlen($values['title'], 'UTF-8');
    if ($titleLength < 1 || $titleLength > 80) {
        $errors['title'] = 'Название: от 1 до 80 символов.';
    }

    $badgeLength = mb_strlen($values['badge'], 'UTF-8');
    if ($badgeLength > 40) {
        $errors['badge'] = 'Бейдж: не длиннее 40 символов.';
    }

    $variantLength = mb_strlen($values['variant'], 'UTF-8');
    if ($variantLength > 30) {
        $errors['variant'] = 'Вариант: не длиннее 30 символов.';
    }

    $descriptionLength = mb_strlen($values['description'], 'UTF-8');
    if ($descriptionLength < 1 || $descriptionLength > 300) {
        $errors['description'] = 'Описание: от 1 до 300 символов.';
    }

    $price = null;
    if (preg_match('/^\d+$/', $values['price']) === 1) {
        $parsedPrice = (int) $values['price'];
        if ($parsedPrice >= 1 && $parsedPrice <= 100000) {
            $price = $parsedPrice;
        }
    }
    if ($price === null) {
        $errors['price'] = 'Укажи цену целым числом от 1 до 100000.';
    }

    $imageAltLength = mb_strlen($values['image_alt'], 'UTF-8');
    if ($imageAltLength < 1 || $imageAltLength > 150) {
        $errors['image_alt'] = 'Описание фото (alt): от 1 до 150 символов.';
    }

    $imageValidation = validateUploadedImageFile($imageFile, $isImageRequired);
    if ($imageValidation['error'] !== null) {
        $errors['image'] = $imageValidation['error'];
    }

    return [
        'values' => $values,
        'data' => [
            'category' => $values['category'],
            'title' => $values['title'],
            'badge' => $values['badge'],
            'variant' => $values['variant'],
            'description' => $values['description'],
            'price' => $price ?? 0,
            'image_alt' => $values['image_alt'],
            'is_published' => $values['is_published'] === '1' ? 1 : 0,
        ],
        'image_mime' => $imageValidation['mime'],
        'errors' => $errors,
    ];
}
