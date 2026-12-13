<?php

declare(strict_types=1);

function showAdminDatabaseStatus(): void
{
    renderAdminLayout(
        'admin/database',
        getDatabaseStatus(),
        'База данных — Админка Альта-Кофе',
        'database'
    );
}
