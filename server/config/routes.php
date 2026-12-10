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
];
