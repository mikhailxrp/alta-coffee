# Серверная часть — этапы 1–8

## Состояние

Лендинг и страница 404 работают на PHP и шаблонах `server/templates/` с данными и JSON-LD
из SQLite (`server/storage/database.sqlite`). Формы лендинга (`/forms/order`, `/forms/question`,
`/forms/subscribe`) принимаются на сервере, валидируются, защищены CSRF и сохраняются в SQLite
(JSON для `fetch` и PRG без JS). В админ-панели реализованы авторизация, сводка, настройки,
товары, FAQ, отзывы, а также разделы заявок: заказы (`/admin/orders`), вопросы
(`/admin/questions`) и подписчики (`/admin/subscribers` + экспорт CSV). Подготовка к публикации
(`/llms.txt`, `robots.txt`, `deploy.md`, `README.md`) относится к этапу 9.

Этап 0 пропущен по указанию пользователя начать с этапа 1. Исходный коммит перед
переносом: `831a8e940eebcd74b0c252ae657241ced5450182`. Для сравнения и будущего сида:
`git show 831a8e940eebcd74b0c252ae657241ced5450182:index.html`.

## Запуск и поток запроса

- OSPanel, Apache и PHP 8.3; локальный адрес — `https://alta-coffee.local/`.
- `index.php` подключает `server/app/bootstrap.php` и вызывает `runApplication()`.
- Bootstrap задаёт `Europe/Moscow`, подключает функции, выключает показ внутренних
  ошибок и направляет их в `server/storage/logs/app.log`.
- `server/config/routes.php` содержит маршруты. На этом этапе реализован только `GET /`.
- Роутер сравнивает метод и путь без query string; `{id}` допускает только цифры.
  Неизвестный путь возвращает 404, неподходящий метод — 405 с `Allow`.
- Контроллер готовит HTML секций через `renderTemplate()` и передаёт его layout.
  Только готовая разметка внутренних шаблонов выводится без `e()`; строки данных
  и значения атрибутов экранируются через `e()`.
- `renderTemplate()` использует `extract(EXTR_SKIP)`, буферизацию и `include`;
  при исключении очищает свой буфер. Имена шаблонов не берутся из URL.

## Ассеты и безопасность

- Лимиты публичных форм и сроки админских сессий описаны в
  [request-protection.md](../product/logic/request-protection.md).
  Счётчики — `public-form-limit-model.php`, подключаются в bootstrap;
  контроллер форм возвращает 429 до записи и почты при превышении лимита.
  Сроки сессии проверяет `helpers/auth.php`; ядро обновляет активность до маршрутизации,
  исключая фоновый опрос и отправку порций рассылки.

- Карта бандлов находится в `server/config/app.php`. `asset()` возвращает путь
  от корня с первыми десятью символами SHA-256; отсутствие сборки вызывает исключение
  с инструкцией `Запусти php bin/build-assets.php`.
- Все локальные ссылки на ресурсы в шаблонах начинаются с `/`.
- Сессия `alta_session`: `HttpOnly`, `SameSite=Lax`, `Secure` при HTTPS
  (включая `X-Forwarded-Proto: https`), строгий режим идентификаторов.
- CSRF хранится в сессии, создаётся через `random_bytes()`, сравнивается через
  `hash_equals()`. Ядро проверяет токен перед вызовом обработчика POST-маршрута;
  публичные обработчики POST появятся на этапе 7. Их пока нет, поэтому POST на `/`
  возвращает 405, а не имитирует приём заявки.
- `.htaccess` сохраняет зеркало, MIME, кеширование и сжатие. Закрывает `server/`,
  `docs/`, `bin/`, пути с точкой в начале сегмента, SQLite, логи, Markdown и `.tpl`.
  Остальные запросы к несуществующим файлам направляются в `index.php`.
- Внутренняя ошибка возвращает общую HTML-страницу 500 без деталей и зависимости
  от наличия сборки ассетов. Страницы ошибок 405/500 используют `pages/error.tpl`.
- `server/storage/*` и `uploads/*` исключены из Git, кроме корневых `.gitkeep`.

## Заявки в админке (этап 8)

- **Заказы** (`GET /admin/orders`, `POST /admin/orders/{id}/status`, `order-controller.php`):
  по умолчанию показываются все предстоящие заказы (`>= сегодня`, `Europe/Moscow`), сортировка
  по `pickup_at`, фильтр по конкретной дате и статусу (`new` «Новый», `confirmed` «Подтверждён»,
  `done` «Выдан», `cancelled` «Отменён»), быстрые ссылки «Все предстоящие» и «Сегодня».
  В таблице: время и дата получения, позиция/цена/категория, имя, телефон (`tel:`-ссылка),
  комментарий и форма смены статуса с CSRF и возвратом к текущему фильтру.
- **Вопросы** (`GET /admin/questions`, `POST /admin/questions/{id}/status`, `question-controller.php`):
  новые сверху, вкладки фильтра по статусу (`new` «Новый», `answered` «Отвечен») со счётчиками,
  смена статуса с CSRF.
- **Подписчики** (`GET /admin/subscribers`, `GET /admin/subscribers/export`, `subscriber-controller.php`):
  новые сверху, экспорт в CSV с UTF-8 BOM (`\xEF\xBB\xBF`), разделителем `;`, переводом строк
  `\r\n` и заголовком кириллицей для корректного открытия в Excel.

## Проверки этапа 8

- PHP lint всех 85 файлов `.php` и `.tpl` и сборка `bin/build-assets.php` — без ошибок.
- Live HTTPS (`https://alta-coffee.local/`):
  - Защита `/admin/orders`, `/admin/questions`, `/admin/subscribers`, `/admin/subscribers/export` → `303 /admin/login` без входа.
  - Заказ, вопрос и подписка с лендинга сразу отображаются в админке (включая `tel:`-ссылку).
  - Фильтры по дате, «Все предстоящие» и статусам работают, смена статуса заказа и вопроса сохраняется в SQLite с PRG.
  - Экспорт `/admin/subscribers/export` отдаёт `text/csv; charset=utf-8` с UTF-8 BOM, разделителем `;` и кириллицей.
- Chromium (320 px): `/admin/orders?date=upcoming`, `/admin/questions` и `/admin/subscribers`
  без горизонтального переполнения страницы и ошибок консоли.

## Приём форм лендинга (этап 7)

- Публичные маршруты: `POST /forms/order`, `POST /forms/question`, `POST /forms/subscribe`
  (`server/app/controllers/form-controller.php`).
- Проверка слотов заказа (`server/app/services/pickup-slot-service.php`): шаг 15 мин, запас
  (`drinks` 15 мин, `beans`/`merch` 30 мин), горизонт 7 дней, часы работы из `site_settings`,
  время сервера по Москве (`Europe/Moscow`), сохранение `pickup_at` в ISO 8601 с поясом.
- Сервер игнорирует присланные `category` и `item` и берёт данные только опубликованного
  товара по `product_id` (`findPublishedProductById()`), сохраняя снимок названия и цены в `orders`.
- Валидаторы: `order-validator.php`, `question-validator.php`, `subscriber-validator.php`.
  Повторный email в `/forms/subscribe` обрабатывается через `INSERT OR IGNORE` и возвращает успех.
- Режимы ответа: JSON (`200`/`422`/`419`) при `Accept: application/json`; без JS — PRG
  (`303 /#…`) с flash-сообщением в `.notify-list` при загрузке лендинга.
- В `assets/js/modules/form.js` удалён демо-код, добавлен `fetch` с выводом ошибок у полей
  и `errors.form` через `notify()`; `modal.js` заполняет скрытый `product_id`.

## Проверки этапа 7

- PHP lint всех файлов `.php` и `.tpl` и сборка `bin/build-assets.php` — без ошибок.
- Live HTTPS (`https://alta-coffee.local/forms/*`):
  - Без CSRF → `419` (JSON и HTML).
  - `/forms/order`: прошедшее время, вне часов работы, напиток не на сегодня, зерно > 7 дней,
    скрытый/несуществующий `product_id` → `422`; валидный заказ (при подмене `category`/`item`)
    сохраняет снимок из БД (`orders`), возвращает `200` с текстом даты/времени/адреса.
  - `/forms/question`: ошибки полей → `422`, валидный вопрос сохраняется в `questions`.
  - `/forms/subscribe`: невалидный email → `422`, валидный сохраняется в `subscribers`,
    повторный email (включая другой регистр) возвращает успех без дубля в БД.
  - PRG без `Accept: application/json` → `303 /#first-cup` с отображением уведомления на `/`.
- Chromium: отправка формы вопроса и подписки через UI (`fetch`), серверные ошибки и успешные
  уведомления работают без ошибок консоли.

## FAQ и отзывы (этап 6)

- FAQ (`/admin/faq`, `/admin/faq/new`, `/admin/faq/{id}/edit`, `/delete`, `/move`, `/toggle`):
  `faq-controller.php`, `faq-validator.php`, `faq-model.php`, шаблоны `admin/faq/index.tpl` и `form.tpl`.
  Валидация: вопрос 1–200, ответ 1–1500 (`postText`, абзацы разделяются пустой строкой).
  Изменения и скрытие сразу отражаются в секции FAQ и в `FAQPage` JSON-LD.
- Отзывы (`/admin/reviews`, `/admin/reviews/new`, `/admin/reviews/{id}/edit`, `/delete`, `/move`, `/toggle`):
  `review-controller.php`, `review-validator.php`, `review-model.php`, шаблоны `admin/reviews/index.tpl` и `form.tpl`.
  Валидация: автор 1–60, текст 1–500 (`postText`), оценка 1–5, фото (обязательно при создании,
  ресайз GD без увеличения до 940 px в `uploads/reviews/*.webp`), `photo_alt` 1–150.
  Удаление и замена фото удаляют только файлы в `uploads/`, статические фото сида сохраняются.

## Проверки этапа 6

- PHP lint всех 74 файлов `.php` и `.tpl` — без ошибок.
- Live HTTPS (`https://alta-coffee.local/admin/faq` и `/admin/reviews`):
  - Валидация (`422`), создание многоабзацного FAQ → `<p>` на `/` и в `FAQPage` JSON-LD,
    правка, сдвиг вверх, скрытие (исчезает с `/` и из JSON-LD) и удаление.
  - Создание отзыва с PNG 1200×800 и оценкой 4 → WebP 940×627 в `uploads/reviews/`,
    вывод на `/` с 4 заполненными и 1 пустой звездой (`Оценка: 4 из 5`), замена фото (500×400
    без увеличения, старый файл удалён), сдвиг, скрытие и удаление с очисткой файла.
- Chromium: слайдер отзывов на `/` проверен с 1, 2 и 5 опубликованными отзывами;
  `/admin/faq` и `/admin/reviews` на 320 px без горизонтального переполнения и ошибок консоли.

## Товары и загрузка изображений (этап 5)

- Маршруты: `GET /admin/products` (`?category=drinks|beans|merch`), `GET /admin/products/new`,
  `POST /admin/products`, `GET /admin/products/{id}/edit`, `POST /admin/products/{id}`,
  `POST /admin/products/{id}/delete`, `POST /admin/products/{id}/move`,
  `POST /admin/products/{id}/toggle` (`server/app/controllers/admin/product-controller.php`).
- Валидация (`server/app/validators/product-validator.php`): категория `drinks|beans|merch`,
  название 1–80, бейдж 0–40, вариант 0–30, описание 1–300 (`postText`), цена 1–100000,
  `image_alt` 1–150, фото обязательно при создании и необязательно при правке, флаг `is_published`.
- Загрузка и обработка фото (`server/app/services/image-service.php`, `server/config/images.php`):
  до 5 МБ, проверка расширения и содержимого через `finfo` (`image/jpeg`, `image/png`, `image/webp`),
  ресайз через GD без увеличения до ширины 640 px, сохранение в `uploads/products/<random>.webp`
  (качество 82, с сохранением прозрачности). При замене или удалении удаляются только файлы из
  `uploads/`, файлы сида в `assets/img/` не удаляются никогда. Подробнее — [images.md](images.md).
- Новый товар и товар при смене категории попадают в конец категории (`MAX(sort_order) + 1`).
  Сдвиг вверх/вниз и смена категории выполняются в транзакциях. Удаление подтверждается
  через нативный `<dialog>` (`admin-confirm.js`).

## Проверки этапа 5

- PHP lint всех 66 файлов `.php` и `.tpl` и сборка `bin/build-assets.php` — без ошибок.
- Live HTTPS (`https://alta-coffee.local/admin/products`):
  - Проверка всех 3 вкладок (`drinks`, `beans`, `merch`), отказ поддельному `.jpg` через `finfo` (`422`).
  - Создание напитка с PNG 1000×800 → WebP 640×512 в `uploads/products/`, появление на `/` и в JSON-LD.
  - Редактирование с заменой фото (JPG 400×300 → WebP 400×300 без увеличения, старый файл удалён)
    и сменой категории на `merch` → перенос в конец `merch`, обновление `/` и JSON-LD.
  - Сдвиг вверх (`direction=up`), скрытие (`toggle` → пропадает с `/` и из JSON-LD),
    удаление (`delete` → строка и загруженный файл удалены).
  - Удаление товара со ссылкой на `assets/img/menu-11.webp` не удаляет файл из сида.
- Chromium (320 px): на `/admin/products` таблица прокручивается внутри `.admin-table__wrap`
  без переполнения страницы, кнопка «Удалить» открывает `<dialog>` подтверждения;
  `/admin/products/new?category=beans` без переполнения и ошибок консоли.

## Настройки лендинга (этап 4)

- Маршруты: `GET /admin/settings` и `POST /admin/settings` (`server/app/controllers/admin/settings-controller.php`).
- Все поля `site_settings` сгруппированы в пять `<fieldset>`: «Адрес», «Часы работы»,
  «Контакты», «Акция», «Рейтинг» (`server/templates/admin/settings.tpl`).
- Серверная валидация (`server/app/validators/settings-validator.php`):
  строки адреса 1–120 символов; `opens_at` и `closes_at` — `HH:MM` кратно 15 минутам
  и `opens_at < closes_at`; телефон 10–15 цифр; валидный email; ссылки с `https://`;
  скидка 1–90; промокод `^[A-Z0-9]{3,20}$` с приведением к верхнему регистру;
  рейтинг 1.0–5.0 с шагом 0.1; число отзывов 0–100000.
- При ошибках валидации форма перерисовывается со статусом 422, ошибками у полей
  (`aria-invalid="true"`, `aria-describedby`) и сохранением введённых значений;
  при успехе выполняется PRG (`303 /admin/settings`) с flash-сообщением.

## Проверки этапа 4

- PHP lint всех 60 файлов `.php` и `.tpl` — без ошибок; сборка `bin/build-assets.php` прошла чисто.
- Live HTTPS (`https://alta-coffee.local/admin/settings`):
  - Без входа → `303 /admin/login`; `POST` без CSRF → `419`.
  - Невалидные данные (все 12 правил + `opens_at >= closes_at`) → `422`, ошибки у каждого поля,
    введённые значения сохраняются.
  - Валидное сохранение (`promo_code = 'coffee15'`, `opens_at = '08:30'`, `closes_at = '20:00'`,
    новый адрес, контакты, скидка, рейтинг) → `303 /admin/settings` с flash-уведомлением,
    промокод сохранён как `COFFEE15`, а `/` сразу отразил изменения (включая `data-*` модалки).
- Chromium (320 px и 1280 px): 5 групп, 14 полей, без горизонтального переполнения и ошибок консоли.

## Вход в админку и сводка (этап 3)

- Администраторы создаются и обновляются только через CLI `server/bin/create-admin.php <логин>`
  (пароль вводится через `STDIN`, минимум 10 символов, хэш `password_hash()`).
- Любой запрос к `/admin` и `/admin/*` (кроме `/admin/login`) без авторизованной сессии
  перенаправляется 303 на `/admin/login`.
- При входе используется `password_verify()`, после успеха — `session_regenerate_id(true)`.
- Защита от перебора: таблица `login_attempts`, максимум 5 неудачных попыток с одного IP
  за 15 минут; 6-я попытка блокируется до конца окна (HTTP 429) с единым текстом.
- Выход `/admin/logout` принимает только `POST` с валидным CSRF-токеном (на `GET` — 405,
  без CSRF — 419).
- Сводка `/admin` выводит число новых заказов на сегодня, новых вопросов и подписчиков.
- В `layouts/admin.tpl` и `layouts/admin-auth.tpl` установлен `<meta name="robots" content="noindex, nofollow">`.
- В `bin/build-assets.php` и `server/config/app.php` добавлены бандлы `admin.css` и `admin.js`
  (с модулем `admin-confirm.js` на нативном `<dialog>`).

## Проверки этапа 3

- PHP lint всех 57 файлов `.php` и `.tpl` (PHP 8.3 из OSPanel) и `bin/build-assets.php` — без ошибок.
- `create-admin.php`: отказ на пароле < 10 символов, создание нового администратора и обновление
  пароля существующего.
- Live HTTPS (`https://alta-coffee.local/`):
  - Без входа `/admin`, `/admin/`, `/admin/settings`, `/admin/products`, `/admin/unknown` → `303 /admin/login`.
  - 5 неверных попыток входа → `422` с единым текстом для неверного логина и пароля; 6-я попытка
    (даже с верным паролем) → `429` с текстом блокировки.
  - Вход с верным паролем регенерирует cookie сессии и открывает сводку `/admin` (`200`, `noindex, nofollow`).
  - `GET /admin/logout` → `405` (`Allow: POST`), `POST /admin/logout` без CSRF → `419` (сессия сохраняется),
    `POST /admin/logout` с CSRF → `303 /admin/login` и сброс сессии.
- Chromium (320 px и десктоп): `/admin/login` и `/admin` без горизонтального переполнения и ошибок консоли.

## База данных и данные лендинга (этап 2)

- Схема БД — `server/database/schema.sql` (описание таблиц — [docs/app/database-schema.md](../app/database-schema.md)).
- Миграции схемы — `server/database/migrations/NNN-описание.sql` и CLI-скрипт `server/bin/migrate.php`
  (запускать PHP 8.3 из OSPanel). Изменение схемы — новый файл миграции + правка `schema.sql`,
  применение к существующей БД — `migrate.php`. `init-db.php` при создании БД с нуля отмечает все
  текущие миграции применёнными в таблице `schema_migrations`.
- Сид — `server/database/seed.php` (дословный перенос из коммита `831a8e940eebcd74b0c252ae657241ced5450182`:
  настройки, 11 напитков, 6 зерна, 6 мерча, 5 FAQ, 3 отзыва).
- Инициализация и сброс — `server/bin/init-db.php` (запускать PHP 8.3 из OSPanel; флаг `--reset` пересоздаёт файл).
- Подключение — `server/app/core/database.php`: одно соединение PDO на запрос,
  `ERRMODE_EXCEPTION`, `FETCH_ASSOC`, `EMULATE_PREPARES = false`, `PRAGMA foreign_keys = ON`,
  `PRAGMA busy_timeout = 5000`.
- Чтение и запись — `settings-model.php`, `product-model.php`, `faq-model.php`, `review-model.php`,
  `content-block-model.php`.
- Подготовка данных и сборка JSON-LD массивом (`json_encode`) — `server/app/services/landing-data-service.php`.
- Повторяющаяся разметка вынесена в `server/templates/components/`:
  `product-card.tpl`, `review-card.tpl`, `faq-item.tpl`, `stars.tpl`.

## Проверки этапа 2

- PHP lint всех 39 файлов `.php` и `.tpl` (PHP 8.3 из OSPanel) — без ошибок.
- `init-db.php` и `init-db.php --reset` создают и наполняют `server/storage/database.sqlite`.
- Видимый текст ответа `/` (8393 символа после удаления `<script>`, `strip_tags()` и схлопывания
  пробелов) совпадает с `git show 831a8e940eebcd74b0c252ae657241ced5450182:index.html` 1:1;
  декодированный JSON-LD идентичен исходному.
- Контрольный `grep` по `server/templates/landing/*.tpl` и `server/templates/components/*.tpl`
  не находит захардкоженных значений из сида.
- Правка `closes_at = '20:00'` в SQLite проверена в Chromium на `https://alta-coffee.local/`:
  обновились hero, подвал, JSON-LD, подсказка и последний слот модалки (`19:45`), консоль без ошибок.

## Проверки этапа 1

Проверено PHP 8.3 из OSPanel и в Chromium по локальному HTTPS:

- PHP lint всех PHP-файлов и `.tpl`; сборка `bin/build-assets.php`.
- Текст ответа `/` после `strip_tags()` и схлопывания пробелов совпадает
  с исходным `index.html` указанного коммита, включая неизменённый JSON-LD.
- `GET /` — 200; служебные каталоги и запрещённые расширения — 403;
  неизвестная страница — 404; `POST /` — 405 с `Allow: GET`.
- Cookie по HTTPS содержит `Secure`, `HttpOnly`, `SameSite=Lax`.
- Вкладки трёх категорий, раскрытие/сворачивание пяти дополнительных напитков,
  модалки, даты для зерна, время получения, Escape, слайдер отзывов.
- Демо-отправка заказа, вопроса и подписки; ошибки обязательных полей вопроса.
- На ширине 320 px нет горизонтального переполнения; мобильное меню открывается
  и закрывается после перехода по ссылке. На десктопе изображения загружаются,
  JSON-LD разбирается как JSON; при обычной загрузке нет ошибок консоли и сети.
- Числовой `{id}`, отклонение нечислового `{id}`, CSRF с верным/неверным токеном
  и значением-массивом, экранирование HTML, путь к сборке с хэшем.

Артефакты локальной проверки находятся в игнорируемой `.playwright-mcp/`.

## Что проверить вручную

1. На `https://alta-coffee.local/` сравнить внешний вид с исходным лендингом,
   пройти вкладки и «Показать все напитки» / «Свернуть».
2. Открыть заказ напитка и зерна, выбрать дату/время; проверить вопрос и подписку.
   Уведомления остаются демонстрационными, данные не сохраняются.
3. Проверить навигацию клавиатурой, возврат фокуса после закрытия модалки и
   мобильную навигацию на ширине 320 px.
4. Открыть `/нет-такой-страницы`: должна отображаться прежняя страница 404.
5. В DevTools проверить отсутствие ошибок при обычной загрузке, запросы ассетов
   из `/assets/build/` с `?v=`, cookie `alta_session` с тремя флагами.

Следующий этап — публикация (динамический `/llms.txt`, `robots.txt`, `docs/specs/deploy.md`, `README.md`) (этап 9).
