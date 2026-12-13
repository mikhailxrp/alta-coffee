# Схема базы данных

БД проекта — SQLite (`server/storage/database.sqlite`), доступ только через PDO с подготовленными запросами.
Файл схемы — [server/database/schema.sql](../../server/database/schema.sql), инициализация и сид —
`server/bin/init-db.php` и [server/database/seed.php](../../server/database/seed.php).

## Общие правила

- На соединении PDO включены `ERRMODE_EXCEPTION`, `FETCH_ASSOC`, выключена эмуляция
  подготовленных запросов, сразу выполняются `PRAGMA foreign_keys = ON;` и `PRAGMA busy_timeout = 5000;`.
- Поля `created_at` и `updated_at` хранят время по Москве (`Europe/Moscow`) в формате
  `YYYY-MM-DD HH:MM:SS` и выставляются в PHP.
- Флаги публикации `is_published` принимают только `0` или `1`.

## Таблицы

### `admins` — администраторы

| Поле | Тип | Описание |
|------|-----|----------|
| `id` | `INTEGER PRIMARY KEY` | Идентификатор |
| `login` | `TEXT NOT NULL UNIQUE` | Логин администратора |
| `password_hash` | `TEXT NOT NULL` | Хэш пароля (`password_hash()`) |
| `created_at` | `TEXT NOT NULL` | Дата создания |

### `login_attempts` — попытки входа

Индекс: `idx_login_attempts_ip (ip, attempted_at)`.

| Поле | Тип | Описание |
|------|-----|----------|
| `id` | `INTEGER PRIMARY KEY` | Идентификатор |
| `ip` | `TEXT NOT NULL` | IP-адрес клиента |
| `attempted_at` | `TEXT NOT NULL` | Время неудачной попытки |

### `public_form_limits` — счётчики публичных форм

Миграция `004-public-form-limits.sql`. Составной первичный ключ `(form_type, ip_hash)`.
Индекс `idx_public_form_limits_window (window_started_at)` для удаления истёкших окон.
Правила — [request-protection.md](../product/logic/request-protection.md).

| Поле | Тип | Описание |
|------|-----|----------|
| `form_type` | `TEXT NOT NULL` | `order`, `question` или `subscribe` |
| `ip_hash` | `TEXT NOT NULL` | SHA-256 адреса из `REMOTE_ADDR` |
| `window_started_at` | `INTEGER NOT NULL` | Начало окна, Unix timestamp |
| `attempts` | `INTEGER NOT NULL CHECK (attempts > 0)` | Число разрешённых попыток |

### `site_settings` — настройки лендинга

Хранит ровно одну запись (`id = 1`).

| Поле | Тип | Описание |
|------|-----|----------|
| `id` | `INTEGER PRIMARY KEY CHECK (id = 1)` | Фиксированный идентификатор `1` |
| `address_street` | `TEXT NOT NULL` | Улица и дом (`ул. Покровка, 24`) |
| `address_note` | `TEXT NOT NULL` | Пояснение к адресу (`4 минуты пешком от метро`) |
| `address_area` | `TEXT NOT NULL` | Район в предложном падеже (`на Покровке`) |
| `address_city` | `TEXT NOT NULL` | Город (`Москва`) |
| `opens_at` | `TEXT NOT NULL` | Время открытия `HH:MM` (`08:00`) |
| `closes_at` | `TEXT NOT NULL` | Время закрытия `HH:MM` (`21:00`) |
| `phone` | `TEXT NOT NULL` | Телефон для отображения (`+7 (495) 012-34-56`) |
| `email` | `TEXT NOT NULL` | Почта (`hello@altacoffee.ru`) |
| `telegram_url` | `TEXT NOT NULL` | Ссылка на Telegram |
| `vk_url` | `TEXT NOT NULL` | Ссылка на ВКонтакте |
| `subscribe_discount_percent` | `INTEGER NOT NULL` | Скидка по подписке в процентах (`20`) |
| `promo_code` | `TEXT NOT NULL` | Промокод на первый кофе (`ALTA20`) |
| `rating_value` | `REAL NOT NULL` | Средняя оценка (`4.9`) |
| `rating_count` | `INTEGER NOT NULL` | Число отзывов (`420`) |
| `updated_at` | `TEXT NOT NULL` | Дата последнего изменения |

### `products` — меню напитков, зерно и мерч

Индекс: `idx_products_category (category, sort_order)`.

| Поле | Тип | Описание |
|------|-----|----------|
| `id` | `INTEGER PRIMARY KEY` | Идентификатор |
| `category` | `TEXT NOT NULL` | `drinks`, `beans` или `merch` |
| `title` | `TEXT NOT NULL` | Название позиции |
| `badge` | `TEXT NOT NULL DEFAULT ''` | Подпись над заголовком (`#1 Хит`, `250 г · без кислинки`) |
| `variant` | `TEXT NOT NULL DEFAULT ''` | Вариант/фасовка (`250 г`, `500 мл`, пусто у напитков) |
| `description` | `TEXT NOT NULL` | Описание позиции |
| `price` | `INTEGER NOT NULL CHECK (price > 0)` | Цена в рублях |
| `image_path` | `TEXT NOT NULL` | Путь без ведущего `/` (`assets/img/…` или `uploads/products/…`) |
| `image_alt` | `TEXT NOT NULL` | Атрибут `alt` изображения |
| `image_width` | `INTEGER NOT NULL` | Ширина изображения в пикселях |
| `image_height` | `INTEGER NOT NULL` | Высота изображения в пикселях |
| `sort_order` | `INTEGER NOT NULL` | Порядок внутри категории |
| `is_published` | `INTEGER NOT NULL DEFAULT 1` | Показывать на сайте (`0`/`1`) |
| `created_at` | `TEXT NOT NULL` | Дата создания |
| `updated_at` | `TEXT NOT NULL` | Дата изменения |

### `faq_items` — вопросы и ответы

| Поле | Тип | Описание |
|------|-----|----------|
| `id` | `INTEGER PRIMARY KEY` | Идентификатор |
| `question` | `TEXT NOT NULL` | Текст вопроса |
| `answer` | `TEXT NOT NULL` | Простой текст ответа; абзацы разделены пустой строкой |
| `sort_order` | `INTEGER NOT NULL` | Порядок вывода |
| `is_published` | `INTEGER NOT NULL DEFAULT 1` | Показывать на сайте (`0`/`1`) |
| `created_at` | `TEXT NOT NULL` | Дата создания |
| `updated_at` | `TEXT NOT NULL` | Дата изменения |

### `reviews` — отзывы гостей

| Поле | Тип | Описание |
|------|-----|----------|
| `id` | `INTEGER PRIMARY KEY` | Идентификатор |
| `author_name` | `TEXT NOT NULL` | Имя автора |
| `text` | `TEXT NOT NULL` | Текст отзыва без кавычек-ёлочек (их добавляет шаблон) |
| `rating` | `INTEGER NOT NULL CHECK (rating BETWEEN 1 AND 5)` | Оценка от 1 до 5 |
| `photo_path` | `TEXT NOT NULL` | Путь к фото без ведущего `/` |
| `photo_alt` | `TEXT NOT NULL` | Атрибут `alt` фото |
| `photo_width` | `INTEGER NOT NULL` | Ширина фото в пикселях |
| `photo_height` | `INTEGER NOT NULL` | Высота фото в пикселях |
| `sort_order` | `INTEGER NOT NULL` | Порядок вывода |
| `is_published` | `INTEGER NOT NULL DEFAULT 1` | Показывать на сайте (`0`/`1`) |
| `created_at` | `TEXT NOT NULL` | Дата создания |
| `updated_at` | `TEXT NOT NULL` | Дата изменения |

### `orders` — заявки «Отложить к визиту»

Индекс: `idx_orders_pickup (pickup_at)`.

| Поле | Тип | Описание |
|------|-----|----------|
| `id` | `INTEGER PRIMARY KEY` | Идентификатор |
| `product_id` | `INTEGER REFERENCES products (id) ON DELETE SET NULL` | Ссылка на товар |
| `item_title` | `TEXT NOT NULL` | Снимок названия и варианта на момент заказа |
| `item_price` | `INTEGER NOT NULL` | Снимок цены на момент заказа |
| `category` | `TEXT NOT NULL` | `drinks`, `beans` или `merch` |
| `pickup_at` | `TEXT NOT NULL` | Время получения в ISO 8601 с поясом (`+03:00`) |
| `note` | `TEXT NOT NULL DEFAULT ''` | Помол или пожелание |
| `name` | `TEXT NOT NULL` | Имя гостя |
| `phone` | `TEXT NOT NULL` | Телефон гостя |
| `status` | `TEXT NOT NULL DEFAULT 'new'` | `new`, `confirmed`, `done`, `cancelled` |
| `created_at` | `TEXT NOT NULL` | Дата создания |
| `updated_at` | `TEXT NOT NULL` | Дата изменения |

### `order_comments` — внутренние комментарии к заказам

Миграция `005-order-comments.sql`. Индекс: `idx_order_comments_order (order_id, created_at)`.
Комментарии видны только в админке, гостю не показываются.

| Поле | Тип | Описание |
|------|-----|----------|
| `id` | `INTEGER PRIMARY KEY` | Идентификатор |
| `order_id` | `INTEGER NOT NULL REFERENCES orders (id) ON DELETE CASCADE` | Заказ |
| `admin_id` | `INTEGER REFERENCES admins (id) ON DELETE SET NULL` | Автор-администратор |
| `author_login` | `TEXT NOT NULL` | Логин автора на момент записи |
| `body` | `TEXT NOT NULL` | Текст комментария (1–1000 символов) |
| `created_at` | `TEXT NOT NULL` | Время по Москве |

### `questions` — вопросы бариста

| Поле | Тип | Описание |
|------|-----|----------|
| `id` | `INTEGER PRIMARY KEY` | Идентификатор |
| `name` | `TEXT NOT NULL` | Имя гостя |
| `contact` | `TEXT NOT NULL` | Почта или Telegram |
| `message` | `TEXT NOT NULL` | Текст вопроса |
| `status` | `TEXT NOT NULL DEFAULT 'new'` | `new` или `answered` |
| `created_at` | `TEXT NOT NULL` | Дата создания |
| `updated_at` | `TEXT NOT NULL` | Дата изменения |

### `subscribers` — подписчики на промокод

Уникальный индекс: `idx_subscribers_unsubscribe_token (unsubscribe_token)`.

| Поле | Тип | Описание |
|------|-----|----------|
| `id` | `INTEGER PRIMARY KEY` | Идентификатор |
| `email` | `TEXT NOT NULL UNIQUE COLLATE NOCASE` | Электронная почта |
| `unsubscribe_token` | `TEXT UNIQUE` | Секретный 32-символьный hex-токен для ссылки отписки |
| `unsubscribed_at` | `TEXT` | Дата отписки по Москве (`NULL` — подписчик активен) |
| `created_at` | `TEXT NOT NULL` | Дата подписки |

### `schema_migrations` — применённые миграции схемы

| Поле | Тип | Описание |
|------|-----|----------|
| `name` | `TEXT PRIMARY KEY` | Имя файла миграции (`001-content-blocks.sql`) |
| `applied_at` | `TEXT NOT NULL` | Время применения по Москве (`YYYY-MM-DD HH:MM:SS`) |

### `content_blocks` — переопределения статических текстов лендинга

Хранит только изменённые администратором тексты из реестра `server/config/content-blocks.php`.
Если строка для ключа отсутствует, на сайте выводится значение `default` из реестра; при возврате
к исходному тексту строка удаляется.

| Поле | Тип | Описание |
|------|-----|----------|
| `content_key` | `TEXT PRIMARY KEY` | Ключ блока из реестра (`hero.title`, `story.cta` и т. д.) |
| `value` | `TEXT NOT NULL` | Простой текст (переносы только `\n`, без `\r`) |
| `updated_at` | `TEXT NOT NULL` | Время последнего изменения по Москве |

### `mail_settings` — настройки SMTP и уведомлений

Хранит ровно одну запись (`id = 1`). Миграция `002-mail-settings.sql`.

| Поле | Тип | Описание |
|------|-----|----------|
| `id` | `INTEGER PRIMARY KEY CHECK (id = 1)` | Фиксированный идентификатор `1` |
| `is_enabled` | `INTEGER NOT NULL DEFAULT 0` | Включена ли отправка уведомлений (`0`/`1`) |
| `host` | `TEXT NOT NULL DEFAULT ''` | Хост SMTP-сервера |
| `port` | `INTEGER NOT NULL DEFAULT 465` | Порт SMTP (`1`–`65535`) |
| `encryption` | `TEXT NOT NULL DEFAULT 'ssl'` | `ssl`, `tls` или `none` |
| `username` | `TEXT NOT NULL DEFAULT ''` | Логин SMTP |
| `password_encrypted` | `TEXT NOT NULL DEFAULT ''` | Зашифрованный пароль (`base64(nonce . ciphertext)`), пусто если пароля нет |
| `from_email` | `TEXT NOT NULL DEFAULT ''` | Email отправителя |
| `from_name` | `TEXT NOT NULL DEFAULT 'Альта-Кофе'` | Имя отправителя |
| `recipients` | `TEXT NOT NULL DEFAULT ''` | Адреса получателей уведомлений через `\n` (до 5) |
| `notify_orders` | `INTEGER NOT NULL DEFAULT 1` | Уведомлять о новых заказах (`0`/`1`) |
| `notify_questions` | `INTEGER NOT NULL DEFAULT 1` | Уведомлять о новых вопросах (`0`/`1`) |
| `updated_at` | `TEXT NOT NULL` | Дата последнего изменения |

### `mail_log` — журнал уведомлений и тестовых писем

Индекс: `idx_mail_log_created (created_at)`. Хранит последние 200 записей. Миграция `002-mail-settings.sql`.

| Поле | Тип | Описание |
|------|-----|----------|
| `id` | `INTEGER PRIMARY KEY` | Идентификатор |
| `kind` | `TEXT NOT NULL` | Тип: `order`, `question` или `test` |
| `recipients` | `TEXT NOT NULL` | Список получателей через запятую |
| `subject` | `TEXT NOT NULL` | Тема письма |
| `status` | `TEXT NOT NULL` | `sent` или `failed` |
| `error` | `TEXT NOT NULL DEFAULT ''` | Очищенный текст ошибки (без пароля) |
| `created_at` | `TEXT NOT NULL` | Время попытки отправки |

### `mail_templates` — шаблоны писем для рассылок

Миграция `003-newsletters.sql`. Содержит 3 системных шаблона (`is_system = 1`) и пользовательские шаблоны.

| Поле | Тип | Описание |
|------|-----|----------|
| `id` | `INTEGER PRIMARY KEY` | Идентификатор |
| `name` | `TEXT NOT NULL` | Название в админке |
| `style` | `TEXT NOT NULL` | `sale`, `promo`, `news` или `plain` |
| `is_system` | `INTEGER NOT NULL DEFAULT 0` | Системный шаблон (`1` — нельзя удалить) |
| `subject` | `TEXT NOT NULL` | Тема письма |
| `preheader` | `TEXT NOT NULL DEFAULT ''` | Строка превью в почтовом клиенте |
| `badge` | `TEXT NOT NULL DEFAULT ''` | Метка над заголовком |
| `heading` | `TEXT NOT NULL` | Заголовок письма |
| `body` | `TEXT NOT NULL` | Простой текст (абзацы через `\n\n`) |
| `button_text` | `TEXT NOT NULL DEFAULT ''` | Текст кнопки-ссылки |
| `button_url` | `TEXT NOT NULL DEFAULT ''` | Относительный (`/…`) или `https://` URL кнопки |
| `created_at` | `TEXT NOT NULL` | Дата создания |
| `updated_at` | `TEXT NOT NULL` | Дата изменения |

### `campaigns` — рассылки подписчикам

Миграция `003-newsletters.sql`. При создании копирует поля шаблона и редактируется независимо.

| Поле | Тип | Описание |
|------|-----|----------|
| `id` | `INTEGER PRIMARY KEY` | Идентификатор |
| `template_id` | `INTEGER REFERENCES mail_templates (id) ON DELETE SET NULL` | Исходный шаблон |
| `name` | `TEXT NOT NULL` | Название рассылки |
| `style` | `TEXT NOT NULL` | `sale`, `promo`, `news` или `plain` |
| `subject` | `TEXT NOT NULL` | Тема письма |
| `preheader` | `TEXT NOT NULL DEFAULT ''` | Прехедер |
| `badge` | `TEXT NOT NULL DEFAULT ''` | Метка над заголовком |
| `heading` | `TEXT NOT NULL` | Заголовок |
| `body` | `TEXT NOT NULL` | Текст письма |
| `button_text` | `TEXT NOT NULL DEFAULT ''` | Текст кнопки |
| `button_url` | `TEXT NOT NULL DEFAULT ''` | URL кнопки |
| `status` | `TEXT NOT NULL DEFAULT 'draft'` | `draft`, `sending` или `sent` |
| `recipients_total` | `INTEGER NOT NULL DEFAULT 0` | Число получателей в снимке запуска |
| `sent_count` | `INTEGER NOT NULL DEFAULT 0` | Число успешно отправленных писем |
| `failed_count` | `INTEGER NOT NULL DEFAULT 0` | Число ошибок доставки |
| `batch_locked_until` | `TEXT` | Блокировка порции от параллельных вкладок (UTC/Москва) |
| `created_at` | `TEXT NOT NULL` | Дата создания |
| `updated_at` | `TEXT NOT NULL` | Дата изменения |
| `started_at` | `TEXT` | Время запуска отправки |
| `finished_at` | `TEXT` | Время завершения отправки |

### `campaign_recipients` — получатели конкретной рассылки

Уникальный ключ `(campaign_id, email)`, индекс `idx_campaign_recipients_status (campaign_id, status)`. Миграция `003-newsletters.sql`.

| Поле | Тип | Описание |
|------|-----|----------|
| `id` | `INTEGER PRIMARY KEY` | Идентификатор |
| `campaign_id` | `INTEGER NOT NULL REFERENCES campaigns (id) ON DELETE CASCADE` | Ссылка на рассылку |
| `subscriber_id` | `INTEGER REFERENCES subscribers (id) ON DELETE SET NULL` | Ссылка на подписчика |
| `email` | `TEXT NOT NULL` | Снимок адреса получателя |
| `status` | `TEXT NOT NULL DEFAULT 'pending'` | `pending`, `sent`, `failed` или `skipped` |
| `error` | `TEXT NOT NULL DEFAULT ''` | Очищенный текст ошибки |
| `sent_at` | `TEXT` | Время отправки письма |

## Миграции схемы

- Изменение схемы — новый файл миграции в `server/database/migrations/` (`NNN-описание.sql`) +
  синхронная правка `server/database/schema.sql`, применение к существующей БД — `server/bin/migrate.php`.
- `migrate.php` создаёт `schema_migrations`, если её ещё нет, применяет по порядку имён все
  неприменённые `.sql` файлы (каждый в отдельной транзакции) и записывает их имена в таблицу.
  Повторный запуск при отсутствии новых файлов выводит «Нет новых миграций.» и ничего не меняет.
- `init-db.php` при создании свежей БД применяет актуальный `schema.sql`, заливает сид и сразу
  отмечает все существующие файлы из `server/database/migrations/` как применённые.
- На рабочей БД нельзя запускать `init-db.php --reset`: пересоздание удаляет заказы, товары и
  учётные записи администраторов.
