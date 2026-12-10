<?php

declare(strict_types=1);

function validateLoginData(array $input): array
{
    $login = is_string($input['login'] ?? null) ? trim($input['login']) : '';
    $password = is_string($input['password'] ?? null) ? $input['password'] : '';
    $errors = [];

    if ($login === '') {
        $errors['login'] = 'Укажи логин.';
    }

    if ($password === '') {
        $errors['password'] = 'Введи пароль.';
    }

    return [
        'data' => [
            'login' => $login,
            'password' => $password,
        ],
        'errors' => $errors,
    ];
}
