<?php

declare(strict_types=1);

function showUnsubscribePage(string $token): void
{
    if (!isValidUnsubscribeToken($token)) {
        renderInvalidUnsubscribePage();
        return;
    }

    $subscriber = findSubscriberByUnsubscribeToken($token);
    if ($subscriber === null) {
        renderInvalidUnsubscribePage();
        return;
    }

    http_response_code(200);
    echo renderTemplate('pages/unsubscribe', [
        'state' => 'confirm',
        'token' => $token,
        'csrfToken' => getCsrfToken(),
    ]);
}

function handleUnsubscribe(string $token): void
{
    if (!isValidUnsubscribeToken($token)) {
        renderInvalidUnsubscribePage();
        return;
    }

    if (!markSubscriberUnsubscribedByToken($token)) {
        renderInvalidUnsubscribePage();
        return;
    }

    http_response_code(200);
    echo renderTemplate('pages/unsubscribe', [
        'state' => 'done',
        'token' => $token,
        'csrfToken' => getCsrfToken(),
    ]);
}

function isValidUnsubscribeToken(string $token): bool
{
    return preg_match('/\A[a-f0-9]{32}\z/', $token) === 1;
}

function renderInvalidUnsubscribePage(): void
{
    http_response_code(404);
    echo renderTemplate('pages/unsubscribe', [
        'state' => 'invalid',
        'token' => '',
        'csrfToken' => '',
    ]);
}
