<?php

declare(strict_types=1);

function matchRoute(string $method, string $path, array $routes): array
{
    $allowedMethods = [];

    foreach ($routes as $route) {
        $pattern = str_replace(
            ['\{id\}', '\{token\}'],
            ['(?P<id>[0-9]+)', '(?P<token>[A-Za-z0-9]{1,64})'],
            preg_quote($route['path'], '~')
        );
        $pattern = '~\A' . $pattern . '\z~';

        if (!preg_match($pattern, $path, $matches)) {
            continue;
        }

        $allowedMethods[] = $route['method'];
        if ($route['method'] === $method) {
            $parameters = [];
            if (isset($matches['id'])) {
                $parameters[] = (int) $matches['id'];
            }
            if (isset($matches['token'])) {
                $parameters[] = (string) $matches['token'];
            }

            return [
                'status' => 200,
                'handler' => $route['handler'],
                'parameters' => $parameters,
            ];
        }
    }

    return [
        'status' => $allowedMethods === [] ? 404 : 405,
        'allowed_methods' => array_values(array_unique($allowedMethods)),
    ];
}
