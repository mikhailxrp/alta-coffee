<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Скрипт запускается только из командной строки.\n");
}

$config = require dirname(__DIR__) . '/config/app.php';
date_default_timezone_set($config['timezone']);

require_once dirname(__DIR__) . '/app/core/database.php';
require_once dirname(__DIR__) . '/app/models/admin-model.php';

if (!extension_loaded('pdo_sqlite')) {
    fwrite(STDERR, "Ошибка: не подключено расширение pdo_sqlite. Запускай PHP 8.3 из OSPanel.\n");
    exit(1);
}

$login = trim((string) ($argv[1] ?? ''));
if ($login === '') {
    fwrite(STDERR, "Использование: php server/bin/create-admin.php <логин>\n");
    exit(1);
}

if (!preg_match('/^[A-Za-z0-9._-]{3,60}$/', $login)) {
    fwrite(STDERR, "Ошибка: логин должен содержать от 3 до 60 символов (латиница, цифры, точка, дефис, подчёркивание).\n");
    exit(1);
}

$databasePath = $config['database_path'];
if (!is_file($databasePath)) {
    fwrite(STDERR, "Ошибка: база данных не найдена. Сначала запусти server/bin/init-db.php.\n");
    exit(1);
}

fwrite(STDOUT, "Пароль для «{$login}» (минимум 10 символов): ");
$rawPassword = fgets(STDIN);
if ($rawPassword === false) {
    fwrite(STDERR, "\nОшибка: не удалось прочитать пароль из STDIN.\n");
    exit(1);
}

$password = rtrim($rawPassword, "\r\n");
if (mb_strlen($password, 'UTF-8') < 10) {
    fwrite(STDERR, "Ошибка: пароль должен быть не короче 10 символов.\n");
    exit(1);
}

$passwordHash = password_hash($password, PASSWORD_DEFAULT);

try {
    $pdo = createDatabaseConnection($databasePath);
    $statement = $pdo->prepare('SELECT id FROM admins WHERE login = :login LIMIT 1');
    $statement->execute([':login' => $login]);
    $existing = $statement->fetch();

    if (is_array($existing)) {
        updateAdminPassword($pdo, (int) $existing['id'], $passwordHash);
        fwrite(STDOUT, "Пароль администратора «{$login}» обновлён.\n");
    } else {
        createAdmin($pdo, $login, $passwordHash);
        fwrite(STDOUT, "Администратор «{$login}» создан.\n");
    }
} catch (Throwable $exception) {
    fwrite(STDERR, 'Ошибка сохранения администратора: ' . $exception->getMessage() . "\n");
    exit(1);
}
