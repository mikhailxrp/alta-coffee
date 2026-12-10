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

| Поле | Тип | Описание |
|------|-----|----------|
| `id` | `INTEGER PRIMARY KEY` | Идентификатор |
| `email` | `TEXT NOT NULL UNIQUE COLLATE NOCASE` | Электронная почта |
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
