<?php

declare(strict_types=1);

function handleOrderForm(): void
{
    if (!allowPublicFormSubmission('order')) {
        return;
    }

    $settings = getSiteSettings();
    $validation = validateOrderRequestData($_POST, $settings);

    if ($validation['errors'] !== []) {
        respondFormError($validation['errors'], 'hits');
        return;
    }

    $data = $validation['data'];
    $orderId = createOrder($data);
    register_shutdown_function('notifyAboutNewOrder', $orderId);

    $dateLabel = formatPickupSuccessDateLabel($data['pickup_date']);
    $message = sprintf(
        'Заявка принята! Соберём заказ %s к %s на %s.',
        $dateLabel,
        $data['pickup_time'],
        (string) $settings['address_street']
    );

    respondFormSuccess($message, 'hits');
}

function handleQuestionForm(): void
{
    if (!allowPublicFormSubmission('question')) {
        return;
    }

    $input = $_POST;
    $input['message'] = postText('message');
    $validation = validateQuestionRequestData($input);

    if ($validation['errors'] !== []) {
        respondFormError($validation['errors'], 'contacts');
        return;
    }

    $questionId = createQuestion($validation['data']);
    register_shutdown_function('notifyAboutNewQuestion', $questionId);
    $message = 'Спасибо! Вопрос принят — бариста ответит в течение 15 минут в рабочее время.';

    respondFormSuccess($message, 'contacts');
}

function handleSubscribeForm(): void
{
    if (!allowPublicFormSubmission('subscribe')) {
        return;
    }

    $validation = validateSubscriberRequestData($_POST);

    if ($validation['errors'] !== []) {
        respondFormError($validation['errors'], 'first-cup');
        return;
    }

    createSubscriberIfNotExists($validation['data']['email']);

    $settings = getSiteSettings();
    $message = sprintf(
        'Готово! Твой промокод на скидку %d%% на первый кофе: %s. Назови его бариста у стойки.',
        (int) $settings['subscribe_discount_percent'],
        (string) $settings['promo_code']
    );

    respondFormSuccess($message, 'first-cup');
}

function allowPublicFormSubmission(string $formType): bool
{
    $limits = APP_CONFIG['public_form_limits'];
    $windowSeconds = (int) $limits['window_seconds'];
    if (consumePublicFormLimit($formType, getClientIp(), (int) $limits[$formType], $windowSeconds)) {
        return true;
    }

    $message = 'Слишком много отправок. Попробуй снова через 15 минут.';
    header('Retry-After: ' . $windowSeconds);
    if (isJsonRequest()) {
        sendJson(['success' => false, 'errors' => ['form' => $message]], 429);
    }

    http_response_code(429);
    echo renderTemplate('pages/error', [
        'status' => 429,
        'title' => 'Слишком много отправок',
        'message' => $message,
    ]);

    return false;
}

function respondFormSuccess(string $message, string $anchor): void
{
    if (isJsonRequest()) {
        sendJson([
            'success' => true,
            'data' => [
                'message' => $message,
            ],
        ], 200);
    }

    setFlashMessage('success', $message);
    redirect('/#' . $anchor, 303);
}

function respondFormError(array $errors, string $anchor): void
{
    if (isJsonRequest()) {
        sendJson([
            'success' => false,
            'errors' => $errors,
        ], 422);
    }

    $firstError = (string) (reset($errors) ?: 'Проверь правильность заполнения формы.');
    setFlashMessage('error', $firstError);
    redirect('/#' . $anchor, 303);
}
