<?php

declare(strict_types=1);

function sendSettingsTestMail(): array
{
    $settings = getMailSettings();
    $config = prepareMailDeliveryConfig($settings, true);
    $subject = 'Проверка почты — Альта-Кофе';
    $recipientsText = implode(', ', $config['recipients']);

    if (!$config['ok']) {
        if ($config['code'] === 'decrypt_failed') {
            addMailLogEntry('test', $recipientsText, $subject, 'failed', $config['error']);
            error_log('Mail test failed: ' . $config['error']);
        }

        return [
            'success' => false,
            'message' => $config['error'],
        ];
    }

    $sentAt = (new DateTimeImmutable('now'))->format('d.m.Y H:i');
    $body = 'Это тестовое письмо из админки Альта-Кофе. Если ты его видишь, настройки SMTP работают. Отправлено: ' . $sentAt;

    $result = deliverPlainTextMail(
        'test',
        $settings,
        $config['password'],
        $config['recipients'],
        $subject,
        $body,
        null,
        null
    );

    if ($result['success']) {
        return [
            'success' => true,
            'message' => 'Тестовое письмо отправлено на ' . $recipientsText . '.',
        ];
    }

    return [
        'success' => false,
        'message' => 'Не удалось отправить тестовое письмо: ' . $result['error'],
    ];
}

function notifyAboutNewOrder(int $orderId): void
{
    ignore_user_abort(true);
    if (function_exists('fastcgi_finish_request')) {
        fastcgi_finish_request();
    }

    try {
        $settings = getMailSettings();
        if ((int) $settings['is_enabled'] !== 1 || (int) $settings['notify_orders'] !== 1) {
            return;
        }

        $order = findOrderById($orderId);
        if ($order === null) {
            return;
        }

        $timezone = new DateTimeZone(APP_CONFIG['timezone']);
        $pickupTime = '';
        $pickupDateDisplay = '';
        $pickupDateYmd = '';
        try {
            $pickupDt = (new DateTimeImmutable((string) $order['pickup_at']))->setTimezone($timezone);
            $pickupTime = $pickupDt->format('H:i');
            $pickupDateDisplay = $pickupDt->format('d.m.Y');
            $pickupDateYmd = $pickupDt->format('Y-m-d');
        } catch (Throwable) {
            $rawPickup = (string) $order['pickup_at'];
            $pickupDateYmd = substr($rawPickup, 0, 10);
            $pickupDateDisplay = $pickupDateYmd;
            $pickupTime = substr($rawPickup, 11, 5);
        }

        $categoryLabels = getProductCategoryLabels();
        $categoryKey = (string) $order['category'];
        $categoryLabel = $categoryLabels[$categoryKey] ?? $categoryKey;
        $note = trim((string) $order['note']);
        $siteUrl = rtrim((string) APP_CONFIG['site_url'], '/');

        $subject = normalizeMailHeaderLine(sprintf(
            'Новый заказ №%d: %s к %s %s',
            (int) $order['id'],
            (string) $order['item_title'],
            $pickupTime,
            $pickupDateDisplay
        ));

        $body = implode("\n", [
            sprintf('Новый заказ №%d', (int) $order['id']),
            '',
            sprintf(
                'Позиция: %s, %s (%s)',
                (string) $order['item_title'],
                formatPrice((int) $order['item_price']),
                $categoryLabel
            ),
            sprintf('Получение: %s в %s', $pickupDateDisplay, $pickupTime),
            sprintf('Имя: %s', (string) $order['name']),
            sprintf('Телефон: %s', (string) $order['phone']),
            sprintf('Комментарий: %s', $note !== '' ? $note : '—'),
            '',
            sprintf('Заказы на этот день: %s/admin/orders?date=%s', $siteUrl, $pickupDateYmd),
        ]);

        $config = prepareMailDeliveryConfig($settings, true);
        if (!$config['ok']) {
            $recipientsText = implode(', ', $config['recipients']);
            addMailLogEntry('order', $recipientsText, $subject, 'failed', $config['error']);
            error_log('Order notification failed (#' . $orderId . '): ' . $config['error']);
            return;
        }

        deliverPlainTextMail(
            'order',
            $settings,
            $config['password'],
            $config['recipients'],
            $subject,
            $body,
            null,
            null
        );
    } catch (Throwable $exception) {
        error_log('Order notification unexpected error (#' . $orderId . '): ' . $exception->getMessage());
    }
}

function notifyAboutNewQuestion(int $questionId): void
{
    ignore_user_abort(true);
    if (function_exists('fastcgi_finish_request')) {
        fastcgi_finish_request();
    }

    try {
        $settings = getMailSettings();
        if ((int) $settings['is_enabled'] !== 1 || (int) $settings['notify_questions'] !== 1) {
            return;
        }

        $question = findQuestionById($questionId);
        if ($question === null) {
            return;
        }

        $siteUrl = rtrim((string) APP_CONFIG['site_url'], '/');
        $guestName = (string) $question['name'];
        $contact = (string) $question['contact'];

        $subject = normalizeMailHeaderLine('Новый вопрос от ' . $guestName);
        $body = implode("\n", [
            sprintf('Новый вопрос №%d', (int) $question['id']),
            '',
            sprintf('Имя: %s', $guestName),
            sprintf('Контакт: %s', $contact),
            '',
            (string) $question['message'],
            '',
            sprintf('Все вопросы: %s/admin/questions', $siteUrl),
        ]);

        $replyToEmail = isValidEmailAddress($contact) ? $contact : null;
        $replyToName = $replyToEmail !== null ? normalizeMailHeaderLine($guestName) : null;

        $config = prepareMailDeliveryConfig($settings, true);
        if (!$config['ok']) {
            $recipientsText = implode(', ', $config['recipients']);
            addMailLogEntry('question', $recipientsText, $subject, 'failed', $config['error']);
            error_log('Question notification failed (#' . $questionId . '): ' . $config['error']);
            return;
        }

        deliverPlainTextMail(
            'question',
            $settings,
            $config['password'],
            $config['recipients'],
            $subject,
            $body,
            $replyToEmail,
            $replyToName
        );
    } catch (Throwable $exception) {
        error_log('Question notification unexpected error (#' . $questionId . '): ' . $exception->getMessage());
    }
}

function deliverPlainTextMail(
    string $kind,
    array $settings,
    string $password,
    array $recipients,
    string $subject,
    string $body,
    ?string $replyToEmail,
    ?string $replyToName
): array {
    $recipientsText = implode(', ', $recipients);
    $cleanSubject = normalizeMailHeaderLine($subject);

    try {
        $mailer = createMailer($settings, $password);
        foreach ($recipients as $recipient) {
            $mailer->addAddress($recipient);
        }

        if ($replyToEmail !== null && isValidEmailAddress($replyToEmail)) {
            $mailer->addReplyTo($replyToEmail, $replyToName ?? '');
        }

        $mailer->isHTML(false);
        $mailer->Subject = $cleanSubject;
        $mailer->Body = str_replace("\n", "\r\n", str_replace(["\r\n", "\r"], "\n", $body));
        $mailer->send();

        addMailLogEntry($kind, $recipientsText, $cleanSubject, 'sent', '');

        return ['success' => true, 'error' => ''];
    } catch (Throwable $exception) {
        $safeError = sanitizeMailError(
            $exception->getMessage(),
            $password,
            (string) ($settings['username'] ?? '')
        );
        addMailLogEntry($kind, $recipientsText, $cleanSubject, 'failed', $safeError);
        error_log(sprintf('Mail delivery failed [%s]: %s', $kind, $safeError));

        return ['success' => false, 'error' => $safeError];
    }
}
