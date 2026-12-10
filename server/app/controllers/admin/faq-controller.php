<?php

declare(strict_types=1);

function showAdminFaq(): void
{
    renderAdminLayout('admin/faq/index', [
        'items' => getAllFaqItems(),
        'csrfToken' => getCsrfToken(),
    ], 'FAQ — Админка Альта-Кофе', 'faq');
}

function showAdminFaqCreateForm(): void
{
    renderAdminLayout('admin/faq/form', [
        'isEdit' => false,
        'formAction' => '/admin/faq',
        'values' => [
            'question' => '',
            'answer' => '',
            'is_published' => '1',
        ],
        'errors' => [],
        'csrfToken' => getCsrfToken(),
    ], 'Новый вопрос FAQ — Админка Альта-Кофе', 'faq');
}

function createAdminFaq(): void
{
    $input = $_POST;
    $input['answer'] = postText('answer');

    $validation = validateFaqData($input);
    if ($validation['errors'] !== []) {
        renderAdminLayout('admin/faq/form', [
            'isEdit' => false,
            'formAction' => '/admin/faq',
            'values' => $validation['values'],
            'errors' => $validation['errors'],
            'csrfToken' => getCsrfToken(),
        ], 'Новый вопрос FAQ — Админка Альта-Кофе', 'faq', 422);
        return;
    }

    createFaqItem($validation['data']);
    setFlashMessage('success', 'Вопрос добавлен.');
    redirect('/admin/faq', 303);
}

function showAdminFaqEditForm(int $id): void
{
    $item = findFaqItemById($id);
    if ($item === null) {
        http_response_code(404);
        echo renderTemplate('pages/404');
        return;
    }

    renderAdminLayout('admin/faq/form', [
        'isEdit' => true,
        'formAction' => '/admin/faq/' . $id,
        'values' => [
            'question' => (string) $item['question'],
            'answer' => (string) $item['answer'],
            'is_published' => (int) $item['is_published'] === 1 ? '1' : '0',
        ],
        'errors' => [],
        'csrfToken' => getCsrfToken(),
    ], 'Редактирование вопроса FAQ — Админка Альта-Кофе', 'faq');
}

function updateAdminFaq(int $id): void
{
    $item = findFaqItemById($id);
    if ($item === null) {
        http_response_code(404);
        echo renderTemplate('pages/404');
        return;
    }

    $input = $_POST;
    $input['answer'] = postText('answer');

    $validation = validateFaqData($input);
    if ($validation['errors'] !== []) {
        renderAdminLayout('admin/faq/form', [
            'isEdit' => true,
            'formAction' => '/admin/faq/' . $id,
            'values' => $validation['values'],
            'errors' => $validation['errors'],
            'csrfToken' => getCsrfToken(),
        ], 'Редактирование вопроса FAQ — Админка Альта-Кофе', 'faq', 422);
        return;
    }

    updateFaqItem($id, $validation['data']);
    setFlashMessage('success', 'Вопрос сохранён.');
    redirect('/admin/faq', 303);
}

function deleteAdminFaq(int $id): void
{
    $item = findFaqItemById($id);
    if ($item === null) {
        http_response_code(404);
        echo renderTemplate('pages/404');
        return;
    }

    deleteFaqItemById($id);
    setFlashMessage('success', 'Вопрос удалён.');
    redirect('/admin/faq', 303);
}

function moveAdminFaq(int $id): void
{
    $item = findFaqItemById($id);
    if ($item === null) {
        http_response_code(404);
        echo renderTemplate('pages/404');
        return;
    }

    $direction = is_string($_POST['direction'] ?? null) ? trim($_POST['direction']) : '';
    if (moveFaqItem($id, $direction)) {
        setFlashMessage('success', 'Порядок вопросов обновлён.');
    }

    redirect('/admin/faq', 303);
}

function toggleAdminFaq(int $id): void
{
    $item = findFaqItemById($id);
    if ($item === null) {
        http_response_code(404);
        echo renderTemplate('pages/404');
        return;
    }

    $nextState = toggleFaqItemPublished($id);
    $message = $nextState === 1 ? 'Вопрос снова показан на сайте.' : 'Вопрос скрыт с сайта.';
    setFlashMessage('success', $message);
    redirect('/admin/faq', 303);
}
