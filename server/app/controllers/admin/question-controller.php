<?php

declare(strict_types=1);

function showAdminQuestions(): void
{
    $statusLabels = getQuestionStatusLabels();
    $rawStatus = is_string($_GET['status'] ?? null) ? trim($_GET['status']) : '';
    $statusFilter = array_key_exists($rawStatus, $statusLabels) ? $rawStatus : '';

    $rawQuestions = getQuestionsByStatus($statusFilter !== '' ? $statusFilter : null);
    $questions = [];
    foreach ($rawQuestions as $question) {
        $contact = (string) $question['contact'];
        $questions[] = [
            ...$question,
            'created_label' => formatAdminDateTime((string) $question['created_at']),
            'is_email_contact' => filter_var($contact, FILTER_VALIDATE_EMAIL) !== false,
        ];
    }

    renderAdminLayout('admin/questions/index', [
        'questions' => $questions,
        'statusFilter' => $statusFilter,
        'statusLabels' => $statusLabels,
        'statusCounts' => getQuestionCountsByStatus(),
        'csrfToken' => getCsrfToken(),
    ], 'Вопросы — Админка Альта-Кофе', 'questions');
}

function updateAdminQuestionStatus(int $id): void
{
    $question = findQuestionById($id);
    if ($question === null) {
        http_response_code(404);
        echo renderTemplate('pages/404');
        return;
    }

    $statusLabels = getQuestionStatusLabels();
    $newStatus = is_string($_POST['status'] ?? null) ? trim($_POST['status']) : '';

    if (!array_key_exists($newStatus, $statusLabels)) {
        setFlashMessage('error', 'Недопустимый статус вопроса.');
    } else {
        updateQuestionStatus($id, $newStatus);
        setFlashMessage('success', 'Статус вопроса обновлён.');
    }

    $returnStatus = is_string($_POST['return_status'] ?? null) ? trim($_POST['return_status']) : '';
    $query = array_key_exists($returnStatus, $statusLabels) ? '?status=' . urlencode($returnStatus) : '';
    redirect('/admin/questions' . $query, 303);
}

function formatAdminDateTime(string $sqlDateTime): string
{
    $timezone = new DateTimeZone(APP_CONFIG['timezone']);
    $parsed = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $sqlDateTime, $timezone);

    return $parsed !== false ? $parsed->format('d.m.Y H:i') : $sqlDateTime;
}
