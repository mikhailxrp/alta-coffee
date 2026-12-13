# Страница заказа и комментарии

Страница `/admin/orders/{id}` открывается **вкладкой внутри админки**: список заказов
остаётся на месте, заказ подгружается в панель рядом с ним. Показывает все данные заявки,
смену статуса и внутренние комментарии администраторов.

## Маршруты

| Метод | Путь | Обработчик |
|-------|------|------------|
| GET | `/admin/orders/{id}` | `showAdminOrder()` — карточка заказа |
| POST | `/admin/orders/{id}/status` | `updateAdminOrderStatus()` — смена статуса (с `return_to=detail`) |
| POST | `/admin/orders/{id}/comment` | `addAdminOrderComment()` — новый комментарий |

## Список заказов

- Время получения и название позиции в строке — ссылки `data-order-open` на карточку заказа.
- В последней колонке «Действия» — кнопка «Открыть» (тоже открывает вкладку).
- Клик перехватывает `admin-order-tabs.js`: заказ подгружается через
  `GET /admin/orders/{id}?fragment=1` и открывается вкладкой «Заказ №{id}», список не теряется.
- Вкладки живут в `sessionStorage` (`admin_orders_open_tabs`), закрываются крестиком;
  «Заказы» — постоянная первая вкладка.
- Если заказ удалён, вкладка закрывается с уведомлением «Заказ №N не найден».
  При сетевой ошибке панель показывает карточку с кнопкой «Повторить» и не уводит со страницы.
- Без JS ссылки ведут на обычную страницу `/admin/orders/{id}`.
- Live-обновление (`components/admin-order-row.tpl` + `admin-live-orders.js`) подставляет
  ссылкам `[data-order-open]` адрес и `data-order-id` при перерисовке строк.

## Комментарии

Таблица `order_comments` (миграция `005-order-comments.sql`):

| Поле | Назначение |
|------|------------|
| `order_id` | заказ, `ON DELETE CASCADE` |
| `admin_id` | автор-администратор, `ON DELETE SET NULL` |
| `author_login` | логин на момент написания (снимок) |
| `body` | текст, 1–1000 символов |
| `created_at` | время по Москве |

- Лента только для администраторов: гость комментариев не видит, в письма они не попадают.
- Комментарии не редактируются и не удаляются из интерфейса — это история работы с заказом.
- Новый комментарий не меняет `orders.updated_at`: поле «Обновлён» отражает изменения
  самого заказа (статус), а время комментария видно в ленте.
- Добавление — обычная POST-форма с CSRF и PRG на `/admin/orders/{id}#order-comments`.

## Файлы

- контроллер — `server/app/controllers/admin/order-controller.php`;
- модель — `server/app/models/order-comment-model.php`;
- шаблон — `server/templates/admin/orders/show.tpl`;
- строка списка — `server/templates/components/admin-order-row.tpl`;
- стили — `assets/css/admin/admin-order.css`;
- миграция — `server/database/migrations/005-order-comments.sql`.
