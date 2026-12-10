<?php

declare(strict_types=1);

function getAdminOrdersViewData(array $query): array
{
    $timezone = new DateTimeZone(APP_CONFIG['timezone']);
    $todayYmd = (new DateTimeImmutable('now', $timezone))->format('Y-m-d');
    $statusLabels = getOrderStatusLabels();
    $categoryLabels = getProductCategoryLabels();

    $rawDate = is_string($query['date'] ?? null) ? trim($query['date']) : '';
    $onlyUpcoming = $rawDate === 'upcoming';
    $dateFilter = $todayYmd;

    if ($onlyUpcoming) {
        $dateFilter = '';
    } elseif ($rawDate !== '' && isValidYmdDate($rawDate, $timezone)) {
        $dateFilter = $rawDate;
    }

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
        'returnDate' => $onlyUpcoming ? 'upcoming' : $dateFilter,
    ];
}

function showAdminOrders(): void
{
    $viewData = getAdminOrdersViewData($_GET);
    $viewData['csrfToken'] = getCsrfToken();
    $viewData['liveIntervalMs'] = (int) APP_CONFIG['admin_live_poll_seconds'] * 1000;

    renderAdminLayout('admin/orders/index', $viewData, 'Заказы — Админка Альта-Кофе', 'orders');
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

    redirect(buildOrdersReturnUrl($_POST), 303);
}

function buildOrdersReturnUrl(array $post): string
{
    $timezone = new DateTimeZone(APP_CONFIG['timezone']);
    $statusLabels = getOrderStatusLabels();
    $query = [];

    $returnDate = is_string($post['return_date'] ?? null) ? trim($post['return_date']) : '';
    if ($returnDate === 'upcoming' || ($returnDate !== '' && isValidYmdDate($returnDate, $timezone))) {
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
