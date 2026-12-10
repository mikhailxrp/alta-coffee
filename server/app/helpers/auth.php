<?php

declare(strict_types=1);

function isAdminAuthenticated(): bool
{
    return isset($_SESSION['admin_id'], $_SESSION['admin_login'])
        && is_int($_SESSION['admin_id'])
        && is_string($_SESSION['admin_login']);
}

function getAuthenticatedAdminLogin(): string
{
    return isAdminAuthenticated() ? (string) $_SESSION['admin_login'] : '';
}

function loginAdminSession(array $admin): void
{
    session_regenerate_id(true);
    $_SESSION['admin_id'] = (int) $admin['id'];
    $_SESSION['admin_login'] = (string) $admin['login'];
}

function logoutAdminSession(): void
{
    unset($_SESSION['admin_id'], $_SESSION['admin_login'], $_SESSION['csrf_token']);
    session_regenerate_id(true);
}
