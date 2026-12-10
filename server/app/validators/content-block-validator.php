<?php

declare(strict_types=1);

/**
 * Нормализует текст блока: \r\n -> \n, убирает пробелы по краям строк,
 * схлопывает повторные пробелы и удаляет пустые строки.
 */
function normalizeContentBlockValue(string $raw): string
{
    $unified = str_replace(["\r\n", "\r"], "\n", $raw);
    $rawLines = explode("\n", $unified);
    $lines = [];

    foreach ($rawLines as $line) {
        $collapsed = preg_replace('/[ \t\f\v]+/u', ' ', $line);
        $trimmed = trim($collapsed ?? $line, " \t\f\v");
        if ($trimmed !== '') {
            $lines[] = $trimmed;
        }
    }

    return implode("\n", $lines);
}

/**
 * Проверяет массив изменённых текстов из POST /admin/editor/content.
 *
 * @param mixed $rawBlocks
 * @return array{
 *     errors: array<string, string>,
 *     valuesToSave: array<string, string>,
 *     keysToDelete: array<int, string>,
 *     normalizedValues: array<string, string>
 * }
 */
function validateContentBlocksPayload(mixed $rawBlocks): array
{
    if (!is_array($rawBlocks) || $rawBlocks === []) {
        return [
            'errors' => ['form' => 'Нет изменений для сохранения'],
            'valuesToSave' => [],
            'keysToDelete' => [],
            'normalizedValues' => [],
        ];
    }

    $registry = getContentBlockRegistry();
    $errors = [];
    $valuesToSave = [];
    $keysToDelete = [];
    $normalizedValues = [];

    foreach ($rawBlocks as $key => $rawValue) {
        if (!is_string($key) || !array_key_exists($key, $registry)) {
            $errors['form'] = 'Передан неизвестный текстовый блок';
            continue;
        }

        if (!is_string($rawValue)) {
            $errors[$key] = 'Некорректное значение текста';
            continue;
        }

        $meta = $registry[$key];
        $isMultiline = (bool) $meta['multiline'];
        $maxLength = (int) $meta['max_length'];
        $defaultValue = (string) $meta['default'];
        $normalized = normalizeContentBlockValue($rawValue);

        if ($normalized === '') {
            $errors[$key] = 'Текст не может быть пустым';
            continue;
        }

        if (!$isMultiline && str_contains($normalized, "\n")) {
            $errors[$key] = 'Здесь нельзя переносить строку';
            continue;
        }

        if (mb_strlen($normalized, 'UTF-8') > $maxLength) {
            $errors[$key] = 'Не длиннее ' . $maxLength . ' символов';
            continue;
        }

        $normalizedValues[$key] = $normalized;
        if ($normalized === $defaultValue) {
            $keysToDelete[] = $key;
        } else {
            $valuesToSave[$key] = $normalized;
        }
    }

    if ($errors !== []) {
        return [
            'errors' => $errors,
            'valuesToSave' => [],
            'keysToDelete' => [],
            'normalizedValues' => [],
        ];
    }

    return [
        'errors' => [],
        'valuesToSave' => $valuesToSave,
        'keysToDelete' => $keysToDelete,
        'normalizedValues' => $normalizedValues,
    ];
}
