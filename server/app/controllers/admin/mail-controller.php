<?php

declare(strict_types=1);

function showAdminMailSettings(): void
{
    $settings = getMailSettings();

    renderAdminMailPage(
        formatMailSettingsFormValues($settings),
        [],
        $settings,
        200
    );
}

function updateAdminMailSettings(): void
{
    $settings = getMailSettings();
    $hasSavedPassword = (string) $settings['password_encrypted'] !== '';
    $hasReadablePassword = $hasSavedPassword && decryptMailPassword((string) $settings['password_encrypted']) !== null;

    $input = $_POST;
    $input['recipients'] = postText('recipients');

    $validation = validateMailSettingsData($input, $hasReadablePassword);
    if ($validation['errors'] !== []) {
        renderAdminMailPage($validation['values'], $validation['errors'], $settings, 422);
        return;
    }

    $data = $validation['data'];
    $passwordEncrypted = (string) $settings['password_encrypted'];
    if ($data['new_password'] !== '') {
        $passwordEncrypted = encryptMailPassword($data['new_password']);
    } elseif ($data['delete_password']) {
        $passwordEncrypted = '';
    }

    updateMailSettings([
        'is_enabled' => $data['is_enabled'],
        'host' => $data['host'],
        'port' => $data['port'],
        'encryption' => $data['encryption'],
        'username' => $data['username'],
        'password_encrypted' => $passwordEncrypted,
        'from_email' => $data['from_email'],
        'from_name' => $data['from_name'],
        'recipients' => $data['recipients'],
        'notify_orders' => $data['notify_orders'],
        'notify_questions' => $data['notify_questions'],
    ]);

    setFlashMessage('success', 'Настройки почты сохранены.');
    redirect('/admin/mail', 303);
}

function sendAdminTestMail(): void
{
    $result = sendSettingsTestMail();
    setFlashMessage($result['success'] ? 'success' : 'error', $result['message']);
    redirect('/admin/mail', 303);
}

function renderAdminMailPage(array $values, array $errors, array $settings, int $status): void
{
    $hasSavedPassword = (string) $settings['password_encrypted'] !== '';
    $isPasswordUnreadable = $hasSavedPassword && decryptMailPassword((string) $settings['password_encrypted']) === null;
    $kindLabels = getMailLogKindLabels();

    $logEntries = [];
    foreach (getRecentMailLogEntries(20) as $entry) {
        $kindKey = (string) $entry['kind'];
        $logEntries[] = [
            ...$entry,
            'kind_label' => $kindLabels[$kindKey] ?? $kindKey,
            'created_label' => formatAdminDateTime((string) $entry['created_at']),
        ];
    }

    renderAdminLayout('admin/mail', [
        'csrfToken' => getCsrfToken(),
        'values' => $values,
        'errors' => $errors,
        'encryptionOptions' => getMailEncryptionOptions(),
        'hasSavedPassword' => $hasSavedPassword,
        'isPasswordUnreadable' => $isPasswordUnreadable,
        'logEntries' => $logEntries,
    ], 'Почта — Админка Альта-Кофе', 'mail', $status);
}

function formatMailSettingsFormValues(array $settings): array
{
    return [
        'is_enabled' => (int) $settings['is_enabled'] === 1 ? '1' : '0',
        'notify_orders' => (int) $settings['notify_orders'] === 1 ? '1' : '0',
        'notify_questions' => (int) $settings['notify_questions'] === 1 ? '1' : '0',
        'host' => (string) $settings['host'],
        'port' => (string) $settings['port'],
        'encryption' => (string) $settings['encryption'],
        'username' => (string) $settings['username'],
        'delete_password' => '0',
        'from_email' => (string) $settings['from_email'],
        'from_name' => (string) $settings['from_name'],
        'recipients' => (string) $settings['recipients'],
    ];
}
