<?php

declare(strict_types=1);

function validateSubscriberRequestData(array $input): array
{
    $email = is_string($input['email'] ?? null) ? trim($input['email']) : '';
    $errors = [];

    if (
        $email === ''
        || mb_strlen($email, 'UTF-8') > 254
        || filter_var($email, FILTER_VALIDATE_EMAIL) === false
    ) {
        $errors['email'] = 'Похоже, в адресе почты есть опечатка.';
    }

    return [
        'data' => [
            'email' => $email,
        ],
        'errors' => $errors,
    ];
}
