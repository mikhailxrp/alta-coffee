<?php

declare(strict_types=1);

function findAdminByLogin(string $login): ?array
{
    $statement = getDatabaseConnection()->prepare(
        'SELECT id, login, password_hash, created_at
        FROM admins
        WHERE login = :login
        LIMIT 1'
    );
    $statement->execute([':login' => $login]);
    $admin = $statement->fetch();

    return is_array($admin) ? $admin : null;
}

function createAdmin(PDO $pdo, string $login, string $passwordHash): void
{
    $now = (new DateTimeImmutable('now'))->format('Y-m-d H:i:s');
    $statement = $pdo->prepare(
        'INSERT INTO admins (login, password_hash, created_at)
        VALUES (:login, :password_hash, :created_at)'
    );
    $statement->execute([
        ':login' => $login,
        ':password_hash' => $passwordHash,
        ':created_at' => $now,
    ]);
}

function updateAdminPassword(PDO $pdo, int $adminId, string $passwordHash): void
{
    $statement = $pdo->prepare(
        'UPDATE admins
        SET password_hash = :password_hash
        WHERE id = :id'
    );
    $statement->execute([
        ':password_hash' => $passwordHash,
        ':id' => $adminId,
    ]);
}
