<?php

declare(strict_types=1);

function validateMailSettingsData(array $input, bool $hasSavedPassword): array
{
    $isEnabled = isset($input['is_enabled']) && (string) $input['is_enabled'] === '1' ? 1 : 0;
    $notifyOrders = isset($input['notify_orders']) && (string) $input['notify_orders'] === '1' ? 1 : 0;
    $notifyQuestions = isset($input['notify_questions']) && (string) $input['notify_questions'] === '1' ? 1 : 0;
    $deletePassword = isset($input['delete_password']) && (string) $input['delete_password'] === '1';

    $rawUsername = is_string($input['username'] ?? null) ? $input['username'] : '';
    $rawPassword = is_string($input['password'] ?? null) ? $input['password'] : '';
    $rawFromName = is_string($input['from_name'] ?? null) ? $input['from_name'] : '';

    $values = [
        'is_enabled' => (string) $isEnabled,
        'notify_orders' => (string) $notifyOrders,
        'notify_questions' => (string) $notifyQuestions,
        'host' => is_string($input['host'] ?? null) ? trim($input['host']) : '',
        'port' => is_string($input['port'] ?? null) ? trim($input['port']) : '',
        'encryption' => is_string($input['encryption'] ?? null) ? trim($input['encryption']) : 'ssl',
        'username' => trim($rawUsername),
        'delete_password' => $deletePassword ? '1' : '0',
        'from_email' => is_string($input['from_email'] ?? null) ? trim($input['from_email']) : '',
        'from_name' => trim($rawFromName),
        'recipients' => is_string($input['recipients'] ?? null)
            ? trim(str_replace(["\r\n", "\r"], "\n", $input['recipients']))
            : '',
    ];

    $errors = [];

    if ($isEnabled === 1 && $values['host'] === '') {
        $errors['host'] = 'Укажи адрес SMTP-сервера.';
    } elseif (
        $values['host'] !== ''
        && (mb_strlen($values['host'], 'UTF-8') > 255 || preg_match('/^[A-Za-z0-9.-]+$/', $values['host']) !== 1)
    ) {
        $errors['host'] = 'Хост может содержать только латинские буквы, цифры, точки и дефис (до 255 символов).';
    }

    $port = null;
    if (preg_match('/^\d+$/', $values['port']) === 1) {
        $parsedPort = (int) $values['port'];
        if ($parsedPort >= 1 && $parsedPort <= 65535) {
            $port = $parsedPort;
        }
    }
    if ($port === null) {
        $errors['port'] = 'Укажи целое число от 1 до 65535.';
    }

    if (!array_key_exists($values['encryption'], getMailEncryptionOptions())) {
        $errors['encryption'] = 'Выбери допустимый способ шифрования.';
    }

    if (preg_match('/[\r\n]/', $rawUsername) === 1 || mb_strlen($values['username'], 'UTF-8') > 255) {
        $errors['username'] = 'Логин не должен содержать переносов строк и превышать 255 символов.';
    }

    if (preg_match('/[\r\n]/', $rawPassword) === 1 || mb_strlen($rawPassword, 'UTF-8') > 255) {
        $errors['password'] = 'Пароль не должен содержать переносов строк и превышать 255 символов.';
    } elseif ($values['username'] !== '' && $rawPassword === '' && (!$hasSavedPassword || $deletePassword)) {
        $errors['password'] = 'Если указан логин, задай пароль SMTP.';
    }

    if ($isEnabled === 1 && $values['from_email'] === '') {
        $errors['from_email'] = 'Укажи адрес отправителя.';
    } elseif ($values['from_email'] !== '' && !isValidEmailAddress($values['from_email'])) {
        $errors['from_email'] = 'Укажи корректный email отправителя (до 254 символов).';
    }

    if (preg_match('/[\r\n]/', $rawFromName) === 1 || mb_strlen($values['from_name'], 'UTF-8') > 100) {
        $errors['from_name'] = 'Имя отправителя не должно содержать переносов строк и превышать 100 символов.';
    }

    $recipientsList = parseMailRecipientList($values['recipients']);
    if ($isEnabled === 1 && $recipientsList === []) {
        $errors['recipients'] = 'Укажи хотя бы одного получателя уведомлений.';
    } elseif ($recipientsList !== []) {
        if (count($recipientsList) > 5) {
            $errors['recipients'] = 'Можно указать не более 5 получателей уведомлений.';
        } else {
            foreach ($recipientsList as $recipient) {
                if (!isValidEmailAddress($recipient)) {
                    $errors['recipients'] = 'Некорректный адрес получателя: ' . $recipient;
                    break;
                }
            }
        }
    }

    $normalizedRecipients = implode("\n", $recipientsList);
    if (!isset($errors['recipients'])) {
        $values['recipients'] = $normalizedRecipients;
    }

    return [
        'values' => $values,
        'data' => [
            'is_enabled' => $isEnabled,
            'notify_orders' => $notifyOrders,
            'notify_questions' => $notifyQuestions,
            'host' => $values['host'],
            'port' => $port ?? 465,
            'encryption' => array_key_exists($values['encryption'], getMailEncryptionOptions()) ? $values['encryption'] : 'ssl',
            'username' => $values['username'],
            'new_password' => $rawPassword,
            'delete_password' => $deletePassword,
            'from_email' => $values['from_email'],
            'from_name' => $values['from_name'],
            'recipients' => $normalizedRecipients,
        ],
        'errors' => $errors,
    ];
}
