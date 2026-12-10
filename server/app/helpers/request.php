<?php

declare(strict_types=1);

function postText(string $field): string
{
    $value = $_POST[$field] ?? '';
    if (!is_string($value)) {
        return '';
    }

    $normalized = str_replace(["\r\n", "\r"], "\n", $value);

    return trim($normalized);
}

function isJsonRequest(): bool
{
    $accept = (string) ($_SERVER['HTTP_ACCEPT'] ?? '');

    return str_contains(strtolower($accept), 'application/json');
}

function getClientIp(): string
{
    $ip = trim((string) ($_SERVER['REMOTE_ADDR'] ?? ''));

    return $ip !== '' ? $ip : '0.0.0.0';
}
