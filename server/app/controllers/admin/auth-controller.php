<?php

declare(strict_types=1);

function showAdminLogin(): void
{
    if (isAdminAuthenticated()) {
        redirect('/admin', 303);
    }

    renderAdminAuthLayout('admin/login', [
        'csrfToken' => getCsrfToken(),
        'login' => '',
        'errors' => [],
        'formError' => '',
    ], 'Вход в админ-панель — Альта-Кофе');
}

function handleAdminLogin(): void
{
    if (isAdminAuthenticated()) {
        redirect('/admin', 303);
    }

    $maxAttempts = (int) APP_CONFIG['auth']['max_login_attempts'];
    $lockoutMinutes = (int) APP_CONFIG['auth']['lockout_minutes'];
    $clientIp = getClientIp();

    pruneOldLoginAttempts($lockoutMinutes);

    $submittedLogin = is_string($_POST['login'] ?? null) ? trim($_POST['login']) : '';

    if (countRecentLoginAttempts($clientIp, $lockoutMinutes) >= $maxAttempts) {
        renderAdminAuthLayout('admin/login', [
            'csrfToken' => getCsrfToken(),
            'login' => $submittedLogin,
            'errors' => [],
            'formError' => 'Слишком много попыток. Попробуй через 15 минут.',
        ], 'Вход в админ-панель — Альта-Кофе', 429);
        return;
    }

    $validation = validateLoginData($_POST);
    if ($validation['errors'] !== []) {
        renderAdminAuthLayout('admin/login', [
            'csrfToken' => getCsrfToken(),
            'login' => $validation['data']['login'],
            'errors' => $validation['errors'],
            'formError' => '',
        ], 'Вход в админ-панель — Альта-Кофе', 422);
        return;
    }

    $admin = findAdminByLogin($validation['data']['login']);
    $isValidCredentials = $admin !== null
        && password_verify($validation['data']['password'], (string) $admin['password_hash']);

    if (!$isValidCredentials) {
        recordFailedLoginAttempt($clientIp);

        renderAdminAuthLayout('admin/login', [
            'csrfToken' => getCsrfToken(),
            'login' => $validation['data']['login'],
            'errors' => [],
            'formError' => 'Неверный логин или пароль.',
        ], 'Вход в админ-панель — Альта-Кофе', 422);
        return;
    }

    clearLoginAttemptsForIp($clientIp);
    loginAdminSession($admin);
    redirect('/admin', 303);
}

function handleAdminLogout(): void
{
    logoutAdminSession();
    setFlashMessage('success', 'Ты вышел из админ-панели.');
    redirect('/admin/login', 303);
}
