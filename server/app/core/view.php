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

function getAdminNavigationItems(): array
{
    return [
        ['key' => 'dashboard', 'label' => 'Сводка', 'href' => '/admin'],
        ['key' => 'orders', 'label' => 'Заказы', 'href' => '/admin/orders'],
        ['key' => 'questions', 'label' => 'Вопросы', 'href' => '/admin/questions'],
        ['key' => 'subscribers', 'label' => 'Подписчики', 'href' => '/admin/subscribers'],
        ['key' => 'campaigns', 'label' => 'Рассылки', 'href' => '/admin/campaigns'],
        ['key' => 'products', 'label' => 'Товары', 'href' => '/admin/products'],
        ['key' => 'faq', 'label' => 'FAQ', 'href' => '/admin/faq'],
        ['key' => 'reviews', 'label' => 'Отзывы', 'href' => '/admin/reviews'],
        ['key' => 'editor', 'label' => 'Тексты сайта', 'href' => '/admin/editor'],
        ['key' => 'settings', 'label' => 'Настройки', 'href' => '/admin/settings'],
        ['key' => 'mail', 'label' => 'Почта', 'href' => '/admin/mail'],
        ['key' => 'database', 'label' => 'База данных', 'href' => '/admin/database'],
    ];
}

function renderAdminLayout(string $template, array $data, string $pageTitle, string $activeNav, int $status = 200): void
{
    http_response_code($status);
    $content = renderTemplate($template, $data);

    echo renderTemplate('layouts/admin', [
        'pageTitle' => $pageTitle,
        'activeNav' => $activeNav,
        'navItems' => getAdminNavigationItems(),
        'adminLogin' => getAuthenticatedAdminLogin(),
        'csrfToken' => getCsrfToken(),
        'flashHtml' => renderTemplate('components/flash', ['messages' => pullFlashMessages()]),
        'content' => $content,
    ]);
}

function renderAdminAuthLayout(string $template, array $data, string $pageTitle, int $status = 200): void
{
    http_response_code($status);
    $content = renderTemplate($template, $data);

    echo renderTemplate('layouts/admin-auth', [
        'pageTitle' => $pageTitle,
        'flashHtml' => renderTemplate('components/flash', ['messages' => pullFlashMessages()]),
        'content' => $content,
    ]);
}
