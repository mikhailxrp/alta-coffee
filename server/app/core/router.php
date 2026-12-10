<?php

declare(strict_types=1);

function matchRoute(string $method, string $path, array $routes): array
{
    $allowedMethods = [];

    foreach ($routes as $route) {
        $pattern = '~\A' . str_replace('\{id\}', '(?P<id>[0-9]+)', preg_quote($route['path'], '~')) . '\z~';
        if (!preg_match($pattern, $path, $matches)) {
            continue;
        }

        $allowedMethods[] = $route['method'];
        if ($route['method'] === $method) {
            return [
                'status' => 200,
                'handler' => $route['handler'],
                'parameters' => isset($matches['id']) ? [(int) $matches['id']] : [],
            ];
        }
    }

    return [
        'status' => $allowedMethods === [] ? 404 : 405,
        'allowed_methods' => array_values(array_unique($allowedMethods)),
    ];
}
