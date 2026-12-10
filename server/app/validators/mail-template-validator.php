<?php

declare(strict_types=1);

function validateMailTemplateData(array $input): array
{
    $rawSubject = is_string($input['subject'] ?? null) ? $input['subject'] : '';
    $rawPreheader = is_string($input['preheader'] ?? null) ? $input['preheader'] : '';
    $rawBadge = is_string($input['badge'] ?? null) ? $input['badge'] : '';
    $rawHeading = is_string($input['heading'] ?? null) ? $input['heading'] : '';
    $rawButtonText = is_string($input['button_text'] ?? null) ? $input['button_text'] : '';
    $rawBody = is_string($input['body'] ?? null)
        ? trim(str_replace(["\r\n", "\r"], "\n", $input['body']))
        : '';

    $values = [
        'name' => is_string($input['name'] ?? null) ? trim($input['name']) : '',
        'style' => is_string($input['style'] ?? null) ? trim($input['style']) : 'plain',
        'subject' => trim($rawSubject),
        'preheader' => trim($rawPreheader),
        'badge' => trim($rawBadge),
        'heading' => trim($rawHeading),
        'body' => $rawBody,
        'button_text' => trim($rawButtonText),
        'button_url' => is_string($input['button_url'] ?? null) ? trim($input['button_url']) : '',
    ];

    $errors = [];

    $nameLen = mb_strlen($values['name'], 'UTF-8');
    if ($nameLen < 1 || $nameLen > 80) {
        $errors['name'] = 'Название: от 1 до 80 символов.';
    }

    if (!array_key_exists($values['style'], getMailTemplateStyleLabels())) {
        $errors['style'] = 'Выбери допустимый стиль оформления.';
    }

    $singleLineRules = [
        'subject' => ['raw' => $rawSubject, 'min' => 1, 'max' => 150, 'label' => 'Тема'],
        'preheader' => ['raw' => $rawPreheader, 'min' => 0, 'max' => 150, 'label' => 'Прехедер'],
        'badge' => ['raw' => $rawBadge, 'min' => 0, 'max' => 30, 'label' => 'Метка'],
        'heading' => ['raw' => $rawHeading, 'min' => 1, 'max' => 120, 'label' => 'Заголовок'],
    ];

    foreach ($singleLineRules as $field => $rule) {
        $value = $values[$field];
        $len = mb_strlen($value, 'UTF-8');
        if (preg_match('/[\r\n]/', $rule['raw']) === 1) {
            $errors[$field] = $rule['label'] . ' не должно содержать переносов строк.';
        } elseif ($len < $rule['min'] || $len > $rule['max']) {
            if ($rule['min'] > 0) {
                $errors[$field] = sprintf('%s: от %d до %d символов.', $rule['label'], $rule['min'], $rule['max']);
            } else {
                $errors[$field] = sprintf('%s: до %d символов.', $rule['label'], $rule['max']);
            }
        }
    }

    $bodyLen = mb_strlen($values['body'], 'UTF-8');
    if ($bodyLen < 1 || $bodyLen > 3000) {
        $errors['body'] = 'Текст письма: от 1 до 3000 символов.';
    }

    $hasButtonText = $values['button_text'] !== '';
    $hasButtonUrl = $values['button_url'] !== '';

    if ($hasButtonText && !$hasButtonUrl) {
        $errors['button_url'] = 'Укажи ссылку кнопки или очисти текст кнопки.';
    } elseif (!$hasButtonText && $hasButtonUrl) {
        $errors['button_text'] = 'Укажи текст кнопки или очисти ссылку кнопки.';
    } elseif ($hasButtonText && $hasButtonUrl) {
        $btnTextLen = mb_strlen($values['button_text'], 'UTF-8');
        if (preg_match('/[\r\n]/', $rawButtonText) === 1 || $btnTextLen < 1 || $btnTextLen > 40) {
            $errors['button_text'] = 'Текст кнопки: от 1 до 40 символов без переносов строк.';
        }

        if (!isValidEmailButtonUrl($values['button_url'])) {
            $errors['button_url'] = 'Ссылка должна начинаться с / или https://, без пробелов, до 500 символов.';
        }
    }

    foreach (['subject', 'preheader', 'badge', 'heading', 'body', 'button_text'] as $placeholderField) {
        if (isset($errors[$placeholderField])) {
            continue;
        }
        $unknown = findUnknownEmailPlaceholders($values[$placeholderField]);
        if ($unknown !== []) {
            $errors[$placeholderField] = 'Неизвестная подстановка ' . $unknown[0] . '.';
        }
    }

    return [
        'values' => $values,
        'data' => [
            'name' => $values['name'],
            'style' => array_key_exists($values['style'], getMailTemplateStyleLabels()) ? $values['style'] : 'plain',
            'subject' => $values['subject'],
            'preheader' => $values['preheader'],
            'badge' => $values['badge'],
            'heading' => $values['heading'],
            'body' => $values['body'],
            'button_text' => $values['button_text'],
            'button_url' => $values['button_url'],
        ],
        'errors' => $errors,
    ];
}

function isValidEmailButtonUrl(string $url): bool
{
    if ($url === '' || mb_strlen($url, 'UTF-8') > 500 || preg_match('/\s/', $url) === 1) {
        return false;
    }

    if (str_starts_with($url, '/')) {
        return !str_starts_with($url, '//');
    }

    if (str_starts_with($url, 'https://')) {
        if (filter_var($url, FILTER_VALIDATE_URL) === false) {
            return false;
        }

        $host = parse_url($url, PHP_URL_HOST);

        return is_string($host) && $host !== '';
    }

    return false;
}
