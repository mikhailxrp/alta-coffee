<?php

declare(strict_types=1);

return [
    ['method' => 'GET', 'path' => '/', 'handler' => 'showLanding'],
    ['method' => 'GET', 'path' => '/admin/login', 'handler' => 'showAdminLogin'],
    ['method' => 'POST', 'path' => '/admin/login', 'handler' => 'handleAdminLogin'],
    ['method' => 'POST', 'path' => '/admin/logout', 'handler' => 'handleAdminLogout'],
    ['method' => 'GET', 'path' => '/admin', 'handler' => 'showAdminDashboard'],
    ['method' => 'GET', 'path' => '/admin/settings', 'handler' => 'showAdminSettings'],
    ['method' => 'POST', 'path' => '/admin/settings', 'handler' => 'updateAdminSettings'],
    ['method' => 'GET', 'path' => '/admin/products', 'handler' => 'showAdminProducts'],
    ['method' => 'GET', 'path' => '/admin/products/new', 'handler' => 'showAdminProductCreateForm'],
    ['method' => 'POST', 'path' => '/admin/products', 'handler' => 'createAdminProduct'],
    ['method' => 'GET', 'path' => '/admin/products/{id}/edit', 'handler' => 'showAdminProductEditForm'],
    ['method' => 'POST', 'path' => '/admin/products/{id}', 'handler' => 'updateAdminProduct'],
    ['method' => 'POST', 'path' => '/admin/products/{id}/delete', 'handler' => 'deleteAdminProduct'],
    ['method' => 'POST', 'path' => '/admin/products/{id}/move', 'handler' => 'moveAdminProduct'],
    ['method' => 'POST', 'path' => '/admin/products/{id}/toggle', 'handler' => 'toggleAdminProduct'],
];
