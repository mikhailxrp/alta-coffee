<?php

declare(strict_types=1);

function getAllowedEmailPlaceholders(): array
{
    return [
        '{promo_code}' => 'Промокод из настроек',
        '{discount_percent}' => 'Скидка по подписке (%)',
        '{address}' => 'Улица и дом кофейни',
        '{opening_hours}' => 'Часы работы («с 08:00 до 21:00»)',
        '{site_url}' => 'Адрес сайта',
    ];
}

function findUnknownEmailPlaceholders(string $text): array
{
    $count = preg_match_all('/\{[^{}\r\n]*\}/u', $text, $matches);
    if ($count === false || $count === 0) {
        return [];
    }

    $allowed = getAllowedEmailPlaceholders();
    $unknown = [];
    foreach ($matches[0] as $token) {
        if (!array_key_exists($token, $allowed)) {
            $unknown[$token] = true;
        }
    }

    return array_keys($unknown);
}

function findBracketPlaceholdersInEmailContent(array $content): array
{
    $fields = [
        'subject' => 'Тема',
        'preheader' => 'Прехедер',
        'badge' => 'Метка',
        'heading' => 'Заголовок',
        'body' => 'Текст письма',
        'button_text' => 'Текст кнопки',
    ];

    $found = [];
    foreach ($fields as $field => $label) {
        $value = (string) ($content[$field] ?? '');
        if (str_contains($value, '[') || str_contains($value, ']')) {
            $found[$field] = $label;
        }
    }

    return $found;
}

function applyEmailPlaceholders(string $text, array $siteSettings): string
{
    $siteUrl = rtrim((string) APP_CONFIG['site_url'], '/');
    $openingHours = sprintf(
        'с %s до %s',
        (string) $siteSettings['opens_at'],
        (string) $siteSettings['closes_at']
    );

    return strtr($text, [
        '{promo_code}' => (string) $siteSettings['promo_code'],
        '{discount_percent}' => (string) $siteSettings['subscribe_discount_percent'],
        '{address}' => (string) $siteSettings['address_street'],
        '{opening_hours}' => $openingHours,
        '{site_url}' => $siteUrl,
    ]);
}

function resolveEmailButtonUrl(string $buttonUrl): string
{
    $trimmed = trim($buttonUrl);
    if ($trimmed === '') {
        return '';
    }

    if (str_starts_with($trimmed, '/')) {
        return rtrim((string) APP_CONFIG['site_url'], '/') . $trimmed;
    }

    return $trimmed;
}

function splitEmailBodyParagraphs(string $body): array
{
    $normalized = trim(str_replace(["\r\n", "\r"], "\n", $body));
    if ($normalized === '') {
        return [];
    }

    $rawParagraphs = preg_split('/\n{2,}/', $normalized) ?: [];
    $paragraphs = [];
    foreach ($rawParagraphs as $paragraph) {
        $trimmed = trim($paragraph);
        if ($trimmed === '') {
            continue;
        }
        $paragraphs[] = explode("\n", $trimmed);
    }

    return $paragraphs;
}

function renderNewsletterEmail(array $content, string $unsubscribeUrl): array
{
    $emailConfig = require dirname(__DIR__, 2) . '/config/email.php';
    $siteSettings = getSiteSettings();

    $style = (string) ($content['style'] ?? 'plain');
    $styleConfig = $emailConfig['styles'][$style] ?? $emailConfig['styles']['plain'];
    $layout = $emailConfig['layout'];

    $subject = normalizeMailHeaderLine(applyEmailPlaceholders((string) ($content['subject'] ?? ''), $siteSettings));
    $preheader = normalizeMailHeaderLine(applyEmailPlaceholders((string) ($content['preheader'] ?? ''), $siteSettings));
    $badge = normalizeMailHeaderLine(applyEmailPlaceholders((string) ($content['badge'] ?? ''), $siteSettings));
    $heading = normalizeMailHeaderLine(applyEmailPlaceholders((string) ($content['heading'] ?? ''), $siteSettings));
    $body = applyEmailPlaceholders((string) ($content['body'] ?? ''), $siteSettings);
    $buttonText = normalizeMailHeaderLine(applyEmailPlaceholders((string) ($content['button_text'] ?? ''), $siteSettings));
    $buttonFullUrl = resolveEmailButtonUrl((string) ($content['button_url'] ?? ''));

    $addressLine = sprintf(
        'Альта-Кофе · %s · ежедневно с %s до %s',
        (string) $siteSettings['address_street'],
        (string) $siteSettings['opens_at'],
        (string) $siteSettings['closes_at']
    );

    $templateData = [
        'subject' => $subject,
        'preheader' => $preheader,
        'style' => $style,
        'styleConfig' => $styleConfig,
        'layout' => $layout,
        'badge' => $badge,
        'heading' => $heading,
        'body' => $body,
        'bodyParagraphs' => splitEmailBodyParagraphs($body),
        'buttonText' => $buttonText,
        'buttonFullUrl' => $buttonFullUrl,
        'addressLine' => $addressLine,
        'unsubscribeUrl' => $unsubscribeUrl,
    ];

    $html = renderTemplate('emails/newsletter', $templateData);
    $text = str_replace("\n", "\r\n", str_replace(["\r\n", "\r"], "\n", trim(renderTemplate('emails/newsletter-text', $templateData))));

    return [
        'subject' => $subject,
        'html' => $html,
        'text' => $text,
    ];
}

function getPreviewUnsubscribeUrl(): string
{
    return rtrim((string) APP_CONFIG['site_url'], '/') . '/unsubscribe/preview';
}

function sendNewsletterTestEmail(array $content): array
{
    $settings = getMailSettings();
    $config = prepareMailDeliveryConfig($settings, true);
    $rendered = renderNewsletterEmail($content, getPreviewUnsubscribeUrl());
    $subject = normalizeMailHeaderLine('[Тест] ' . $rendered['subject']);
    $recipientsText = implode(', ', $config['recipients']);

    if (!$config['ok']) {
        if ($config['code'] === 'decrypt_failed') {
            addMailLogEntry('test', $recipientsText, $subject, 'failed', $config['error']);
            error_log('Newsletter test failed: ' . $config['error']);
        }

        return [
            'success' => false,
            'message' => $config['error'],
        ];
    }

    try {
        $mailer = createMailer($settings, $config['password']);
        foreach ($config['recipients'] as $recipient) {
            $mailer->addAddress($recipient);
        }

        $mailer->isHTML(true);
        $mailer->Subject = $subject;
        $mailer->Body = $rendered['html'];
        $mailer->AltBody = $rendered['text'];
        $mailer->send();

        addMailLogEntry('test', $recipientsText, $subject, 'sent', '');

        return [
            'success' => true,
            'message' => 'Тестовое письмо отправлено на ' . $recipientsText . '.',
        ];
    } catch (Throwable $exception) {
        $safeError = sanitizeMailError(
            $exception->getMessage(),
            $config['password'],
            (string) ($settings['username'] ?? '')
        );
        addMailLogEntry('test', $recipientsText, $subject, 'failed', $safeError);
        error_log('Newsletter test failed: ' . $safeError);

        return [
            'success' => false,
            'message' => 'Не удалось отправить тестовое письмо: ' . $safeError,
        ];
    }
}

function acquireCampaignBatchFileLock(int $campaignId): mixed
{
    $directory = dirname((string) APP_CONFIG['database_path']);
    $handle = fopen($directory . '/campaign-' . $campaignId . '.lock', 'c');
    if ($handle === false) {
        throw new RuntimeException('Не удалось открыть блокировку рассылки.');
    }

    if (!flock($handle, LOCK_EX | LOCK_NB)) {
        fclose($handle);
        return null;
    }

    // Файл не удаляется: все процессы должны блокировать один и тот же inode.
    return $handle;
}

function sendCampaignBatch(int $campaignId): array
{
    $campaign = findCampaignById($campaignId);
    if ($campaign === null) {
        return [
            'http_status' => 404,
            'success' => false,
            'data' => null,
            'error' => 'Рассылка не найдена.',
        ];
    }

    if ((string) $campaign['status'] !== 'sending') {
        return [
            'http_status' => 409,
            'success' => false,
            'data' => null,
            'error' => 'Рассылка не находится в процессе отправки.',
        ];
    }

    $batchLock = acquireCampaignBatchFileLock($campaignId);
    if ($batchLock === null) {
        return [
            'http_status' => 409,
            'success' => false,
            'data' => null,
            'error' => 'Отправка уже идёт в другой вкладке.',
        ];
    }

    $hasDatabaseLock = false;
    try {
        if (!acquireCampaignBatchLock($campaignId, 120)) {
            return [
                'http_status' => 409,
                'success' => false,
                'data' => null,
                'error' => 'Отправка уже идёт в другой вкладке.',
            ];
        }
        $hasDatabaseLock = true;

        // Статус мог измениться между первоначальной проверкой и захватом замка.
        $campaign = findCampaignById($campaignId);
        if ($campaign === null || (string) $campaign['status'] !== 'sending') {
            return [
                'http_status' => 409,
                'success' => false,
                'data' => null,
                'error' => 'Рассылка не находится в процессе отправки.',
            ];
        }

        $batchSize = max(1, (int) (APP_CONFIG['campaign_batch_size'] ?? 20));
        $recipients = getPendingCampaignRecipients($campaignId, $batchSize);
        if ($recipients === []) {
            $stats = refreshCampaignStats($campaignId);

            return [
                'http_status' => 200,
                'success' => true,
                'data' => $stats,
                'error' => '',
            ];
        }

        $toSend = [];
        foreach ($recipients as $recipient) {
            $token = (string) ($recipient['unsubscribe_token'] ?? '');
            $isUnsubscribed = $recipient['unsubscribed_at'] !== null;
            if ($isUnsubscribed || $token === '') {
                markCampaignRecipientStatus((int) $recipient['id'], 'skipped', '', null);
                continue;
            }
            $toSend[] = $recipient;
        }

        if ($toSend === []) {
            $stats = refreshCampaignStats($campaignId);

            return [
                'http_status' => 200,
                'success' => true,
                'data' => $stats,
                'error' => '',
            ];
        }

        $settings = getMailSettings();
        $config = prepareMailDeliveryConfig($settings, false);
        if (!$config['ok']) {
            error_log('Campaign batch #' . $campaignId . ' stopped: ' . $config['error']);

            return [
                'http_status' => 503,
                'success' => false,
                'data' => null,
                'error' => $config['error'],
            ];
        }

        $mailer = createMailer($settings, $config['password']);
        $mailer->SMTPKeepAlive = true;
        $siteUrl = rtrim((string) APP_CONFIG['site_url'], '/');
        $username = (string) ($settings['username'] ?? '');

        try {
            if (!$mailer->smtpConnect()) {
                $safeError = sanitizeMailError(
                    $mailer->ErrorInfo !== '' ? $mailer->ErrorInfo : 'Не удалось подключиться к SMTP-серверу.',
                    $config['password'],
                    $username
                );
                error_log('Campaign batch #' . $campaignId . ' SMTP connect failed: ' . $safeError);

                return [
                    'http_status' => 503,
                    'success' => false,
                    'data' => null,
                    'error' => 'SMTP-сервер недоступен: ' . $safeError,
                ];
            }

            $sentAny = false;
            foreach ($toSend as $recipient) {
                $recipientId = (int) $recipient['id'];
                $email = (string) $recipient['email'];
                $unsubscribeUrl = $siteUrl . '/unsubscribe/' . (string) $recipient['unsubscribe_token'];
                $rendered = renderNewsletterEmail($campaign, $unsubscribeUrl);

                try {
                    $mailer->clearAddresses();
                    $mailer->clearCustomHeaders();
                    $mailer->addAddress($email);
                    $mailer->addCustomHeader('List-Unsubscribe', '<' . $unsubscribeUrl . '>');
                    $mailer->addCustomHeader('List-Unsubscribe-Post', 'List-Unsubscribe=One-Click');
                    $mailer->isHTML(true);
                    $mailer->Subject = $rendered['subject'];
                    $mailer->Body = $rendered['html'];
                    $mailer->AltBody = $rendered['text'];
                    $mailer->send();

                    $sentAt = (new DateTimeImmutable('now'))->format('Y-m-d H:i:s');
                    markCampaignRecipientStatus($recipientId, 'sent', '', $sentAt);
                    $sentAny = true;
                } catch (Throwable $exception) {
                    $safeError = sanitizeMailError($exception->getMessage(), $config['password'], $username);
                    $isConnected = $mailer->getSMTPInstance()->connected();

                    if (!$sentAny && !$isConnected) {
                        error_log('Campaign batch #' . $campaignId . ' aborted on first message: ' . $safeError);

                        return [
                            'http_status' => 503,
                            'success' => false,
                            'data' => null,
                            'error' => 'SMTP-сервер недоступен: ' . $safeError,
                        ];
                    }

                    markCampaignRecipientStatus($recipientId, 'failed', $safeError, null);
                    error_log(sprintf('Campaign #%d recipient #%d failed: %s', $campaignId, $recipientId, $safeError));

                    if ($isConnected) {
                        try {
                            $mailer->getSMTPInstance()->reset();
                        } catch (Throwable) {
                            // Соединение переоткроется при следующей отправке.
                        }
                    }
                }
            }
        } catch (Throwable $exception) {
            $safeError = sanitizeMailError($exception->getMessage(), $config['password'], $username);
            error_log('Campaign batch #' . $campaignId . ' SMTP error: ' . $safeError);

            return [
                'http_status' => 503,
                'success' => false,
                'data' => null,
                'error' => 'SMTP-сервер недоступен: ' . $safeError,
            ];
        } finally {
            try {
                $mailer->smtpClose();
            } catch (Throwable) {
                // Игнорируем ошибку закрытия уже разорванного соединения.
            }
        }

        $stats = refreshCampaignStats($campaignId);

        return [
            'http_status' => 200,
            'success' => true,
            'data' => $stats,
            'error' => '',
        ];
    } finally {
        try {
            if ($hasDatabaseLock) {
                releaseCampaignBatchLock($campaignId);
            }
        } finally {
            flock($batchLock, LOCK_UN);
            fclose($batchLock);
        }
    }
}
