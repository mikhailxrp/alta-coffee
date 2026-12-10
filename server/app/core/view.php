<?php

declare(strict_types=1);

function renderTemplate(string $name, array $data = []): string
{
    if (!preg_match('~\A[a-z0-9/-]+\z~', $name) || str_contains($name, '..')) {
        throw new InvalidArgumentException('Недопустимое имя шаблона.');
    }

    $templatePath = APP_CONFIG['templates_path'] . '/' . $name . '.tpl';
    if (!is_file($templatePath)) {
        throw new RuntimeException('Шаблон не найден: ' . $name);
    }

    extract($data, EXTR_SKIP);
    ob_start();

    try {
        include $templatePath;
        return (string) ob_get_clean();
    } catch (Throwable $exception) {
        ob_end_clean();
        throw $exception;
    }
}
