<?php

declare(strict_types=1);

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function asset(string $sourcePath): string
{
    $buildPath = APP_CONFIG['asset_bundles'][$sourcePath] ?? null;
    if ($buildPath === null) {
        throw new InvalidArgumentException('Неизвестный ассет: ' . $sourcePath);
    }

    $buildFile = APP_CONFIG['root_path'] . '/' . $buildPath;
    if (!is_file($buildFile)) {
        throw new RuntimeException('Запусти php bin/build-assets.php');
    }

    $hash = hash_file('sha256', $buildFile);
    if ($hash === false) {
        throw new RuntimeException('Не удалось прочитать ассет: ' . $buildPath);
    }

    return '/' . $buildPath . '?v=' . substr($hash, 0, 10);
}

function formatPrice(int $price): string
{
    return number_format($price, 0, '', ' ') . ' ₽';
}
