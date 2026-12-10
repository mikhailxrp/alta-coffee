<?php

declare(strict_types=1);

function getMailTemplateStyleLabels(): array
{
    return [
        'sale' => 'Акция',
        'promo' => 'Промо',
        'news' => 'Новости',
        'plain' => 'Простой',
    ];
}

function getAllMailTemplates(): array
{
    $statement = getDatabaseConnection()->prepare(
        'SELECT
            id,
            name,
            style,
            is_system,
            subject,
            preheader,
            badge,
            heading,
            body,
            button_text,
            button_url,
            created_at,
            updated_at
        FROM mail_templates
        ORDER BY is_system DESC, id ASC'
    );
    $statement->execute();

    return $statement->fetchAll();
}

function findMailTemplateById(int $id): ?array
{
    $statement = getDatabaseConnection()->prepare(
        'SELECT
            id,
            name,
            style,
            is_system,
            subject,
            preheader,
            badge,
            heading,
            body,
            button_text,
            button_url,
            created_at,
            updated_at
        FROM mail_templates
        WHERE id = :id
        LIMIT 1'
    );
    $statement->execute([':id' => $id]);
    $template = $statement->fetch();

    return is_array($template) ? $template : null;
}

function findSystemMailTemplateByStyle(string $style): ?array
{
    $statement = getDatabaseConnection()->prepare(
        'SELECT
            id,
            name,
            style,
            is_system,
            subject,
            preheader,
            badge,
            heading,
            body,
            button_text,
            button_url,
            created_at,
            updated_at
        FROM mail_templates
        WHERE is_system = 1 AND style = :style
        ORDER BY id ASC
        LIMIT 1'
    );
    $statement->execute([':style' => $style]);
    $template = $statement->fetch();

    return is_array($template) ? $template : null;
}

function createMailTemplate(array $data): int
{
    $now = (new DateTimeImmutable('now'))->format('Y-m-d H:i:s');
    $pdo = getDatabaseConnection();
    $statement = $pdo->prepare(
        'INSERT INTO mail_templates (
            name,
            style,
            is_system,
            subject,
            preheader,
            badge,
            heading,
            body,
            button_text,
            button_url,
            created_at,
            updated_at
        ) VALUES (
            :name,
            :style,
            0,
            :subject,
            :preheader,
            :badge,
            :heading,
            :body,
            :button_text,
            :button_url,
            :created_at,
            :updated_at
        )'
    );
    $statement->execute([
        ':name' => $data['name'],
        ':style' => $data['style'],
        ':subject' => $data['subject'],
        ':preheader' => $data['preheader'],
        ':badge' => $data['badge'],
        ':heading' => $data['heading'],
        ':body' => $data['body'],
        ':button_text' => $data['button_text'],
        ':button_url' => $data['button_url'],
        ':created_at' => $now,
        ':updated_at' => $now,
    ]);

    return (int) $pdo->lastInsertId();
}

function updateMailTemplate(int $id, array $data): void
{
    $now = (new DateTimeImmutable('now'))->format('Y-m-d H:i:s');
    $statement = getDatabaseConnection()->prepare(
        'UPDATE mail_templates
        SET
            name = :name,
            style = :style,
            subject = :subject,
            preheader = :preheader,
            badge = :badge,
            heading = :heading,
            body = :body,
            button_text = :button_text,
            button_url = :button_url,
            updated_at = :updated_at
        WHERE id = :id'
    );
    $statement->execute([
        ':name' => $data['name'],
        ':style' => $data['style'],
        ':subject' => $data['subject'],
        ':preheader' => $data['preheader'],
        ':badge' => $data['badge'],
        ':heading' => $data['heading'],
        ':body' => $data['body'],
        ':button_text' => $data['button_text'],
        ':button_url' => $data['button_url'],
        ':updated_at' => $now,
        ':id' => $id,
    ]);
}

function duplicateMailTemplate(int $id): ?int
{
    $source = findMailTemplateById($id);
    if ($source === null) {
        return null;
    }

    $suffix = ' (копия)';
    $baseName = (string) $source['name'];
    $maxBaseLength = 80 - mb_strlen($suffix, 'UTF-8');
    if (mb_strlen($baseName, 'UTF-8') > $maxBaseLength) {
        $baseName = rtrim(mb_substr($baseName, 0, $maxBaseLength, 'UTF-8'));
    }

    return createMailTemplate([
        'name' => $baseName . $suffix,
        'style' => (string) $source['style'],
        'subject' => (string) $source['subject'],
        'preheader' => (string) $source['preheader'],
        'badge' => (string) $source['badge'],
        'heading' => (string) $source['heading'],
        'body' => (string) $source['body'],
        'button_text' => (string) $source['button_text'],
        'button_url' => (string) $source['button_url'],
    ]);
}

function deleteMailTemplateById(int $id): bool
{
    $statement = getDatabaseConnection()->prepare(
        'DELETE FROM mail_templates WHERE id = :id AND is_system = 0'
    );
    $statement->execute([':id' => $id]);

    return $statement->rowCount() > 0;
}
