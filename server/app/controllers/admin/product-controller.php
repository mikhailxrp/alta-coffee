<?php

declare(strict_types=1);

function getProductCategoryLabels(): array
{
    return [
        'drinks' => 'Напитки',
        'beans' => 'Зерно',
        'merch' => 'Мерч',
    ];
}

function resolveProductCategory(mixed $rawCategory): string
{
    $category = is_string($rawCategory) ? trim($rawCategory) : '';

    return in_array($category, getAllowedProductCategories(), true) ? $category : 'drinks';
}

function showAdminProducts(): void
{
    $activeCategory = resolveProductCategory($_GET['category'] ?? 'drinks');
    $products = getProductsByCategory($activeCategory);
    $counts = getProductCountsByCategory();

    renderAdminLayout('admin/products/index', [
        'activeCategory' => $activeCategory,
        'categoryLabels' => getProductCategoryLabels(),
        'categoryCounts' => $counts,
        'products' => $products,
        'csrfToken' => getCsrfToken(),
    ], 'Товары — Админка Альта-Кофе', 'products');
}

function showAdminProductCreateForm(): void
{
    $category = resolveProductCategory($_GET['category'] ?? 'drinks');

    renderAdminLayout('admin/products/form', [
        'isEdit' => false,
        'formAction' => '/admin/products',
        'backCategory' => $category,
        'categoryLabels' => getProductCategoryLabels(),
        'product' => null,
        'values' => [
            'category' => $category,
            'title' => '',
            'badge' => '',
            'variant' => '',
            'description' => '',
            'price' => '',
            'image_alt' => '',
            'is_published' => '1',
        ],
        'errors' => [],
        'csrfToken' => getCsrfToken(),
    ], 'Новый товар — Админка Альта-Кофе', 'products');
}

function createAdminProduct(): void
{
    $input = $_POST;
    $input['description'] = postText('description');
    $imageFile = isset($_FILES['image']) && is_array($_FILES['image']) ? $_FILES['image'] : null;

    $validation = validateProductData($input, $imageFile, true);
    if ($validation['errors'] !== []) {
        $backCategory = resolveProductCategory($validation['values']['category']);

        renderAdminLayout('admin/products/form', [
            'isEdit' => false,
            'formAction' => '/admin/products',
            'backCategory' => $backCategory,
            'categoryLabels' => getProductCategoryLabels(),
            'product' => null,
            'values' => $validation['values'],
            'errors' => $validation['errors'],
            'csrfToken' => getCsrfToken(),
        ], 'Новый товар — Админка Альта-Кофе', 'products', 422);
        return;
    }

    $savedImage = saveUploadedImage((array) $imageFile, (string) $validation['image_mime'], 'products');

    try {
        createProduct([
            ...$validation['data'],
            'image_path' => $savedImage['path'],
            'image_width' => $savedImage['width'],
            'image_height' => $savedImage['height'],
        ]);
    } catch (Throwable $exception) {
        deleteUploadedImage($savedImage['path']);
        throw $exception;
    }

    setFlashMessage('success', 'Товар добавлен.');
    redirect('/admin/products?category=' . urlencode((string) $validation['data']['category']), 303);
}

function showAdminProductEditForm(int $id): void
{
    $product = findProductById($id);
    if ($product === null) {
        http_response_code(404);
        echo renderTemplate('pages/404');
        return;
    }

    renderAdminLayout('admin/products/form', [
        'isEdit' => true,
        'formAction' => '/admin/products/' . $id,
        'backCategory' => (string) $product['category'],
        'categoryLabels' => getProductCategoryLabels(),
        'product' => $product,
        'values' => [
            'category' => (string) $product['category'],
            'title' => (string) $product['title'],
            'badge' => (string) $product['badge'],
            'variant' => (string) $product['variant'],
            'description' => (string) $product['description'],
            'price' => (string) $product['price'],
            'image_alt' => (string) $product['image_alt'],
            'is_published' => (int) $product['is_published'] === 1 ? '1' : '0',
        ],
        'errors' => [],
        'csrfToken' => getCsrfToken(),
    ], 'Редактирование товара — Админка Альта-Кофе', 'products');
}

function updateAdminProduct(int $id): void
{
    $product = findProductById($id);
    if ($product === null) {
        http_response_code(404);
        echo renderTemplate('pages/404');
        return;
    }

    $input = $_POST;
    $input['description'] = postText('description');
    $imageFile = isset($_FILES['image']) && is_array($_FILES['image']) ? $_FILES['image'] : null;

    $validation = validateProductData($input, $imageFile, false);
    if ($validation['errors'] !== []) {
        renderAdminLayout('admin/products/form', [
            'isEdit' => true,
            'formAction' => '/admin/products/' . $id,
            'backCategory' => (string) $product['category'],
            'categoryLabels' => getProductCategoryLabels(),
            'product' => $product,
            'values' => $validation['values'],
            'errors' => $validation['errors'],
            'csrfToken' => getCsrfToken(),
        ], 'Редактирование товара — Админка Альта-Кофе', 'products', 422);
        return;
    }

    $newImage = null;
    if ($validation['image_mime'] !== null) {
        $newImage = saveUploadedImage((array) $imageFile, (string) $validation['image_mime'], 'products');
    }

    $payload = [
        ...$validation['data'],
        'image_path' => $newImage !== null ? $newImage['path'] : (string) $product['image_path'],
        'image_width' => $newImage !== null ? $newImage['width'] : (int) $product['image_width'],
        'image_height' => $newImage !== null ? $newImage['height'] : (int) $product['image_height'],
    ];
    $categoryChanged = $payload['category'] !== (string) $product['category'];

    try {
        updateProduct($id, $payload, $categoryChanged);
    } catch (Throwable $exception) {
        if ($newImage !== null) {
            deleteUploadedImage($newImage['path']);
        }
        throw $exception;
    }

    if ($newImage !== null) {
        deleteUploadedImage((string) $product['image_path']);
    }

    setFlashMessage('success', 'Товар сохранён.');
    redirect('/admin/products?category=' . urlencode((string) $payload['category']), 303);
}

function deleteAdminProduct(int $id): void
{
    $product = findProductById($id);
    if ($product === null) {
        http_response_code(404);
        echo renderTemplate('pages/404');
        return;
    }

    deleteProductById($id);
    deleteUploadedImage((string) $product['image_path']);

    setFlashMessage('success', 'Товар удалён.');
    redirect('/admin/products?category=' . urlencode((string) $product['category']), 303);
}

function moveAdminProduct(int $id): void
{
    $product = findProductById($id);
    if ($product === null) {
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
    $moved = moveProductInCategory($id, (string) $product['category'], $direction, $targetId);
    if (isJsonRequest()) {
        if (!$moved) {
            sendJson(['success' => false, 'errors' => ['form' => 'Не удалось изменить порядок. Обнови список и повтори действие.']], 422);
        }
        sendJson(['success' => true, 'data' => ['message' => 'Порядок товаров сохранён.']]);
    }
    if ($moved) {
        setFlashMessage('success', 'Порядок товаров обновлён.');
    } elseif ($targetId !== null) {
        setFlashMessage('error', 'Не удалось изменить порядок. Список мог измениться — попробуй ещё раз.');
    }

    redirect('/admin/products?category=' . urlencode((string) $product['category']), 303);
}

function toggleAdminProduct(int $id): void
{
    $product = findProductById($id);
    if ($product === null) {
        http_response_code(404);
        echo renderTemplate('pages/404');
        return;
    }

    $nextState = toggleProductPublished($id);
    $message = $nextState === 1 ? 'Товар снова показан на сайте.' : 'Товар скрыт с сайта.';
    setFlashMessage('success', $message);

    redirect('/admin/products?category=' . urlencode((string) $product['category']), 303);
}
