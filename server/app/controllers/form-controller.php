<?php

declare(strict_types=1);

function handleOrderForm(): void
{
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
