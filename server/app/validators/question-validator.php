<?php

declare(strict_types=1);

function validateQuestionRequestData(array $input): array
{
    $name = is_string($input['name'] ?? null) ? trim($input['name']) : '';
    $contact = is_string($input['contact'] ?? null) ? trim($input['contact']) : '';
    $rawMessage = is_string($input['message'] ?? null)
        ? trim(str_replace(["\r\n", "\r"], "\n", $input['message']))
        : '';

    $errors = [];

    $nameLength = mb_strlen($name, 'UTF-8');
    if ($nameLength < 1 || $nameLength > 60) {
        $errors['name'] = 'Укажи имя (от 1 до 60 символов).';
    }

    $contactLength = mb_strlen($contact, 'UTF-8');
    if ($contactLength < 3 || $contactLength > 100) {
        $errors['contact'] = 'Укажи почту или Telegram (от 3 до 100 символов).';
    }

    $messageLength = mb_strlen($rawMessage, 'UTF-8');
    if ($messageLength < 1 || $messageLength > 1000) {
        $errors['message'] = 'Напиши вопрос (от 1 до 1000 символов).';
    }

    return [
        'data' => [
            'name' => $name,
            'contact' => $contact,
            'message' => $rawMessage,
        ],
        'errors' => $errors,
    ];
}
