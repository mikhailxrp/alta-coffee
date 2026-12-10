<?php

declare(strict_types=1);

function showAdminMailTemplates(): void
{
    $styleLabels = getMailTemplateStyleLabels();
    $templates = [];
    foreach (getAllMailTemplates() as $template) {
        $styleKey = (string) $template['style'];
        $templates[] = [
            ...$template,
            'style_label' => $styleLabels[$styleKey] ?? $styleKey,
            'updated_label' => formatAdminDateTime((string) $template['updated_at']),
        ];
    }

    renderAdminLayout('admin/mail-templates/index', [
        'templates' => $templates,
        'styleLabels' => $styleLabels,
        'csrfToken' => getCsrfToken(),
    ], 'Шаблоны писем — Админка Альта-Кофе', 'mail-templates');
}

function showAdminMailTemplateCreateForm(): void
{
    $styleLabels = getMailTemplateStyleLabels();
    $requestedStyle = is_string($_GET['style'] ?? null) ? trim($_GET['style']) : 'plain';
    $style = array_key_exists($requestedStyle, $styleLabels) ? $requestedStyle : 'plain';

    $values = [
        'name' => '',
        'style' => $style,
        'subject' => '',
        'preheader' => '',
        'badge' => '',
        'heading' => '',
        'body' => '',
        'button_text' => '',
        'button_url' => '',
    ];

    if ($style !== 'plain') {
        $systemTemplate = findSystemMailTemplateByStyle($style);
        if ($systemTemplate !== null) {
            $values = [
                'name' => '',
                'style' => $style,
                'subject' => (string) $systemTemplate['subject'],
                'preheader' => (string) $systemTemplate['preheader'],
                'badge' => (string) $systemTemplate['badge'],
                'heading' => (string) $systemTemplate['heading'],
                'body' => (string) $systemTemplate['body'],
                'button_text' => (string) $systemTemplate['button_text'],
                'button_url' => (string) $systemTemplate['button_url'],
            ];
        }
    }

    renderAdminLayout('admin/mail-templates/form', [
        'isEdit' => false,
        'templateId' => null,
        'isSystem' => false,
        'formAction' => '/admin/mail-templates',
        'values' => $values,
        'errors' => [],
        'styleLabels' => $styleLabels,
        'placeholders' => getAllowedEmailPlaceholders(),
        'csrfToken' => getCsrfToken(),
    ], 'Новый шаблон письма — Админка Альта-Кофе', 'mail-templates');
}

function createAdminMailTemplate(): void
{
    $input = $_POST;
    $input['body'] = postText('body');

    $validation = validateMailTemplateData($input);
    if ($validation['errors'] !== []) {
        renderAdminLayout('admin/mail-templates/form', [
            'isEdit' => false,
            'templateId' => null,
            'isSystem' => false,
            'formAction' => '/admin/mail-templates',
            'values' => $validation['values'],
            'errors' => $validation['errors'],
            'styleLabels' => getMailTemplateStyleLabels(),
            'placeholders' => getAllowedEmailPlaceholders(),
            'csrfToken' => getCsrfToken(),
        ], 'Новый шаблон письма — Админка Альта-Кофе', 'mail-templates', 422);
        return;
    }

    $id = createMailTemplate($validation['data']);
    setFlashMessage('success', 'Шаблон письма создан.');
    redirect('/admin/mail-templates/' . $id . '/edit', 303);
}

function showAdminMailTemplateEditForm(int $id): void
{
    $template = findMailTemplateById($id);
    if ($template === null) {
        http_response_code(404);
        echo renderTemplate('pages/404');
        return;
    }

    renderAdminLayout('admin/mail-templates/form', [
        'isEdit' => true,
        'templateId' => $id,
        'isSystem' => (int) $template['is_system'] === 1,
        'formAction' => '/admin/mail-templates/' . $id,
        'values' => [
            'name' => (string) $template['name'],
            'style' => (string) $template['style'],
            'subject' => (string) $template['subject'],
            'preheader' => (string) $template['preheader'],
            'badge' => (string) $template['badge'],
            'heading' => (string) $template['heading'],
            'body' => (string) $template['body'],
            'button_text' => (string) $template['button_text'],
            'button_url' => (string) $template['button_url'],
        ],
        'errors' => [],
        'styleLabels' => getMailTemplateStyleLabels(),
        'placeholders' => getAllowedEmailPlaceholders(),
        'csrfToken' => getCsrfToken(),
    ], 'Редактирование шаблона — Админка Альта-Кофе', 'mail-templates');
}

function updateAdminMailTemplate(int $id): void
{
    $template = findMailTemplateById($id);
    if ($template === null) {
        http_response_code(404);
        echo renderTemplate('pages/404');
        return;
    }

    $input = $_POST;
    $input['body'] = postText('body');

    $validation = validateMailTemplateData($input);
    if ($validation['errors'] !== []) {
        renderAdminLayout('admin/mail-templates/form', [
            'isEdit' => true,
            'templateId' => $id,
            'isSystem' => (int) $template['is_system'] === 1,
            'formAction' => '/admin/mail-templates/' . $id,
            'values' => $validation['values'],
            'errors' => $validation['errors'],
            'styleLabels' => getMailTemplateStyleLabels(),
            'placeholders' => getAllowedEmailPlaceholders(),
            'csrfToken' => getCsrfToken(),
        ], 'Редактирование шаблона — Админка Альта-Кофе', 'mail-templates', 422);
        return;
    }

    updateMailTemplate($id, $validation['data']);
    setFlashMessage('success', 'Шаблон письма сохранён.');
    redirect('/admin/mail-templates/' . $id . '/edit', 303);
}

function duplicateAdminMailTemplate(int $id): void
{
    $copyId = duplicateMailTemplate($id);
    if ($copyId === null) {
        http_response_code(404);
        echo renderTemplate('pages/404');
        return;
    }

    setFlashMessage('success', 'Копия шаблона создана.');
    redirect('/admin/mail-templates/' . $copyId . '/edit', 303);
}

function deleteAdminMailTemplate(int $id): void
{
    $template = findMailTemplateById($id);
    if ($template === null) {
        http_response_code(404);
        echo renderTemplate('pages/404');
        return;
    }

    if ((int) $template['is_system'] === 1) {
        http_response_code(403);
        echo renderTemplate('pages/error', [
            'status' => 403,
            'title' => 'Системный шаблон нельзя удалить',
            'message' => 'Системный шаблон можно редактировать или скопировать, но не удалять.',
        ]);
        return;
    }

    deleteMailTemplateById($id);
    setFlashMessage('success', 'Шаблон удалён.');
    redirect('/admin/mail-templates', 303);
}

function previewAdminMailTemplate(int $id): void
{
    $template = findMailTemplateById($id);
    if ($template === null) {
        http_response_code(404);
        echo renderTemplate('pages/404');
        return;
    }

    $rendered = renderNewsletterEmail($template, getPreviewUnsubscribeUrl());
    header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; img-src https: data:");
    header('Content-Type: text/html; charset=utf-8');
    echo $rendered['html'];
}

function testAdminMailTemplate(int $id): void
{
    $template = findMailTemplateById($id);
    if ($template === null) {
        http_response_code(404);
        echo renderTemplate('pages/404');
        return;
    }

    $result = sendNewsletterTestEmail($template);
    setFlashMessage($result['success'] ? 'success' : 'error', $result['message']);
    redirect('/admin/mail-templates/' . $id . '/edit', 303);
}
