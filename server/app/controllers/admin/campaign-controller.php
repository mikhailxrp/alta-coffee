<?php

declare(strict_types=1);

function showAdminCampaigns(): void
{
    $statusLabels = getCampaignStatusLabels();
    $campaigns = [];
    foreach (getAllCampaigns() as $campaign) {
        $statusKey = (string) $campaign['status'];
        $campaigns[] = [
            ...$campaign,
            'status_label' => $statusLabels[$statusKey] ?? $statusKey,
            'created_label' => formatAdminDateTime((string) $campaign['created_at']),
            'started_label' => $campaign['started_at'] !== null ? formatAdminDateTime((string) $campaign['started_at']) : '—',
            'finished_label' => $campaign['finished_at'] !== null ? formatAdminDateTime((string) $campaign['finished_at']) : '—',
        ];
    }

    renderAdminLayout('admin/campaigns/index', [
        'campaigns' => $campaigns,
        'csrfToken' => getCsrfToken(),
    ], 'Рассылки — Админка Альта-Кофе', 'campaigns');
}

function showAdminCampaignCreateForm(): void
{
    $styleLabels = getMailTemplateStyleLabels();
    $templates = [];
    foreach (getAllMailTemplates() as $template) {
        $styleKey = (string) $template['style'];
        $templates[] = [
            ...$template,
            'style_label' => $styleLabels[$styleKey] ?? $styleKey,
        ];
    }

    renderAdminLayout('admin/campaigns/new', [
        'templates' => $templates,
        'csrfToken' => getCsrfToken(),
    ], 'Новая рассылка — Админка Альта-Кофе', 'campaigns');
}

function createAdminCampaign(): void
{
    $rawTemplateId = filter_var($_POST['template_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if (!is_int($rawTemplateId)) {
        setFlashMessage('error', 'Выбери шаблон для создания рассылки.');
        redirect('/admin/campaigns/new', 303);
    }

    $template = findMailTemplateById($rawTemplateId);
    if ($template === null) {
        setFlashMessage('error', 'Выбранный шаблон не найден.');
        redirect('/admin/campaigns/new', 303);
    }

    $campaignId = createCampaignFromTemplate($template);
    setFlashMessage('success', 'Черновик рассылки создан из шаблона «' . (string) $template['name'] . '».');
    redirect('/admin/campaigns/' . $campaignId . '/edit', 303);
}

function showAdminCampaignEditForm(int $id): void
{
    $campaign = findCampaignById($id);
    if ($campaign === null) {
        http_response_code(404);
        echo renderTemplate('pages/404');
        return;
    }

    if ((string) $campaign['status'] !== 'draft') {
        redirect('/admin/campaigns/' . $id, 303);
    }

    renderAdminCampaignEditPage($campaign, formatCampaignFormValues($campaign), [], 200);
}

function updateAdminCampaign(int $id): void
{
    $campaign = findCampaignById($id);
    if ($campaign === null) {
        http_response_code(404);
        echo renderTemplate('pages/404');
        return;
    }

    if ((string) $campaign['status'] !== 'draft') {
        setFlashMessage('error', 'Запущенную или отправленную рассылку редактировать нельзя.');
        redirect('/admin/campaigns/' . $id, 303);
    }

    $input = $_POST;
    $input['body'] = postText('body');

    $validation = validateMailTemplateData($input);
    if ($validation['errors'] !== []) {
        renderAdminCampaignEditPage($campaign, $validation['values'], $validation['errors'], 422);
        return;
    }

    updateCampaignDraft($id, $validation['data']);
    setFlashMessage('success', 'Черновик рассылки сохранён.');
    redirect('/admin/campaigns/' . $id . '/edit', 303);
}

function deleteAdminCampaign(int $id): void
{
    $campaign = findCampaignById($id);
    if ($campaign === null) {
        http_response_code(404);
        echo renderTemplate('pages/404');
        return;
    }

    if ((string) $campaign['status'] !== 'draft') {
        setFlashMessage('error', 'Удалить можно только черновик рассылки.');
        redirect('/admin/campaigns', 303);
    }

    deleteCampaignDraftById($id);
    setFlashMessage('success', 'Черновик рассылки удалён.');
    redirect('/admin/campaigns', 303);
}

function previewAdminCampaign(int $id): void
{
    $campaign = findCampaignById($id);
    if ($campaign === null) {
        http_response_code(404);
        echo renderTemplate('pages/404');
        return;
    }

    $rendered = renderNewsletterEmail($campaign, getPreviewUnsubscribeUrl());
    header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; img-src https: data:");
    header('Content-Type: text/html; charset=utf-8');
    echo $rendered['html'];
}

function testAdminCampaign(int $id): void
{
    $campaign = findCampaignById($id);
    if ($campaign === null) {
        http_response_code(404);
        echo renderTemplate('pages/404');
        return;
    }

    $result = sendNewsletterTestEmail($campaign);
    setFlashMessage($result['success'] ? 'success' : 'error', $result['message']);
    $redirectTarget = (string) $campaign['status'] === 'draft'
        ? '/admin/campaigns/' . $id . '/edit'
        : '/admin/campaigns/' . $id;
    redirect($redirectTarget, 303);
}

function startAdminCampaign(int $id): void
{
    $campaign = findCampaignById($id);
    if ($campaign === null) {
        http_response_code(404);
        echo renderTemplate('pages/404');
        return;
    }

    if ((string) $campaign['status'] !== 'draft') {
        setFlashMessage('error', 'Эта рассылка уже была запущена.');
        redirect('/admin/campaigns/' . $id, 303);
    }

    $mailSettings = getMailSettings();
    $mailConfig = prepareMailDeliveryConfig($mailSettings, false);
    if (!$mailConfig['ok']) {
        setFlashMessage('error', $mailConfig['error']);
        redirect('/admin/campaigns/' . $id . '/edit', 303);
    }

    $validation = validateMailTemplateData($campaign);
    if ($validation['errors'] !== []) {
        setFlashMessage('error', 'Исправь ошибки в полях рассылки перед запуском.');
        redirect('/admin/campaigns/' . $id . '/edit', 303);
    }

    $bracketFields = findBracketPlaceholdersInEmailContent($campaign);
    if ($bracketFields !== []) {
        setFlashMessage(
            'error',
            'Замени заготовки в квадратных скобках […] перед запуском (поля: ' . implode(', ', array_values($bracketFields)) . ').'
        );
        redirect('/admin/campaigns/' . $id . '/edit', 303);
    }

    if (countSubscribers() === 0) {
        setFlashMessage('error', 'Нет активных подписчиков для отправки.');
        redirect('/admin/campaigns/' . $id . '/edit', 303);
    }

    $total = startCampaignTransaction($id);
    if ($total <= 0) {
        setFlashMessage('error', 'Не удалось запустить рассылку: нет активных подписчиков или статус уже изменился.');
        redirect('/admin/campaigns/' . $id . '/edit', 303);
    }

    setFlashMessage('success', 'Рассылка запущена. Отправляем письма порциями.');
    redirect('/admin/campaigns/' . $id, 303);
}

function showAdminCampaignProgress(int $id): void
{
    $campaign = findCampaignById($id);
    if ($campaign === null) {
        http_response_code(404);
        echo renderTemplate('pages/404');
        return;
    }

    if ((string) $campaign['status'] === 'draft') {
        redirect('/admin/campaigns/' . $id . '/edit', 303);
    }

    $stats = getCampaignProgressStats($id);
    $processed = $stats['sent'] + $stats['failed'] + $stats['skipped'];
    $failedRecipients = $stats['status'] === 'sent' ? getFailedCampaignRecipients($id) : [];
    $statusLabels = getCampaignStatusLabels();

    renderAdminLayout('admin/campaigns/progress', [
        'campaign' => $campaign,
        'statusLabel' => $statusLabels[(string) $campaign['status']] ?? (string) $campaign['status'],
        'startedLabel' => $campaign['started_at'] !== null ? formatAdminDateTime((string) $campaign['started_at']) : '—',
        'finishedLabel' => $campaign['finished_at'] !== null ? formatAdminDateTime((string) $campaign['finished_at']) : '—',
        'stats' => $stats,
        'processed' => $processed,
        'failedRecipients' => $failedRecipients,
        'batchPauseMs' => (int) (APP_CONFIG['campaign_batch_pause_ms'] ?? 1000),
        'csrfToken' => getCsrfToken(),
    ], 'Рассылка «' . (string) $campaign['name'] . '» — Админка Альта-Кофе', 'campaigns');
}

function sendAdminCampaignBatch(int $id): void
{
    // Доступ и CSRF уже проверены в runApplication() — закрываем сессию до отправки писем,
    // чтобы не блокировать параллельные запросы в админке.
    $isJson = isJsonRequest();
    session_write_close();

    $result = sendCampaignBatch($id);

    if ($isJson) {
        if ($result['success']) {
            sendJson([
                'success' => true,
                'data' => $result['data'],
            ], 200);
        }

        sendJson([
            'success' => false,
            'errors' => [
                'form' => $result['error'],
            ],
        ], $result['http_status']);
    }

    startSession();
    if ($result['success']) {
        $data = $result['data'];
        if (($data['status'] ?? '') === 'sent') {
            setFlashMessage('success', 'Рассылка завершена.');
        } else {
            setFlashMessage('success', sprintf('Порция отправлена. Осталось получателей: %d.', (int) ($data['pending'] ?? 0)));
        }
    } else {
        setFlashMessage('error', $result['error']);
    }

    redirect('/admin/campaigns/' . $id, 303);
}

function renderAdminCampaignEditPage(array $campaign, array $values, array $errors, int $status): void
{
    renderAdminLayout('admin/campaigns/edit', [
        'campaignId' => (int) $campaign['id'],
        'campaignName' => (string) $campaign['name'],
        'formAction' => '/admin/campaigns/' . (int) $campaign['id'],
        'values' => $values,
        'errors' => $errors,
        'styleLabels' => getMailTemplateStyleLabels(),
        'placeholders' => getAllowedEmailPlaceholders(),
        'activeSubscribersCount' => countSubscribers(),
        'csrfToken' => getCsrfToken(),
    ], 'Редактирование рассылки — Админка Альта-Кофе', 'campaigns', $status);
}

function formatCampaignFormValues(array $campaign): array
{
    return [
        'name' => (string) $campaign['name'],
        'style' => (string) $campaign['style'],
        'subject' => (string) $campaign['subject'],
        'preheader' => (string) $campaign['preheader'],
        'badge' => (string) $campaign['badge'],
        'heading' => (string) $campaign['heading'],
        'body' => (string) $campaign['body'],
        'button_text' => (string) $campaign['button_text'],
        'button_url' => (string) $campaign['button_url'],
    ];
}
