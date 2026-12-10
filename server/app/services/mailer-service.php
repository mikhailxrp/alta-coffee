<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/vendor/phpmailer/src/Exception.php';
require_once dirname(__DIR__, 2) . '/vendor/phpmailer/src/PHPMailer.php';
require_once dirname(__DIR__, 2) . '/vendor/phpmailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;

function createMailer(array $settings, string $password): PHPMailer
{
    $mailer = new PHPMailer(true);
    $mailer->isSMTP();
    $mailer->CharSet = PHPMailer::CHARSET_UTF8;
    $mailer->Encoding = PHPMailer::ENCODING_BASE64;
    $mailer->Timeout = 10;
    $mailer->SMTPDebug = SMTP::DEBUG_OFF;
    $mailer->XMailer = ' ';

    $siteHost = parse_url((string) APP_CONFIG['site_url'], PHP_URL_HOST);
    if (is_string($siteHost) && $siteHost !== '') {
        $mailer->Hostname = $siteHost;
        $mailer->Helo = $siteHost;
    }

    $mailer->Host = (string) ($settings['host'] ?? '');
    $mailer->Port = (int) ($settings['port'] ?? 465);

    $encryption = (string) ($settings['encryption'] ?? 'ssl');
    if ($encryption === 'ssl') {
        $mailer->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
    } elseif ($encryption === 'tls') {
        $mailer->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    } else {
        $mailer->SMTPSecure = '';
        $mailer->SMTPAutoTLS = false;
    }

    $username = (string) ($settings['username'] ?? '');
    if ($username !== '') {
        $mailer->SMTPAuth = true;
        $mailer->Username = $username;
        $mailer->Password = $password;
    } else {
        $mailer->SMTPAuth = false;
    }

    $fromEmail = (string) ($settings['from_email'] ?? '');
    $fromName = normalizeMailHeaderLine((string) ($settings['from_name'] ?? ''));
    $mailer->setFrom($fromEmail, $fromName);

    return $mailer;
}

function isValidEmailAddress(string $email): bool
{
    if ($email === '' || mb_strlen($email, 'UTF-8') > 254) {
        return false;
    }

    if (preg_match('/[\r\n]/', $email) === 1) {
        return false;
    }

    return PHPMailer::validateAddress($email);
}

function normalizeMailHeaderLine(string $value): string
{
    $cleaned = str_replace(["\r", "\n"], ' ', $value);

    return trim((string) preg_replace('/\s+/', ' ', $cleaned));
}

function parseMailRecipientList(string $recipientsText): array
{
    $lines = preg_split('/\R/u', $recipientsText) ?: [];
    $result = [];
    $seen = [];

    foreach ($lines as $line) {
        $email = trim($line);
        if ($email === '') {
            continue;
        }

        $lower = mb_strtolower($email, 'UTF-8');
        if (isset($seen[$lower])) {
            continue;
        }

        $seen[$lower] = true;
        $result[] = $email;
    }

    return $result;
}

function prepareMailDeliveryConfig(array $settings, bool $requireRecipients = true): array
{
    $host = trim((string) ($settings['host'] ?? ''));
    $fromEmail = trim((string) ($settings['from_email'] ?? ''));
    $username = (string) ($settings['username'] ?? '');
    $passwordEncrypted = (string) ($settings['password_encrypted'] ?? '');
    $recipients = parseMailRecipientList((string) ($settings['recipients'] ?? ''));

    if ($host === '' || !isValidEmailAddress($fromEmail) || ($requireRecipients && $recipients === [])) {
        return [
            'ok' => false,
            'code' => 'incomplete',
            'error' => 'Сначала заполни и сохрани настройки.',
            'password' => '',
            'recipients' => $recipients,
        ];
    }

    $password = '';
    if ($passwordEncrypted !== '') {
        $decrypted = decryptMailPassword($passwordEncrypted);
        if ($decrypted === null) {
            return [
                'ok' => false,
                'code' => 'decrypt_failed',
                'error' => 'Пароль не удаётся прочитать — введите его заново.',
                'password' => '',
                'recipients' => $recipients,
            ];
        }
        $password = $decrypted;
    }

    if ($username !== '' && $password === '') {
        return [
            'ok' => false,
            'code' => 'incomplete',
            'error' => 'Сначала заполни и сохрани настройки.',
            'password' => '',
            'recipients' => $recipients,
        ];
    }

    return [
        'ok' => true,
        'code' => 'ok',
        'error' => '',
        'password' => $password,
        'recipients' => $recipients,
    ];
}

function sanitizeMailError(string $message, string $password = '', string $username = ''): string
{
    $cleaned = $message;

    if ($password !== '') {
        $cleaned = str_replace($password, '[hidden]', $cleaned);
        $cleaned = str_replace(base64_encode($password), '[hidden]', $cleaned);
    }

    if ($username !== '') {
        $cleaned = str_replace(base64_encode($username), '[hidden]', $cleaned);
    }

    $cleaned = preg_replace('/AUTH\s+(?:PLAIN|LOGIN)\s+\S+/i', 'AUTH [hidden]', $cleaned) ?? $cleaned;
    $cleaned = trim((string) preg_replace('/\s+/', ' ', $cleaned));

    if (mb_strlen($cleaned, 'UTF-8') > 500) {
        $cleaned = mb_substr($cleaned, 0, 497, 'UTF-8') . '...';
    }

    return $cleaned;
}
