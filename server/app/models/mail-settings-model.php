<?php

declare(strict_types=1);

function getMailEncryptionOptions(): array
{
    return [
        'ssl' => 'SSL (обычно порт 465)',
        'tls' => 'STARTTLS (обычно порт 587)',
        'none' => 'Без шифрования — только для локальной проверки',
    ];
}

function getMailSettings(): array
{
    $statement = getDatabaseConnection()->prepare(
        'SELECT
            id,
            is_enabled,
            host,
            port,
            encryption,
            username,
            password_encrypted,
            from_email,
            from_name,
            recipients,
            notify_orders,
            notify_questions,
            updated_at
        FROM mail_settings
        WHERE id = :id
        LIMIT 1'
    );
    $statement->execute([':id' => 1]);
    $settings = $statement->fetch();

    if (!is_array($settings)) {
        return [
            'id' => 1,
            'is_enabled' => 0,
            'host' => '',
            'port' => 465,
            'encryption' => 'ssl',
            'username' => '',
            'password_encrypted' => '',
            'from_email' => '',
            'from_name' => 'Альта-Кофе',
            'recipients' => '',
            'notify_orders' => 1,
            'notify_questions' => 1,
            'updated_at' => '1970-01-01 00:00:00',
        ];
    }

    return $settings;
}

function updateMailSettings(array $data): void
{
    $now = (new DateTimeImmutable('now'))->format('Y-m-d H:i:s');
    $statement = getDatabaseConnection()->prepare(
        'INSERT INTO mail_settings (
            id,
            is_enabled,
            host,
            port,
            encryption,
            username,
            password_encrypted,
            from_email,
            from_name,
            recipients,
            notify_orders,
            notify_questions,
            updated_at
        ) VALUES (
            1,
            :is_enabled,
            :host,
            :port,
            :encryption,
            :username,
            :password_encrypted,
            :from_email,
            :from_name,
            :recipients,
            :notify_orders,
            :notify_questions,
            :updated_at
        )
        ON CONFLICT(id) DO UPDATE SET
            is_enabled = excluded.is_enabled,
            host = excluded.host,
            port = excluded.port,
            encryption = excluded.encryption,
            username = excluded.username,
            password_encrypted = excluded.password_encrypted,
            from_email = excluded.from_email,
            from_name = excluded.from_name,
            recipients = excluded.recipients,
            notify_orders = excluded.notify_orders,
            notify_questions = excluded.notify_questions,
            updated_at = excluded.updated_at'
    );

    $statement->execute([
        ':is_enabled' => $data['is_enabled'],
        ':host' => $data['host'],
        ':port' => $data['port'],
        ':encryption' => $data['encryption'],
        ':username' => $data['username'],
        ':password_encrypted' => $data['password_encrypted'],
        ':from_email' => $data['from_email'],
        ':from_name' => $data['from_name'],
        ':recipients' => $data['recipients'],
        ':notify_orders' => $data['notify_orders'],
        ':notify_questions' => $data['notify_questions'],
        ':updated_at' => $now,
    ]);
}
