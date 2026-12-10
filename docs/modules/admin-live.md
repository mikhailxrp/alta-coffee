# Живое обновление сводки и списка заказов

Модуль автоматически обновляет показатели сводки `/admin` и таблицу заказов
`/admin/orders` без перезагрузки страницы, чтобы бариста видел новые заявки, вопросы,
подписки и изменения статусов с задержкой до 15 секунд.

## Как работает опрос

- Механизм: периодический `fetch` (`Accept: application/json`) без WebSocket и SSE,
  чтобы не удерживать постоянные процессы Apache/PHP на хостинге.
- Базовый интервал задаётся в [server/config/app.php](../../server/config/app.php)
  (`admin_live_poll_seconds => 15`) и передаётся в разметку через `data-live-interval`
  в миллисекундах (`15000`).
- Опрос идёт **только на видимой вкладке** (`document.visibilityState === 'visible'`):
  - при скрытии вкладки таймер и активный запрос отменяются (`AbortController`);
  - при возврате на вкладку сразу отправляется внеочередной запрос, после него
    планируется следующий через `setTimeout`.
- При ошибке сети или ответе `5xx` ошибка логируется в `console.error`, строка
  состояния показывает `Нет связи с сервером. Повторим через N с`, а задержка
  удваивается до максимума `60 с`. После первого успешного ответа возвращается
  базовый интервал `15 с` и текст `Обновляется автоматически`.
- При ответе `401` (истёкшая сессия или выход в другой вкладке) опрос останавливается,
  а в строке состояния выводится текст из `errors.form`.

## Маршруты и формат JSON

Оба маршрута защищены общей проверкой доступа `/admin/*` в [app.php](../../server/app/core/app.php)
(для запросов с `Accept: application/json` без входа возвращается `401` JSON, а обычные
HTML-страницы по-прежнему редиректят `303` на `/admin/login`). В обоих обработчиках
сразу вызывается `session_write_close()`, чтобы фоновый опрос не блокировал сессию
при параллельных POST-запросах.

### `GET /admin/live/dashboard`

Обработчик: `getAdminDashboardLiveData()` в [dashboard-controller.php](../../server/app/controllers/admin/dashboard-controller.php).
Использует общую с `showAdminDashboard()` функцию `getAdminDashboardStats()`.

```json
{
  "success": true,
  "data": {
    "todayLabel": "10.12.2026",
    "newOrdersTodayCount": 3,
    "newQuestionsCount": 1,
    "subscribersCount": 42
  }
}
```

### `GET /admin/live/orders?date=…&status=…`

Обработчик: `getAdminOrdersLiveData()` в [order-controller.php](../../server/app/controllers/admin/order-controller.php).
Использует общую с `showAdminOrders()` функцию `getAdminOrdersViewData(array $query)` —
JS передаёт текущий `window.location.search` без изменений, фильтрация остаётся на сервере.

```json
{
  "success": true,
  "data": {
    "signature": "sha1-хэш-массива-orders",
    "count": 1,
    "orders": [
      {
        "id": 17,
        "status": "new",
        "pickupTimeLabel": "14:30",
        "pickupDateLabel": "10.12.2026",
        "itemTitle": "Бразилия Сантос, 250 г",
        "formattedPrice": "690 ₽",
        "categoryLabel": "Зерно",
        "name": "Аня",
        "phone": "+7 999 000-00-00",
        "phoneHref": "tel:+79990000000",
        "note": ""
      }
    ]
  }
}
```

`signature` (`sha1(json_encode($orders))`) записывается также при первом рендере страницы
в `data-live-signature` элемента `<tbody>`. Если подпись не изменилась, таблица не
перерисовывается.

## JS-модули и хуки `data-*`

- [admin-live-poll.js](../../assets/js/modules/admin-live-poll.js) — вспомогательный модуль
  `createLivePoller({ url, interval, onData, onError })` (без `init*`).
- [admin-live-dashboard.js](../../assets/js/modules/admin-live-dashboard.js) — `initAdminLiveDashboard()`:
  - `[data-live-dashboard]`, `data-live-url`, `data-live-interval`;
  - `[data-live-metric="newOrdersTodayCount|newQuestionsCount|subscribersCount"]` (при изменении
    подсвечивается классом `.is-updated` на 2 с);
  - `[data-live-today]` (обновление даты после полуночи), `[data-live-status]`.
- [admin-live-orders.js](../../assets/js/modules/admin-live-orders.js) — `initAdminLiveOrders()`:
  - `[data-live-orders]`, `data-live-url`, `data-live-interval`, `[data-live-status]`;
  - `[data-live-empty]`, `[data-live-table-wrap]`, `[data-live-count]`, `[data-live-announce]`;
  - `[data-live-rows]` + `data-live-signature`;
  - `<template data-live-row-template>` на базе [admin-order-row.tpl](../../server/templates/components/admin-order-row.tpl)
    (клонируется через `cloneNode(true)`, данные вставляются через `textContent`, без `innerHTML`);
  - хуки внутри строки: `data-order-id`, `data-field="…"`, `data-field-href="phoneHref"`,
    `data-order-status-form`, `data-order-status-label`, `data-order-status-select`,
    `data-initial-status`.
  - новым строкам добавляется класс `.is-new` на 4 с, а в `[data-live-announce]` пишется
    `Новых заказов: N`.

## Защита от потери правок в таблице заказов

Таблица **не перерисовывается**, пока администратор взаимодействует с ней:

1. Фокус (`document.activeElement`) находится внутри `[data-live-rows]`.
2. Хотя бы у одного `<select data-order-status-select>` текущее значение отличается от
   `data-initial-status` (статус выбран, но кнопка «Сохранить» ещё не нажата).

В таком случае текущий цикл опроса пропускается; свежие данные применятся на следующем
цикле или сразу после отправки формы статуса (обычный POST + PRG).
