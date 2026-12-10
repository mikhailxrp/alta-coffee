# Текущая задача: серверная часть и админ-панель «Альта-Кофе»

Исполнители: агенты Codex. Этот файл — единственное ТЗ на фазу 2. Здесь уже приняты все
решения: не пересматривай их и не «улучшай». Если что-то не описано или противоречит
документации — **остановись и спроси пользователя** (см. «Стоп-условия»).

## Цель

1. Лендинг отдаётся PHP: страница собирается из шаблонов `.tpl` и данных SQLite. Внешне и по
   тексту она **не меняется**.
2. Админ-панель `/admin` редактирует: меню напитков, каталог (зерно, мерч), адрес и часы работы,
   контакты и акцию, рейтинг, FAQ, отзывы.
3. Формы лендинга (заказ, вопрос, подписка) сохраняются в SQLite и видны в админке.

---

## Перед началом каждого этапа

1. Прочитай [AGENTS.md](AGENTS.md) целиком и спеки, относящиеся к этапу:
   [php.md](docs/specs/php.md), [html.md](docs/specs/html.md), [css.md](docs/specs/css.md),
   [css-component-vars.md](docs/specs/css-component-vars.md), [js.md](docs/specs/js.md),
   [dod-global.md](docs/product/dod-global.md), [change-policy.md](docs/ai-rules/change-policy.md),
   [order-pickup.md](docs/product/logic/order-pickup.md).
2. Выполни `git status`. Если рабочее дерево не чистое — спроси пользователя, что делать.
3. Работай в ветке `admin-dev-branch`. **Один этап — один коммит** (сообщение
   `feat(server): этап N — …`). В `main` не сливай, ветку не пушь без просьбы пользователя.
4. Делай только текущий этап. Не забегай вперёд и не трогай то, что относится к следующим этапам.

## Окружение (важно)

- Сайт открывается в OSPanel: `http://alta-coffee.local/`, Apache + **PHP 8.3**, корень сайта —
  корень репозитория.
- `php` в PATH — это другая сборка (8.4) **без `pdo_sqlite` и `gd`**. Консольные скрипты проекта
  запускай только PHP из OSPanel:
  ```bash
  /c/OSPanel-6.5.1/modules/PHP-8.3/php.exe server/bin/init-db.php
  ```
  В нём включены `pdo_sqlite`, `gd`, `fileinfo`, `intl`, `mbstring`.
- `php bin/build-assets.php` работает любой сборкой PHP.
- Часовой пояс приложения — `Europe/Moscow` (`date_default_timezone_set` при запуске).

---

## Принятые решения (не пересматривать)

| Вопрос | Решение |
|--------|---------|
| Как данные попадают на лендинг | PHP рендерит страницу из `.tpl` и SQLite на каждый запрос. Статического `index.html` больше нет |
| Где сервер | Папка `server/` в корне. В корне только тонкий `index.php` и `.htaccess` |
| URL | Все ссылки на ассеты, картинки и страницы — **от корня**: `/assets/...`, `/uploads/...`, `/admin/...`. Относительные пути `assets/...` ломаются на `/admin/...` |
| «Меню» | Меню напитков = товары категории `drinks`. «Каталог» = `beans` и `merch`. В админке это один раздел «Товары» с вкладками по категориям |
| Категории | Фиксированные: `drinks`, `beans`, `merch`. Не редактируются, новых не добавляем |
| Часы работы | Одни на все дни недели: `opens_at`, `closes_at` (формат `HH:MM`). Выходных нет |
| Администраторы | Один или несколько, создаются только консольным скриптом. Ролей и восстановления пароля нет |
| Уведомления о заявках (email, Telegram) | Не делаем |
| Удаление | Настоящее `DELETE`, с подтверждением через `<dialog>`. Для временного скрытия — флаг `is_published` |
| Тексты секций (hero, «История», «Ритуал», карточки категорий) | Остаются в шаблонах, в админку **не** выносятся |
| Шаг слотов, запас на сборку, горизонт 7 дней | Константы в `server/config/app.php`, в админку не выносятся |
| `llms.txt` | На этапе 9 становится динамическим маршрутом |
| Стек | Как в AGENTS.md: без Composer, фреймворков, ORM, jQuery, npm |

---

## Целевая структура

```text
index.php                      ← только: require __DIR__ . '/server/app/bootstrap.php'; runApplication();
.htaccess                      ← маршрутизация на index.php + запреты (см. этап 1)
uploads/                       ← загруженные картинки (webp), в .gitignore, кроме uploads/.gitkeep
  products/  reviews/
server/
  app/
    bootstrap.php              подключает конфиг, хелперы, ядро; задаёт часовой пояс и обработку ошибок
    core/                      router.php, database.php, view.php, session.php, app.php
    controllers/               landing-controller.php, form-controller.php,
                               admin/auth-controller.php, admin/dashboard-controller.php,
                               admin/settings-controller.php, admin/product-controller.php,
                               admin/faq-controller.php, admin/review-controller.php,
                               admin/order-controller.php, admin/question-controller.php,
                               admin/subscriber-controller.php
    models/                    settings-model.php, product-model.php, faq-model.php,
                               review-model.php, order-model.php, question-model.php,
                               subscriber-model.php, admin-model.php, login-attempt-model.php
    services/                  image-service.php, pickup-slot-service.php,
                               landing-data-service.php (собирает данные и JSON-LD для лендинга)
    validators/                settings-validator.php, product-validator.php, faq-validator.php,
                               review-validator.php, order-validator.php, question-validator.php,
                               subscriber-validator.php, login-validator.php
    helpers/                   html.php (e, asset, formatPrice), request.php (postText, isJsonRequest),
                               response.php (sendJson, redirect), csrf.php, flash.php, auth.php
  config/
    app.php                    часовой пояс, пути, константы слотов, подписи кнопок, бандлы ассетов
    routes.php                 все маршруты в одном массиве
    images.php                 параметры обработки загрузок
  templates/
    layouts/                   landing.tpl, admin.tpl, admin-auth.tpl
    landing/                   head.tpl, header.tpl, hero.tpl, categories.tpl, story.tpl,
                               showcase.tpl, home-ritual.tpl, faq.tpl, reviews.tpl, footer.tpl,
                               modals.tpl, json-ld.tpl
    components/                product-card.tpl, review-card.tpl, faq-item.tpl, stars.tpl,
                               responsive-image.tpl, flash.tpl
    admin/                     login.tpl, dashboard.tpl, settings.tpl, products/*.tpl, faq/*.tpl,
                               reviews/*.tpl, orders/*.tpl, questions/*.tpl, subscribers/*.tpl
    pages/                     404.tpl, llms.tpl (этап 9)
  database/
    schema.sql                 схема (см. «Схема БД»)
    seed.php                   текущий контент лендинга
  bin/
    init-db.php                создать БД по схеме и залить сид (флаг --reset — пересоздать)
    create-admin.php           создать администратора
  storage/                     в .gitignore, кроме storage/.gitkeep
    database.sqlite
    logs/app.log
```

Имена файлов — kebab-case, имена функций — camelCase по правилам php.md (`getPublishedProductsByCategory()`,
`validateProductData()`). Каждый PHP-файл начинается с `declare(strict_types=1);`.

---

## Контракты

### Маршруты (`server/config/routes.php`)

Роутер сравнивает метод и путь. Параметр `{id}` — только цифры. Неизвестный путь → 404 из
`templates/pages/404.tpl`. Чужой метод на известном пути → 405.

**Публичные:**

| Метод | Путь | Что делает |
|-------|------|------------|
| GET | `/` | Лендинг |
| POST | `/forms/order` | Заявка «Отложить к визиту» |
| POST | `/forms/question` | Вопрос бариста |
| POST | `/forms/subscribe` | Подписка на скидку |
| GET | `/llms.txt` | Только с этапа 9 |

**Админка** (всё, кроме входа, только для авторизованного; иначе 303 на `/admin/login`):

| Метод | Путь | Что делает |
|-------|------|------------|
| GET, POST | `/admin/login` | Форма входа, вход |
| POST | `/admin/logout` | Выход |
| GET | `/admin` | Сводка: новые заказы на сегодня, новые вопросы, число подписчиков |
| GET, POST | `/admin/settings` | Настройки лендинга |
| GET | `/admin/products?category=drinks` | Список товаров категории (по умолчанию `drinks`) |
| GET | `/admin/products/new?category=…` | Форма создания |
| POST | `/admin/products` | Создать |
| GET | `/admin/products/{id}/edit` | Форма правки |
| POST | `/admin/products/{id}` | Сохранить |
| POST | `/admin/products/{id}/delete` | Удалить |
| POST | `/admin/products/{id}/move` | Поле `direction` = `up` \| `down`, сдвиг в своей категории |
| POST | `/admin/products/{id}/toggle` | Переключить `is_published` |
| … | `/admin/faq…`, `/admin/reviews…` | Тот же набор из 7 маршрутов, что у товаров, без `category` |
| GET | `/admin/orders?date=YYYY-MM-DD&status=…` | Заказы |
| POST | `/admin/orders/{id}/status` | Поле `status` |
| GET | `/admin/questions?status=…` | Вопросы |
| POST | `/admin/questions/{id}/status` | Поле `status` |
| GET | `/admin/subscribers` | Подписчики |
| GET | `/admin/subscribers/export` | CSV (UTF-8 с BOM, разделитель `;`) |

Админ-формы — обычный POST и PRG: после успеха 303 на страницу списка с flash-сообщением,
при ошибке валидации — повторный рендер формы со статусом 422, ошибками у полей и введёнными
значениями. `fetch` в админке не используем.

### Схема БД (`server/database/schema.sql`)

Соединение: `PDO('sqlite:' . путь)`, `ERRMODE_EXCEPTION`, `FETCH_ASSOC`, `EMULATE_PREPARES=false`,
сразу после подключения `PRAGMA foreign_keys = ON;` и `PRAGMA busy_timeout = 5000;`.
Время в `created_at` и `updated_at` — строка `YYYY-MM-DD HH:MM:SS` по Москве, ставит PHP (не `CURRENT_TIMESTAMP`, он в UTC).

```sql
CREATE TABLE admins (
    id            INTEGER PRIMARY KEY,
    login         TEXT    NOT NULL UNIQUE,
    password_hash TEXT    NOT NULL,
    created_at    TEXT    NOT NULL
);

CREATE TABLE login_attempts (
    id           INTEGER PRIMARY KEY,
    ip           TEXT NOT NULL,
    attempted_at TEXT NOT NULL
);
CREATE INDEX idx_login_attempts_ip ON login_attempts (ip, attempted_at);

CREATE TABLE site_settings (
    id                         INTEGER PRIMARY KEY CHECK (id = 1),
    address_street             TEXT    NOT NULL,  -- 'ул. Покровка, 24'
    address_note               TEXT    NOT NULL,  -- '4 минуты пешком от метро'
    address_area               TEXT    NOT NULL,  -- 'на Покровке'
    address_city               TEXT    NOT NULL,  -- 'Москва'
    opens_at                   TEXT    NOT NULL,  -- '08:00'
    closes_at                  TEXT    NOT NULL,  -- '21:00'
    phone                      TEXT    NOT NULL,  -- '+7 (495) 012-34-56'
    email                      TEXT    NOT NULL,  -- 'hello@altacoffee.ru'
    telegram_url               TEXT    NOT NULL,  -- 'https://t.me/'
    vk_url                     TEXT    NOT NULL,  -- 'https://vk.com/'
    subscribe_discount_percent INTEGER NOT NULL,  -- 20
    promo_code                 TEXT    NOT NULL,  -- 'ALTA20'
    rating_value               REAL    NOT NULL,  -- 4.9
    rating_count               INTEGER NOT NULL,  -- 420
    updated_at                 TEXT    NOT NULL
);

CREATE TABLE products (
    id           INTEGER PRIMARY KEY,
    category     TEXT    NOT NULL CHECK (category IN ('drinks', 'beans', 'merch')),
    title        TEXT    NOT NULL,           -- 'Бразилия Сантос'
    badge        TEXT    NOT NULL DEFAULT '', -- '#1 Хит' / '250 г · без кислинки'
    variant      TEXT    NOT NULL DEFAULT '', -- '250 г' / '500 мл' / '' у напитков
    description  TEXT    NOT NULL,
    price        INTEGER NOT NULL CHECK (price > 0), -- рубли
    image_path   TEXT    NOT NULL,           -- 'assets/img/grains-3.webp' или 'uploads/products/….webp', без ведущего /
    image_alt    TEXT    NOT NULL,
    image_width  INTEGER NOT NULL,
    image_height INTEGER NOT NULL,
    sort_order   INTEGER NOT NULL,
    is_published INTEGER NOT NULL DEFAULT 1 CHECK (is_published IN (0, 1)),
    created_at   TEXT    NOT NULL,
    updated_at   TEXT    NOT NULL
);
CREATE INDEX idx_products_category ON products (category, sort_order);

CREATE TABLE faq_items (
    id           INTEGER PRIMARY KEY,
    question     TEXT    NOT NULL,
    answer       TEXT    NOT NULL,           -- простой текст, абзацы разделены пустой строкой
    sort_order   INTEGER NOT NULL,
    is_published INTEGER NOT NULL DEFAULT 1 CHECK (is_published IN (0, 1)),
    created_at   TEXT    NOT NULL,
    updated_at   TEXT    NOT NULL
);

CREATE TABLE reviews (
    id           INTEGER PRIMARY KEY,
    author_name  TEXT    NOT NULL,
    text         TEXT    NOT NULL,           -- без «ёлочек»: кавычки добавляет шаблон, как сейчас
    rating       INTEGER NOT NULL CHECK (rating BETWEEN 1 AND 5),
    photo_path   TEXT    NOT NULL,
    photo_alt    TEXT    NOT NULL,
    photo_width  INTEGER NOT NULL,
    photo_height INTEGER NOT NULL,
    sort_order   INTEGER NOT NULL,
    is_published INTEGER NOT NULL DEFAULT 1 CHECK (is_published IN (0, 1)),
    created_at   TEXT    NOT NULL,
    updated_at   TEXT    NOT NULL
);

CREATE TABLE orders (
    id          INTEGER PRIMARY KEY,
    product_id  INTEGER REFERENCES products (id) ON DELETE SET NULL,
    item_title  TEXT    NOT NULL,  -- снимок: 'Бразилия Сантос, 250 г' на момент заказа
    item_price  INTEGER NOT NULL,  -- снимок цены
    category    TEXT    NOT NULL CHECK (category IN ('drinks', 'beans', 'merch')),
    pickup_at   TEXT    NOT NULL,  -- ISO 8601 с поясом: '2026-12-10T14:30:00+03:00'
    note        TEXT    NOT NULL DEFAULT '',
    name        TEXT    NOT NULL,
    phone       TEXT    NOT NULL,
    status      TEXT    NOT NULL DEFAULT 'new'
                CHECK (status IN ('new', 'confirmed', 'done', 'cancelled')),
    created_at  TEXT    NOT NULL,
    updated_at  TEXT    NOT NULL
);
CREATE INDEX idx_orders_pickup ON orders (pickup_at);

CREATE TABLE questions (
    id         INTEGER PRIMARY KEY,
    name       TEXT NOT NULL,
    contact    TEXT NOT NULL,
    message    TEXT NOT NULL,
    status     TEXT NOT NULL DEFAULT 'new' CHECK (status IN ('new', 'answered')),
    created_at TEXT NOT NULL,
    updated_at TEXT NOT NULL
);

CREATE TABLE subscribers (
    id         INTEGER PRIMARY KEY,
    email      TEXT NOT NULL UNIQUE COLLATE NOCASE,
    created_at TEXT NOT NULL
);
```

Подписи статусов в админке: заказы — `new` «Новый», `confirmed` «Подтверждён», `done` «Выдан»,
`cancelled` «Отменён»; вопросы — `new` «Новый», `answered` «Отвечен».

### Правила вывода данных на лендинге

| Что | Правило |
|-----|---------|
| Цена | `number_format($price, 0, '', ' ') . ' ₽'` → `2 290 ₽` (обычный пробел, как сейчас) |
| Подпись позиции в заказе (`data-order-item`) | `title` + (`variant` ? `', ' . variant` : '') + ` (цена)` → `Бразилия Сантос, 250 г (690 ₽)`. Совпадает с текущими строками 1:1 |
| Кнопка на карточке | Из `config/app.php`: `drinks` → «Забрать с собой», `beans` → «Отложить пачку», `merch` → «Отложить» |
| Свернутый список напитков | Первые **6** опубликованных напитков видны, остальные получают `hidden data-expandable-item`. Если напитков ≤ 6, кнопку «Показать все напитки» не выводить |
| Порядок | `ORDER BY sort_order, id`, только `is_published = 1` |
| Телефон в `href` | `tel:` + цифры с ведущим `+`: `+7 (495) 012-34-56` → `tel:+74950123456`. В JSON-LD — `+7-495-012-34-56` |
| Часы | Везде, где сейчас 08:00 и 21:00 (hero, подвал, `<time datetime>`, JSON-LD, подсказки модалки), — из `opens_at` / `closes_at` |
| Адрес | `address_street` — везде, где сейчас «ул. Покровка, 24»; `address_area` — «кофейня на Покровке», «Встретимся на Покровке», описание в JSON-LD |
| Скидка и промокод | «скидкой 20%» → `subscribe_discount_percent`; `ALTA20` → `promo_code` |
| Рейтинг | `4.9` → `number_format(rating_value, 1, '.', '')`, «420+» → `rating_count . '+'` |
| Звёзды отзыва | `rating` закрашенных звёзд из 5, `sr-only` «Оценка: N из 5» |
| FAQ | Первый вопрос — `<details open>`, как сейчас. Ответ: абзацы по пустой строке → `<p>`, внутри `e()` |
| `priceRange` в JSON-LD | `мин–макс ₽` по опубликованным товарам |
| JSON-LD | Строится в PHP-массив и выводится `json_encode(..., JSON_UNESCAPED_UNICODE \| JSON_UNESCAPED_SLASHES \| JSON_HEX_TAG)`. Не собирать JSON строками в шаблоне |

Контрольный список строк, которые после этапа 2 **не должны** встречаться в шаблонах лендинга
(проверяй `grep`): `Покровк`, `08:00`, `21:00`, `012-34-56`, `hello@altacoffee`, `20%`, `ALTA20`,
`4.9`, `420`, названия и цены товаров, тексты FAQ и отзывов. Исключение — тексты секций, которые
не выносятся в админку (там нет этих данных).

### Ассеты

- В `bin/build-assets.php` (`getDefaultAssetBundles()`) добавить бандлы админки:
  `assets/css/admin.css` → `assets/build/admin.css`, `assets/js/admin.js` → `assets/build/admin.js`.
- `asset(string $sourcePath): string` в `server/app/helpers/html.php`: по карте из
  `config/app.php` (`'assets/css/main.css' => 'assets/build/main.css'` и т. д.) возвращает
  `'/' . $buildPath . '?v=' . substr(hash_file('sha256', $buildFile), 0, 10)`. Если файла
  сборки нет — исключение с понятным текстом «Запусти php bin/build-assets.php».
- Страницы подключают **только** собранные файлы через `asset()`, `<script type="module">`.
- Стили админки: точка входа `assets/css/admin.css` импортирует `base/vars.css`, `base/reset.css`,
  `base/base.css`, нужные общие блоки (`btn`, `form`, `notify`) и блоки админки из
  `assets/css/admin/` (по одному блоку на файл, BEM, префикс `admin-`: `admin-layout`,
  `admin-nav`, `admin-table`, `admin-card`, `admin-toolbar`). Переменные компонентов — в
  `vars.css`, отдельными именованными блоками, как требует css-component-vars.md.
- Визуально админка — простой рабочий интерфейс на базовых токенах лендинга (шрифт Jost, цвета,
  радиусы). Без декоративных картинок, орбит и анимаций лендинга. Адаптив с 320px обязателен.
- JS админки: `assets/js/admin.js` (только импорты и `init*`), модуль
  `assets/js/modules/admin-confirm.js` — подтверждение удаления через `<dialog>`. Больше JS
  в админке не нужно.

### Формы лендинга (этап 7)

- У каждой формы: `action` (`/forms/order`, `/forms/question`, `/forms/subscribe`),
  `method="post"`, скрытое поле `csrf_token`. В форме заказа появляется скрытое `product_id`,
  `modal.js` заполняет его из `data-order-product-id` кнопки (как сейчас `category` и `item`).
- JS отправляет `fetch(form.action, { method: 'POST', body: new FormData(form), headers: { Accept: 'application/json' } })`.
  Сервер отвечает JSON, если в `Accept` есть `application/json`, иначе работает PRG
  (303 на `/#…` с flash-сообщением, которое выводится в разметке уведомления при загрузке).
- Ответы: 200 `{ "success": true, "data": { "message": "…" } }`; 422
  `{ "success": false, "errors": { "поле": "текст" } }`; ошибка CSRF — 419,
  `errors.form`. JS показывает `data.message` через `notify()`, ошибки — у полей по `name`,
  `errors.form` — через `notify(…, 'error')`. Тексты сообщений больше не хранятся в `form.js`.
- Сервер **игнорирует** присланные `category` и `item`: категорию, название и цену берёт из
  товара по `product_id` (только опубликованный, иначе 422 `errors.form`).

| Форма | Поля и проверки | `data.message` при успехе |
|-------|-----------------|---------------------------|
| order | `product_id`; `pickup_date` (`YYYY-MM-DD`); `pickup_time` (`HH:MM`) — все правила из [order-pickup.md](docs/product/logic/order-pickup.md) с часами из `site_settings`, временем сервера по Москве; `name` 1–60; `phone` 10–15 цифр, до 30 символов; `note` 0–200 | `Заявка принята! Соберём заказ {сегодня \| 12 декабря} к {HH:MM} на {address_street}.` (дата: «сегодня» или `IntlDateFormatter` `d MMMM`, ru_RU — как `formatPickupDateLabel()` в form.js) |
| question | `name` 1–60; `contact` 3–100; `message` 1–1000 (`postText`) | `Спасибо! Вопрос принят — бариста ответит в течение 15 минут в рабочее время.` |
| subscribe | `email` — `FILTER_VALIDATE_EMAIL`, до 254. Повторный email — тоже успех, без новой строки в БД и без сообщения «уже подписан» | `Готово! Твой промокод на скидку {percent}% на первый кофе: {promo_code}. Назови его бариста у стойки.` |

Ошибки слота возвращаются по ключу `pickup_time` (поле с `data-pickup-error` уже связано с ним).

### Часы и слоты на фронтенде

- Форма заказа получает атрибуты `data-opens-at="08:00"`, `data-closes-at="21:00"`,
  `data-address="ул. Покровка, 24"`.
- В `order-pickup.js` константы `OPEN_MINUTES`, `LAST_SLOT_MINUTES` и тексты
  `MODAL_DESCRIPTIONS` / `HINTS` строятся из этих атрибутов. Последний слот = закрытие минус шаг
  (15 минут). `MINUTE_OPTIONS` — по-прежнему 0/15/30/45. Логика выбора слотов не меняется.
- Те же правила в PHP — `pickup-slot-service.php`. Значения шага, запаса (`drinks` 15,
  `beans`/`merch` 30) и горизонта (7 дней) в PHP и JS должны совпадать; источник правды —
  `order-pickup.md`.

### Безопасность (для всех этапов)

- Сессия: `session_name('alta_session')`, cookie `HttpOnly`, `SameSite=Lax`, `Secure` **только
  если запрос по HTTPS** (`$_SERVER['HTTPS']` или `X-Forwarded-Proto: https`). Локально сайт
  работает по HTTP, и `Secure` всегда сломает вход.
- CSRF-токен в сессии, сравнение через `hash_equals()`. Проверка на **каждом** POST, включая
  выход, удаление, сдвиг и переключение.
- Вход: `password_verify()`, после успеха `session_regenerate_id(true)`. Ограничение: 5
  неудачных попыток с одного IP за 15 минут → вход блокируется до конца окна, текст «Слишком
  много попыток. Попробуй через 15 минут». Сообщение об ошибке входа одно на неверный логин
  и неверный пароль.
- Пароль администратора — не короче 10 символов. `create-admin.php` принимает логин аргументом,
  пароль запрашивает через `STDIN`, при существующем логине — обновляет пароль.
- Любой вывод в шаблонах — через `e()`. Никакого `innerHTML` с данными в JS.
- Загрузки (`image-service.php`): до 5 МБ; тип по `finfo` — `image/jpeg`, `image/png`,
  `image/webp`; расширение — `jpg`, `jpeg`, `png`, `webp`. Картинка пересохраняется GD в webp
  (качество 82), уменьшается до максимальной ширины из `config/images.php`: товар — 640, отзыв —
  940 (без увеличения). Имя файла — `bin2hex(random_bytes(16)) . '.webp'`. В БД пишутся путь,
  ширина и высота результата.
- При замене или удалении удаляется старый файл, **только если он лежит в `uploads/`**. Файлы в
  `assets/img/` (картинки из сида) не удаляются никогда.
- `display_errors` выключен, ошибки пишутся в `server/storage/logs/app.log`; пользователю —
  общая страница 500 без деталей.

---

## Этапы

### Этап 0. Документация под новую структуру

Только документы, без кода.

1. [php.md](docs/specs/php.md): структура — всё внутри `server/` (`server/app/...`,
   `server/templates/`, `server/config/`), корневой `index.php` — тонкая точка входа. Поправить
   все пути `app/...`, `templates/...` в тексте.
2. [html.md](docs/specs/html.md): путь `server/templates/components/responsive-image.tpl`.
3. AGENTS.md: пути в выжимке PHP, раздел «Текущее состояние», список отсутствующих документов
   (`server/config/images.php`).
4. Создать `docs/app/database-schema.md` — схема из этого файла с пояснением полей.
5. Создать `docs/product/logic/admin.md` — разделы админки, поля, правила вывода на лендинге
   (таблица «Правила вывода данных»), статусы заявок. Добавить строку в реестр AGENTS.md.
6. [order-pickup.md](docs/product/logic/order-pickup.md): поля заявки — `product_id` вместо
   `item`/`category` от клиента, часы берутся из настроек.

**Готово, когда:** в `docs/` и AGENTS.md нет путей к `app/`, `templates/`, `config/` без префикса
`server/` (проверить `grep`).

### Этап 1. Каркас сервера, страница 1:1 без БД

1. Ядро: `bootstrap.php`, роутер, рендер (`renderTemplate(string $name, array $data): string` —
   `extract` + `include` с буферизацией, layout отдельным вызовом), хелперы `e()`, `asset()`,
   `redirect()`, `sendJson()`, сессия, CSRF, страница 404.
2. Корневой `index.php`. `.htaccess`: сохранить все текущие правила (зеркало, mime, кеш,
   deflate) и добавить:
   - `DirectoryIndex index.php`;
   - `RewriteRule ^(server|docs|bin)(/|$) - [F,L]`;
   - запрет `\.(sqlite|sqlite-wal|sqlite-shm|log|md|tpl)$` и файлов, начинающихся с точки;
   - всё, что не существующий файл → `index.php [QSA,L]`;
   - убрать `ErrorDocument 404 /404.html`.
3. Перенести разметку `index.html` в `server/templates/layouts/landing.tpl` и
   `server/templates/landing/*.tpl` **без изменений текста и классов**. Пути → от корня
   (`/assets/...`), CSS и JS → `asset()`. Данные пока статичны в шаблонах.
4. `404.html` → `server/templates/pages/404.tpl`. Удалить `index.html` и `404.html` из корня.
5. `.gitignore`: `server/storage/*` и `uploads/*` с исключениями для `.gitkeep`.

**Готово, когда:**
- `http://alta-coffee.local/` выглядит как раньше; вкладки, «Показать все», модалки, выбор
  времени, слайдер, формы (пока демо) работают; консоль чистая; все запросы 200.
- Текст страницы совпадает с исходным. Проверка: сохранить ответ сервера и сравнить видимый
  текст с исходником `git show <коммит этапа 0>:index.html` после `strip_tags` и схлопывания
  пробелов — различий нет. Хэш этого коммита запиши в отчёт: он же источник для сида на этапе 2.
- `/server/app/bootstrap.php`, `/server/storage/`, `/docs/`, `/bin/build-assets.php` → 403;
  `/нет-такой-страницы` → 404 из шаблона.

### Этап 2. БД и лендинг из БД

1. `schema.sql`, `database.php` (одно соединение на запрос), `init-db.php`.
2. `seed.php` — **дословно** перенести из `index.html` (`git show <коммит этапа 0>:index.html`): 11 напитков,
   6 зерна, 6 мерча (title, badge, variant, description, price, image_path, alt, width, height, порядок),
   5 FAQ, 3 отзыва, настройки. Ничего не сокращать и не переписывать.
3. Модели на чтение, `landing-data-service.php`, вывод в шаблоны по «Правилам вывода данных»,
   JSON-LD из данных, атрибуты часов в форме заказа, правка `order-pickup.js` (см. «Часы и слоты»).
4. Компоненты `product-card.tpl`, `review-card.tpl`, `faq-item.tpl`, `stars.tpl`.

**Готово, когда:**
- Видимый текст страницы совпадает с этапом 1 (та же проверка), JSON-LD — валидный JSON с теми же
  товарами, ценами, FAQ и часами.
- Контрольный `grep` по шаблонам лендинга чистый (см. «Правила вывода данных»).
- Ручная правка в БД (например, `closes_at = '20:00'`) меняет hero, подвал, JSON-LD и последний
  слот в модалке (19:45).

### Этап 3. Вход в админку

`admins`, `login_attempts`, `create-admin.php`, `/admin/login`, `/admin/logout`, проверка доступа
ко всем `/admin/*`, layout админки (навигация: Сводка, Заказы, Вопросы, Подписчики, Товары,
FAQ, Отзывы, Настройки, Выход), сводка `/admin`, `admin.css`, `admin.js`, правка
`build-assets.php`. В `<head>` админки `<meta name="robots" content="noindex, nofollow">`.

**Готово, когда:** без входа любой `/admin/*` → `/admin/login`; неверный пароль 6 раз подряд →
блокировка; после входа доступна сводка; выход работает только POST с CSRF.

### Этап 4. Настройки

Форма `/admin/settings` со всеми полями `site_settings`, сгруппированными: «Адрес», «Часы работы»,
«Контакты», «Акция», «Рейтинг».

Проверки: строки адреса 1–120; `opens_at` и `closes_at` — `HH:MM` кратно 15 минутам,
`opens_at < closes_at`; телефон 10–15 цифр; email валидный; ссылки — `https://`; скидка 1–90;
промокод `^[A-Z0-9]{3,20}$` (приводить к верхнему регистру); рейтинг 1.0–5.0 с шагом 0.1;
число отзывов 0–100000.

**Готово, когда:** сохранение меняет лендинг сразу; ошибки показываются у полей, введённые
значения не теряются.

### Этап 5. Товары (меню напитков и каталог)

Вкладки «Напитки / Зерно / Мерч» (ссылки с `?category=`), таблица: фото, название, цена,
статус, действия (изменить, вверх, вниз, скрыть/показать, удалить). Форма: категория, название
1–80, бейдж 0–40, вариант 0–30, описание 1–300 (`postText`), цена 1–100000, фото (обязательно
при создании), alt 1–150, «Показывать на сайте». Новый товар — в конец категории
(`MAX(sort_order) + 1`). При смене категории — в конец новой.

**Готово, когда:** создание, правка, замена фото, сдвиг, скрытие и удаление сразу видны на
лендинге; скрытый товар пропадает и из JSON-LD; файлы из сида при удалении товара остаются.

### Этап 6. FAQ и отзывы

FAQ: вопрос 1–200, ответ 1–1500 (`postText`). Отзывы: автор 1–60, текст 1–500, оценка 1–5,
фото (обязательно при создании), alt 1–150. Действия — как у товаров.

**Готово, когда:** изменения видны в секциях FAQ (и FAQPage в JSON-LD) и в слайдере отзывов;
слайдер работает с 1, 2 и 5 отзывами.

### Этап 7. Приём форм

По разделу «Формы лендинга». Сначала серверная часть и PRG, затем перевод `form.js` на `fetch`
(удалить `DEMO_SUBMIT_DELAY`, `SUCCESS_MESSAGES`, `buildSuccessMessage`, `formatPickupDateLabel`).
Обновить статусы в [order-pickup.md](docs/product/logic/order-pickup.md) и README (формы больше
не демо).

**Готово, когда:** все три формы сохраняют данные; ошибки сервера видны у полей; заказ на
прошедшее время, вне часов работы, напиток не на сегодня или зерно дальше 7 дней → 422; без
CSRF → 419; форма без JS работает через PRG.

### Этап 8. Заявки в админке

- Заказы: по умолчанию дата получения = сегодня, сортировка по `pickup_at`; фильтр по дате и
  статусу, ссылка «Все предстоящие»; колонки: время получения, позиция и цена, имя, телефон
  (`tel:`-ссылка), комментарий, статус (select + кнопка «Сохранить»).
- Вопросы: новые сверху, фильтр по статусу, смена статуса.
- Подписчики: список (новые сверху), экспорт CSV.

**Готово, когда:** заявка с лендинга появляется в админке; смена статуса сохраняется; CSV
открывается в Excel с кириллицей.

### Этап 9. Публикация

1. `/llms.txt` — маршрут, шаблон `pages/llms.tpl` по текущему `llms.txt` с данными из БД
   (`Content-Type: text/plain; charset=utf-8`). Удалить статический `llms.txt` (иначе Apache
   отдаст файл вместо маршрута).
2. `robots.txt`: закрыть `/server/`, `/admin/`, `/forms/`; убрать `/app/`, `/config/`,
   `/templates/`.
3. [deploy.md](docs/specs/deploy.md): порядок выгрузки. Загружаются `index.php`, `.htaccess`,
   `robots.txt`, `sitemap.xml`, `site.webmanifest`, `server/` (без `storage/database.sqlite` и
   логов), `assets/build/`, `assets/img/`, `assets/fonts/`, `uploads/`. Не загружаются
   `assets/css/`, `assets/js/`, `docs/`, `bin/`, `.git/`. Описать первичную настройку на хостинге
   (`init-db.php`, `create-admin.php`, права на запись в `server/storage/` и `uploads/`),
   резервная копия `database.sqlite` и `uploads/`.
4. README: запуск, первичная настройка, вход в админку.

---

## Чего не делать

- Не менять дизайн, тексты и структуру лендинга. Задача — перенести, а не улучшить.
- Не добавлять Composer, библиотеки, ORM, классы-сервисы, DI, автозагрузку по PSR. Функции и `require_once`.
- Не делать JSON API для админки и SPA. Админка — серверные формы.
- Не хранить данные лендинга одновременно в БД и в шаблоне.
- Не писать SQL вне `models/`, HTML вне `templates/`, не делать запросы к БД из шаблонов.
- Не править `assets/build/` руками — только `php bin/build-assets.php`, билд коммитить.
- Не коммитить `server/storage/database.sqlite`, логи и `uploads/*`.
- Не удалять файлы из `assets/img/` и `docs/design/refs/`.

## Стоп-условия — спросить пользователя

- Требование этого файла противоречит спеке в `docs/` и это не путь `app/` → `server/app/`.
- Перенос 1:1 невозможен без изменения разметки, классов или текста.
- Нужна библиотека, расширение PHP или изменение стека.
- Рабочее дерево не чистое перед началом этапа.
- Тест из «Готово, когда» не проходит и причина вне текущего этапа.

## Отчёт после каждого этапа

По формату AGENTS.md: план, изменённые файлы, реализация, **что проверить вручную** (с
конкретными URL и действиями), следующий этап. Отдельной строкой — какие пункты «Готово, когда»
проверены и как.
