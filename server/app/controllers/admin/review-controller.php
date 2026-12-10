<?php

declare(strict_types=1);

function showAdminReviews(): void
{
    renderAdminLayout('admin/reviews/index', [
        'reviews' => getAllReviews(),
        'csrfToken' => getCsrfToken(),
    ], 'Отзывы — Админка Альта-Кофе', 'reviews');
}

function showAdminReviewCreateForm(): void
{
    renderAdminLayout('admin/reviews/form', [
        'isEdit' => false,
        'formAction' => '/admin/reviews',
        'review' => null,
        'values' => [
            'author_name' => '',
            'text' => '',
            'rating' => '5',
            'photo_alt' => '',
            'is_published' => '1',
        ],
        'errors' => [],
        'csrfToken' => getCsrfToken(),
    ], 'Новый отзыв — Админка Альта-Кофе', 'reviews');
}

function createAdminReview(): void
{
    $input = $_POST;
    $input['text'] = postText('text');
    $photoFile = isset($_FILES['photo']) && is_array($_FILES['photo']) ? $_FILES['photo'] : null;

    $validation = validateReviewData($input, $photoFile, true);
    if ($validation['errors'] !== []) {
        renderAdminLayout('admin/reviews/form', [
            'isEdit' => false,
            'formAction' => '/admin/reviews',
            'review' => null,
            'values' => $validation['values'],
            'errors' => $validation['errors'],
            'csrfToken' => getCsrfToken(),
        ], 'Новый отзыв — Админка Альта-Кофе', 'reviews', 422);
        return;
    }

    $savedPhoto = saveUploadedImage((array) $photoFile, (string) $validation['photo_mime'], 'reviews');

    try {
        createReview([
            ...$validation['data'],
            'photo_path' => $savedPhoto['path'],
            'photo_width' => $savedPhoto['width'],
            'photo_height' => $savedPhoto['height'],
        ]);
    } catch (Throwable $exception) {
        deleteUploadedImage($savedPhoto['path']);
        throw $exception;
    }

    setFlashMessage('success', 'Отзыв добавлен.');
    redirect('/admin/reviews', 303);
}

function showAdminReviewEditForm(int $id): void
{
    $review = findReviewById($id);
    if ($review === null) {
        http_response_code(404);
        echo renderTemplate('pages/404');
        return;
    }

    renderAdminLayout('admin/reviews/form', [
        'isEdit' => true,
        'formAction' => '/admin/reviews/' . $id,
        'review' => $review,
        'values' => [
            'author_name' => (string) $review['author_name'],
            'text' => (string) $review['text'],
            'rating' => (string) $review['rating'],
            'photo_alt' => (string) $review['photo_alt'],
            'is_published' => (int) $review['is_published'] === 1 ? '1' : '0',
        ],
        'errors' => [],
        'csrfToken' => getCsrfToken(),
    ], 'Редактирование отзыва — Админка Альта-Кофе', 'reviews');
}

function updateAdminReview(int $id): void
{
    $review = findReviewById($id);
    if ($review === null) {
        http_response_code(404);
        echo renderTemplate('pages/404');
        return;
    }

    $input = $_POST;
    $input['text'] = postText('text');
    $photoFile = isset($_FILES['photo']) && is_array($_FILES['photo']) ? $_FILES['photo'] : null;

    $validation = validateReviewData($input, $photoFile, false);
    if ($validation['errors'] !== []) {
        renderAdminLayout('admin/reviews/form', [
            'isEdit' => true,
            'formAction' => '/admin/reviews/' . $id,
            'review' => $review,
            'values' => $validation['values'],
            'errors' => $validation['errors'],
            'csrfToken' => getCsrfToken(),
        ], 'Редактирование отзыва — Админка Альта-Кофе', 'reviews', 422);
        return;
    }

    $newPhoto = null;
    if ($validation['photo_mime'] !== null) {
        $newPhoto = saveUploadedImage((array) $photoFile, (string) $validation['photo_mime'], 'reviews');
    }

    $payload = [
        ...$validation['data'],
        'photo_path' => $newPhoto !== null ? $newPhoto['path'] : (string) $review['photo_path'],
        'photo_width' => $newPhoto !== null ? $newPhoto['width'] : (int) $review['photo_width'],
        'photo_height' => $newPhoto !== null ? $newPhoto['height'] : (int) $review['photo_height'],
    ];

    try {
        updateReview($id, $payload);
    } catch (Throwable $exception) {
        if ($newPhoto !== null) {
            deleteUploadedImage($newPhoto['path']);
        }
        throw $exception;
    }

    if ($newPhoto !== null) {
        deleteUploadedImage((string) $review['photo_path']);
    }

    setFlashMessage('success', 'Отзыв сохранён.');
    redirect('/admin/reviews', 303);
}

function deleteAdminReview(int $id): void
{
    $review = findReviewById($id);
    if ($review === null) {
        http_response_code(404);
        echo renderTemplate('pages/404');
        return;
    }

    deleteReviewById($id);
    deleteUploadedImage((string) $review['photo_path']);

    setFlashMessage('success', 'Отзыв удалён.');
    redirect('/admin/reviews', 303);
}

function moveAdminReview(int $id): void
{
    $review = findReviewById($id);
    if ($review === null) {
        http_response_code(404);
        echo renderTemplate('pages/404');
        return;
    }

    $direction = is_string($_POST['direction'] ?? null) ? trim($_POST['direction']) : '';
    $targetId = null;
    if (array_key_exists('target_id', $_POST)) {
        $rawTargetId = filter_var($_POST['target_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $targetId = is_int($rawTargetId) ? $rawTargetId : 0;
    }
    $moved = moveReview($id, $direction, $targetId);
    if (isJsonRequest()) {
        if (!$moved) {
            sendJson(['success' => false, 'errors' => ['form' => 'Не удалось изменить порядок. Обнови список и повтори действие.']], 422);
        }
        sendJson(['success' => true, 'data' => ['message' => 'Порядок отзывов сохранён.']]);
    }
    if ($moved) {
        setFlashMessage('success', 'Порядок отзывов обновлён.');
    } elseif ($targetId !== null) {
        setFlashMessage('error', 'Не удалось изменить порядок. Список мог измениться — попробуй ещё раз.');
    }

    redirect('/admin/reviews', 303);
}

function toggleAdminReview(int $id): void
{
    $review = findReviewById($id);
    if ($review === null) {
        http_response_code(404);
        echo renderTemplate('pages/404');
        return;
    }

    $nextState = toggleReviewPublished($id);
    $message = $nextState === 1 ? 'Отзыв снова показан на сайте.' : 'Отзыв скрыт с сайта.';
    setFlashMessage('success', $message);
    redirect('/admin/reviews', 303);
}
