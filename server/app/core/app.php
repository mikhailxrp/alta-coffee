<?php

declare(strict_types=1);

function runApplication(): void
{
    startSession();
    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: no-cache, no-store, must-revalidate');

    $routes = require dirname(__DIR__, 2) . '/config/routes.php';
    $rawPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    $path = is_string($rawPath) && $rawPath !== '' ? $rawPath : '/';
    if ($path !== '/') {
        $path = rtrim($path, '/');
        if ($path === '') {
            $path = '/';
        }
    }

    refreshAdminSessionActivity($path);
    $isAdminPath = $path === '/admin' || str_starts_with($path, '/admin/');
    if ($isAdminPath && $path !== '/admin/login' && !isAdminAuthenticated()) {
        if (isJsonRequest()) {
            sendJson(['success' => false, 'errors' => ['form' => 'Сессия истекла. Обнови страницу и войди снова.']], 401);
        }

        redirect('/admin/login', 303);
    }

    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    $route = matchRoute($method, $path, $routes);

    if ($route['status'] === 404) {
        http_response_code(404);
        echo renderTemplate('pages/404');
        return;
    }

    if ($route['status'] === 405) {
        http_response_code(405);
        header('Allow: ' . implode(', ', $route['allowed_methods']));
        echo renderTemplate('pages/error', [
            'status' => 405,
            'title' => 'Метод запроса не поддерживается',
            'message' => 'Открой страницу по ссылке.',
        ]);
        return;
    }

    $isOneClickUnsubscribe = $method === 'POST' && preg_match('~\A/unsubscribe/[a-f0-9]{32}\z~', $path) === 1;
    if ($method === 'POST' && !$isOneClickUnsubscribe && !validateCsrfToken($_POST['csrf_token'] ?? null)) {
        if (isJsonRequest()) {
            sendJson(['success' => false, 'errors' => ['form' => 'Обнови страницу и попробуй ещё раз.']], 419);
        }

        http_response_code(419);
        echo renderTemplate('pages/error', [
            'status' => 419,
            'title' => 'Сессия устарела',
            'message' => 'Обнови страницу и попробуй отправить форму ещё раз.',
        ]);
        return;
    }

    $route['handler'](...$route['parameters']);
}
