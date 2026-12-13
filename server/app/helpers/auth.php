<?php

declare(strict_types=1);

function isAdminAuthenticated(): bool
{
    $now = time();

    return isset($_SESSION['admin_id'], $_SESSION['admin_login'], $_SESSION['admin_login_at'], $_SESSION['admin_active_at'])
        && is_int($_SESSION['admin_id'])
        && is_string($_SESSION['admin_login'])
        && is_int($_SESSION['admin_login_at'])
        && is_int($_SESSION['admin_active_at'])
        && $now - $_SESSION['admin_login_at'] < (int) APP_CONFIG['auth']['absolute_timeout_seconds']
        && $now - $_SESSION['admin_active_at'] < (int) APP_CONFIG['auth']['idle_timeout_seconds'];
}

function refreshAdminSessionActivity(string $path): void
{
    if (!isset($_SESSION['admin_id'])) {
        return;
    }

    if (!isAdminAuthenticated()) {
        logoutAdminSession();
        return;
    }

    $isAdminPath = $path === '/admin' || str_starts_with($path, '/admin/');
    $isBackgroundRequest = str_starts_with($path, '/admin/live/')
        || preg_match('~\A/admin/campaigns/[0-9]+/send-batch\z~', $path) === 1;
    if ($isAdminPath && !$isBackgroundRequest) {
        $_SESSION['admin_active_at'] = time();
    }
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
    $_SESSION['admin_login_at'] = time();
    $_SESSION['admin_active_at'] = $_SESSION['admin_login_at'];
}

function logoutAdminSession(): void
{
    unset(
        $_SESSION['admin_id'],
        $_SESSION['admin_login'],
        $_SESSION['admin_login_at'],
        $_SESSION['admin_active_at'],
        $_SESSION['csrf_token'],
        $_SESSION['admin_database_seen_version']
    );
    session_regenerate_id(true);
}
