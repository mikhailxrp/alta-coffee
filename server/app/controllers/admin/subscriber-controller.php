<?php

declare(strict_types=1);

function getSubscriberStatusFilterLabels(): array
{
    return [
        'active' => 'Активные',
        'unsubscribed' => 'Отписавшиеся',
    ];
}

function showAdminSubscribers(): void
{
    $filterLabels = getSubscriberStatusFilterLabels();
    $rawStatus = is_string($_GET['status'] ?? null) ? trim($_GET['status']) : '';
    $statusFilter = array_key_exists($rawStatus, $filterLabels) ? $rawStatus : '';

    $rawSubscribers = getAllSubscribers($statusFilter !== '' ? $statusFilter : null);
    $subscribers = [];
    foreach ($rawSubscribers as $subscriber) {
        $unsubscribedAt = $subscriber['unsubscribed_at'] !== null ? (string) $subscriber['unsubscribed_at'] : '';
        $isActive = $unsubscribedAt === '';
        $subscribers[] = [
            ...$subscriber,
            'created_label' => formatAdminDateTime((string) $subscriber['created_at']),
            'is_active' => $isActive,
            'status_label' => $isActive ? 'Активен' : 'Отписан ' . formatAdminDate($unsubscribedAt),
        ];
    }

    renderAdminLayout('admin/subscribers/index', [
        'subscribers' => $subscribers,
        'statusFilter' => $statusFilter,
        'filterLabels' => $filterLabels,
        'statusCounts' => getSubscriberCountsByStatus(),
    ], 'Подписчики — Админка Альта-Кофе', 'subscribers');
}

function exportAdminSubscribersCsv(): void
{
    $filterLabels = getSubscriberStatusFilterLabels();
    $rawStatus = is_string($_GET['status'] ?? null) ? trim($_GET['status']) : '';
    $statusFilter = array_key_exists($rawStatus, $filterLabels) ? $rawStatus : '';

    $subscribers = getAllSubscribers($statusFilter !== '' ? $statusFilter : null);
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
    writeCsvLine($stream, ['Email', 'Дата подписки', 'Статус', 'Дата отписки']);

    foreach ($subscribers as $subscriber) {
        $unsubscribedAt = $subscriber['unsubscribed_at'] !== null ? (string) $subscriber['unsubscribed_at'] : '';
        $statusText = $unsubscribedAt === '' ? 'Активен' : 'Отписан';

        writeCsvLine($stream, [
            sanitizeCsvCell((string) $subscriber['email']),
            sanitizeCsvCell((string) $subscriber['created_at']),
            sanitizeCsvCell($statusText),
            sanitizeCsvCell($unsubscribedAt),
        ]);
    }

    fclose($stream);
}

function formatAdminDate(string $sqlDateTime): string
{
    $timezone = new DateTimeZone(APP_CONFIG['timezone']);
    $parsed = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $sqlDateTime, $timezone);

    return $parsed !== false ? $parsed->format('d.m.Y') : substr($sqlDateTime, 0, 10);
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
