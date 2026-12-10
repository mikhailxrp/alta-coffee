<?php

declare(strict_types=1);

function runApplication(): void
{
    startSession();
    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: no-cache, no-store, must-revalidate');

    $routes = require dirname(__DIR__, 2) . '/config/routes.php';
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    $route = matchRoute($_SERVER['REQUEST_METHOD'] ?? 'GET', is_string($path) ? $path : '/', $routes);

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

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && !validateCsrfToken($_POST['csrf_token'] ?? null)) {
        sendJson(['success' => false, 'errors' => ['form' => 'Обнови страницу и попробуй ещё раз.']], 419);
    }

    $route['handler'](...$route['parameters']);
}
