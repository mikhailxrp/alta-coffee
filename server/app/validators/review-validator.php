<?php

declare(strict_types=1);

function validateReviewData(array $input, ?array $photoFile, bool $isPhotoRequired): array
{
    $rawText = is_string($input['text'] ?? null)
        ? trim(str_replace(["\r\n", "\r"], "\n", $input['text']))
        : '';

    $values = [
        'author_name' => is_string($input['author_name'] ?? null) ? trim($input['author_name']) : '',
        'text' => $rawText,
        'rating' => is_string($input['rating'] ?? null) ? trim($input['rating']) : '',
        'photo_alt' => is_string($input['photo_alt'] ?? null) ? trim($input['photo_alt']) : '',
        'is_published' => isset($input['is_published']) && (string) $input['is_published'] === '1' ? '1' : '0',
    ];

    $errors = [];

    $authorLength = mb_strlen($values['author_name'], 'UTF-8');
    if ($authorLength < 1 || $authorLength > 60) {
        $errors['author_name'] = 'Автор: от 1 до 60 символов.';
    }

    $textLength = mb_strlen($values['text'], 'UTF-8');
    if ($textLength < 1 || $textLength > 500) {
        $errors['text'] = 'Текст отзыва: от 1 до 500 символов.';
    }

    $rating = null;
    if (preg_match('/^[1-5]$/', $values['rating']) === 1) {
        $rating = (int) $values['rating'];
    }
    if ($rating === null) {
        $errors['rating'] = 'Выбери оценку от 1 до 5.';
    }

    $photoAltLength = mb_strlen($values['photo_alt'], 'UTF-8');
    if ($photoAltLength < 1 || $photoAltLength > 150) {
        $errors['photo_alt'] = 'Описание фото (alt): от 1 до 150 символов.';
    }

    $photoValidation = validateUploadedImageFile($photoFile, $isPhotoRequired);
    if ($photoValidation['error'] !== null) {
        $errors['photo'] = $photoValidation['error'];
    }

    return [
        'values' => $values,
        'data' => [
            'author_name' => $values['author_name'],
            'text' => $values['text'],
            'rating' => $rating ?? 5,
            'photo_alt' => $values['photo_alt'],
            'is_published' => $values['is_published'] === '1' ? 1 : 0,
        ],
        'photo_mime' => $photoValidation['mime'],
        'errors' => $errors,
    ];
}
