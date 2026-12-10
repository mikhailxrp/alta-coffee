<?php

declare(strict_types=1);

function showAdminSubscribers(): void
{
    $rawSubscribers = getAllSubscribers();
    $subscribers = [];
    foreach ($rawSubscribers as $subscriber) {
        $subscribers[] = [
            ...$subscriber,
            'created_label' => formatAdminDateTime((string) $subscriber['created_at']),
        ];
    }

    renderAdminLayout('admin/subscribers/index', [
        'subscribers' => $subscribers,
    ], 'Подписчики — Админка Альта-Кофе', 'subscribers');
}

function exportAdminSubscribersCsv(): void
{
    $subscribers = getAllSubscribers();
    $dateSlug = (new DateTimeImmutable('now'))->format('Y-m-d');
    $filename = 'subscribers-' . $dateSlug . '.csv';

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: no-cache, no-store, must-revalidate');

    $stream = fopen('php://output', 'wb');
    if ($stream === false) {
        throw new RuntimeException('Не удалось открыть поток вывода CSV.');
    }

    // UTF-8 BOM для корректного отображения кириллицы в Excel.
    fwrite($stream, "\xEF\xBB\xBF");
    writeCsvLine($stream, ['Email', 'Дата подписки']);

    foreach ($subscribers as $subscriber) {
        writeCsvLine($stream, [
            sanitizeCsvCell((string) $subscriber['email']),
            sanitizeCsvCell((string) $subscriber['created_at']),
        ]);
    }

    fclose($stream);
}

function sanitizeCsvCell(string $value): string
{
    if ($value !== '' && in_array($value[0], ['=', '+', '-', '@'], true)) {
        return "'" . $value;
    }

    return $value;
}

function writeCsvLine($stream, array $fields): void
{
    $escaped = [];
    foreach ($fields as $field) {
        $text = (string) $field;
        if (str_contains($text, ';') || str_contains($text, '"') || str_contains($text, "\n") || str_contains($text, "\r")) {
            $text = '"' . str_replace('"', '""', $text) . '"';
        }
        $escaped[] = $text;
    }

    fwrite($stream, implode(';', $escaped) . "\r\n");
}
