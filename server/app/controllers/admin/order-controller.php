<?php

declare(strict_types=1);

function getAdminOrdersViewData(array $query): array
{
    $timezone = new DateTimeZone(APP_CONFIG['timezone']);
    $todayYmd = (new DateTimeImmutable('now', $timezone))->format('Y-m-d');
    $statusLabels = getOrderStatusLabels();
    $categoryLabels = getProductCategoryLabels();

    $rawDate = is_string($query['date'] ?? null) ? trim($query['date']) : '';
    $hasSpecificDate = $rawDate !== '' && isValidYmdDate($rawDate, $timezone);
    $onlyUpcoming = !$hasSpecificDate;
    $dateFilter = $hasSpecificDate ? $rawDate : '';

    $rawStatus = is_string($query['status'] ?? null) ? trim($query['status']) : '';
    $statusFilter = array_key_exists($rawStatus, $statusLabels) ? $rawStatus : '';

    $rawOrders = getFilteredOrders(
        $onlyUpcoming ? null : $dateFilter,
        $onlyUpcoming,
        $todayYmd,
        $statusFilter !== '' ? $statusFilter : null
    );

    $orders = [];
    foreach ($rawOrders as $order) {
        $pickupParts = formatOrderPickupDisplay((string) $order['pickup_at'], $timezone);
        $categoryKey = (string) $order['category'];
        $orders[] = [
            'id' => (int) $order['id'],
            'status' => (string) $order['status'],
            'pickupTimeLabel' => $pickupParts['time'],
            'pickupDateLabel' => $pickupParts['date'],
            'itemTitle' => (string) $order['item_title'],
            'formattedPrice' => formatPrice((int) $order['item_price']),
            'categoryLabel' => $categoryLabels[$categoryKey] ?? $categoryKey,
            'name' => (string) $order['name'],
            'phone' => (string) $order['phone'],
            'phoneHref' => formatPhoneHref((string) $order['phone']),
            'note' => (string) $order['note'],
        ];
    }

    $signature = sha1(json_encode($orders, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));

    return [
        'orders' => $orders,
        'count' => count($orders),
        'signature' => $signature,
        'todayYmd' => $todayYmd,
        'dateFilter' => $dateFilter,
        'onlyUpcoming' => $onlyUpcoming,
        'statusFilter' => $statusFilter,
        'statusLabels' => $statusLabels,
        'returnDate' => $dateFilter,
    ];
}

function showAdminOrders(): void
{
    $viewData = getAdminOrdersViewData($_GET);
    $viewData['csrfToken'] = getCsrfToken();
    $viewData['liveIntervalMs'] = (int) APP_CONFIG['admin_live_poll_seconds'] * 1000;

    renderAdminLayout('admin/orders/index', $viewData, 'Заказы — Админка Альта-Кофе', 'orders');
}

function isOrderFragmentRequest(): bool
{
    return is_string($_GET['fragment'] ?? null) && $_GET['fragment'] === '1';
}

function getAdminOrdersLiveData(): void
{
    session_write_close();
    $viewData = getAdminOrdersViewData($_GET);

    sendJson([
        'success' => true,
        'data' => [
            'signature' => $viewData['signature'],
            'count' => $viewData['count'],
            'orders' => $viewData['orders'],
        ],
    ], 200);
}

function updateAdminOrderStatus(int $id): void
{
    $order = findOrderById($id);
    if ($order === null) {
        http_response_code(404);
        echo renderTemplate('pages/404');
        return;
    }

    $statusLabels = getOrderStatusLabels();
    $newStatus = is_string($_POST['status'] ?? null) ? trim($_POST['status']) : '';

    if (!array_key_exists($newStatus, $statusLabels)) {
        setFlashMessage('error', 'Недопустимый статус заказа.');
    } else {
        updateOrderStatus($id, $newStatus);
        setFlashMessage('success', 'Статус заказа обновлён.');
    }

    $returnTo = is_string($_POST['return_to'] ?? null) ? trim($_POST['return_to']) : '';
    if ($returnTo === 'detail') {
        redirect('/admin/orders/' . $id, 303);
    }

    redirect(buildOrdersReturnUrl($_POST), 303);
}

function showAdminOrder(int $id): void
{
    $order = findOrderById($id);
    if ($order === null) {
        http_response_code(404);
        echo renderTemplate('pages/404');
        return;
    }

    $timezone = new DateTimeZone(APP_CONFIG['timezone']);
    $pickupParts = formatOrderPickupDisplay((string) $order['pickup_at'], $timezone);
    $statusLabels = getOrderStatusLabels();
    $categoryLabels = getProductCategoryLabels();
    $status = (string) $order['status'];
    $note = (string) $order['note'];

    $comments = [];
    foreach (getOrderComments($id) as $comment) {
        $comments[] = [
            'author' => (string) $comment['author_login'],
            'created_label' => formatAdminDateTime((string) $comment['created_at']),
            'body' => (string) $comment['body'],
        ];
    }

    $viewData = [
        'order' => [
            'id' => (int) $order['id'],
            'status' => $status,
            'status_label' => $statusLabels[$status] ?? $status,
            'pickup_date_label' => $pickupParts['date'],
            'pickup_time_label' => $pickupParts['time'],
            'item_title' => (string) $order['item_title'],
            'formatted_price' => formatPrice((int) $order['item_price']),
            'category_label' => $categoryLabels[(string) $order['category']] ?? (string) $order['category'],
            'name' => (string) $order['name'],
            'phone' => (string) $order['phone'],
            'phone_href' => formatPhoneHref((string) $order['phone']),
            'note' => $note !== '' ? $note : '—',
            'created_label' => formatAdminDateTime((string) $order['created_at']),
            'updated_label' => formatAdminDateTime((string) $order['updated_at']),
        ],
        'statusLabels' => $statusLabels,
        'comments' => $comments,
        'csrfToken' => getCsrfToken(),
    ];

    if (isOrderFragmentRequest()) {
        echo renderTemplate('admin/orders/show', $viewData);
        return;
    }

    renderAdminLayout('admin/orders/show', $viewData, 'Заказ №' . $id . ' — Админка Альта-Кофе', 'orders');
}

function addAdminOrderComment(int $id): void
{
    $order = findOrderById($id);
    if ($order === null) {
        http_response_code(404);
        echo renderTemplate('pages/404');
        return;
    }

    $body = postText('body');
    $bodyLength = mb_strlen($body, 'UTF-8');
    if ($bodyLength < 1 || $bodyLength > 1000) {
        setFlashMessage('error', 'Комментарий должен быть от 1 до 1000 символов.');
        redirect('/admin/orders/' . $id . '#order-comments-' . $id, 303);
    }

    $adminId = isset($_SESSION['admin_id']) ? (int) $_SESSION['admin_id'] : null;
    createOrderComment($id, $adminId, getAuthenticatedAdminLogin(), $body);
    setFlashMessage('success', 'Комментарий добавлен.');

    redirect('/admin/orders/' . $id . '#order-comments-' . $id, 303);
}

function buildOrdersReturnUrl(array $post): string
{
    $timezone = new DateTimeZone(APP_CONFIG['timezone']);
    $statusLabels = getOrderStatusLabels();
    $query = [];

    $returnDate = is_string($post['return_date'] ?? null) ? trim($post['return_date']) : '';
    if ($returnDate !== '' && isValidYmdDate($returnDate, $timezone)) {
        $query['date'] = $returnDate;
    }

    $returnStatus = is_string($post['return_status'] ?? null) ? trim($post['return_status']) : '';
    if (array_key_exists($returnStatus, $statusLabels)) {
        $query['status'] = $returnStatus;
    }

    return '/admin/orders' . ($query !== [] ? '?' . http_build_query($query) : '');
}

function isValidYmdDate(string $value, DateTimeZone $timezone): bool
{
    $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $value, $timezone);

    return $parsed !== false && $parsed->format('Y-m-d') === $value;
}

function formatOrderPickupDisplay(string $pickupAt, DateTimeZone $timezone): array
{
    try {
        $dt = (new DateTimeImmutable($pickupAt))->setTimezone($timezone);
        return [
            'time' => $dt->format('H:i'),
            'date' => $dt->format('d.m.Y'),
        ];
    } catch (Throwable) {
        return [
            'time' => substr($pickupAt, 11, 5),
            'date' => substr($pickupAt, 0, 10),
        ];
    }
}
