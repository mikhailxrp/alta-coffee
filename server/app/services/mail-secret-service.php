<?php

declare(strict_types=1);

function getMailSecretKeyPath(): string
{
    return (string) APP_CONFIG['mail_secret_key_path'];
}

function loadMailSecretKey(bool $createIfMissing): ?string
{
    $keyPath = getMailSecretKeyPath();

    if (!is_file($keyPath)) {
        if (!$createIfMissing) {
            return null;
        }

        $directory = dirname($keyPath);
        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new RuntimeException('Не удалось создать каталог для ключа шифрования почты.');
        }

        $rawKey = random_bytes(SODIUM_CRYPTO_SECRETBOX_KEYBYTES);
        $encoded = base64_encode($rawKey);
        if (file_put_contents($keyPath, $encoded . "\n", LOCK_EX) === false) {
            throw new RuntimeException('Не удалось сохранить ключ шифрования почты.');
        }
        @chmod($keyPath, 0600);

        return $rawKey;
    }

    $contents = file_get_contents($keyPath);
    if ($contents === false) {
        return null;
    }

    $decoded = base64_decode(trim($contents), true);
    if (!is_string($decoded) || strlen($decoded) !== SODIUM_CRYPTO_SECRETBOX_KEYBYTES) {
        return null;
    }

    return $decoded;
}

function encryptMailPassword(string $plain): string
{
    if ($plain === '') {
        return '';
    }

    $key = loadMailSecretKey(true);
    if ($key === null) {
        throw new RuntimeException('Не удалось прочитать ключ шифрования почты.');
    }

    $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
    $ciphertext = sodium_crypto_secretbox($plain, $nonce, $key);

    return base64_encode($nonce . $ciphertext);
}

function decryptMailPassword(string $encrypted): ?string
{
    if ($encrypted === '') {
        return '';
    }

    $key = loadMailSecretKey(false);
    if ($key === null) {
        return null;
    }

    $decoded = base64_decode($encrypted, true);
    if (!is_string($decoded)) {
        return null;
    }

    $minLength = SODIUM_CRYPTO_SECRETBOX_NONCEBYTES + SODIUM_CRYPTO_SECRETBOX_MACBYTES;
    if (strlen($decoded) < $minLength) {
        return null;
    }

    $nonce = substr($decoded, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
    $ciphertext = substr($decoded, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);

    try {
        $plain = sodium_crypto_secretbox_open($ciphertext, $nonce, $key);
    } catch (Throwable) {
        return null;
    }

    return is_string($plain) ? $plain : null;
}
