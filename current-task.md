# Текущая задача: почта — SMTP, уведомления, шаблоны писем и рассылки подписчикам

Исполнитель: агент Neon. Здесь уже приняты все решения: не пересматривай их. Если что-то
не описано или противоречит документации — **остановись и спроси пользователя**
(см. «Стоп-условия»).

## Цель

1. **Настройки SMTP.** В админке раздел «Почта»: сервер, порт, шифрование, логин, пароль,
   отправитель, получатели уведомлений. Кнопка «Отправить тестовое письмо» сразу показывает,
   работают ли настройки.
2. **Уведомления.** О новом **заказе** и новом **вопросе** с лендинга на адреса получателей уходит
   письмо. Ошибка почты никогда не мешает гостю: заявка сохраняется, гость видит обычный успех.
3. **Шаблоны писем.** Три готовых шаблона — «Акция», «Промо», «Новости» — и возможность создать
   свой. У шаблона есть предпросмотр и тестовая отправка.
4. **Рассылки подписчикам.** Рассылка создаётся из шаблона, редактируется, проверяется тестовой
   отправкой и уходит всем активным подписчикам порциями с видимым прогрессом. В каждом письме
   есть ссылка «Отписаться», которая работает.

## Перед началом

1. Прочитай [AGENTS.md](AGENTS.md) целиком и спеки: [php.md](docs/specs/php.md) (в том числе
   «Данные из форм»), [html.md](docs/specs/html.md), [css.md](docs/specs/css.md),
   [css-component-vars.md](docs/specs/css-component-vars.md), [js.md](docs/specs/js.md),
   [dod-global.md](docs/product/dod-global.md), [change-policy.md](docs/ai-rules/change-policy.md),
   [database-schema.md](docs/app/database-schema.md), [server.md](docs/modules/server.md),
   [product.md](docs/product/product.md) (тон: на «ты», информационный стиль).
2. Изучи текущий код:
   - [form-controller.php](server/app/controllers/form-controller.php) (`handleOrderForm()`,
     `handleQuestionForm()`, `handleSubscribeForm()`, `respondFormSuccess()`), модели заказов,
     вопросов и подписчиков;
   - [settings-controller.php](server/app/controllers/admin/settings-controller.php),
     [settings-validator.php](server/app/validators/settings-validator.php),
     `server/templates/admin/settings.tpl` — образец страницы с формой;
   - [subscriber-controller.php](server/app/controllers/admin/subscriber-controller.php) и шаблон
     списка подписчиков, [dashboard-controller.php](server/app/controllers/admin/dashboard-controller.php)
     (`getAdminDashboardStats()`);
   - [migrate.php](server/bin/migrate.php), `server/database/migrations/`, [init-db.php](server/bin/init-db.php),
     [schema.sql](server/database/schema.sql);
   - [app.php](server/app/core/app.php) (проверка CSRF и доступа), [view.php](server/app/core/view.php)
     (`getAdminNavigationItems()`), [routes.php](server/config/routes.php),
     [config/app.php](server/config/app.php) (`site_url`, `log_path`);
   - [admin-confirm.js](assets/js/modules/admin-confirm.js), [admin.js](assets/js/admin.js).
3. Выполни `git status`. Если рабочее дерево не чистое — спроси пользователя.
   Работай в ветке `admin-dev-branch`.
4. Консольные скрипты PHP — только PHP из OSPanel: `/c/OSPanel-6.5.1/modules/PHP-8.3/php.exe`
   (`php` в PATH собран без `pdo_sqlite`). В PHP 8.3 из OSPanel включены `openssl`, `sodium`,
   `mbstring`, `intl`.
5. [deploy.md](deploy.md) **не трогать**: всё, что касается публикации почты и рассылок, туда
   уже внесено. Сверь только, что имена файлов, папок, маршрутов и миграций совпадают с описанными
   там, и сообщи о расхождениях в отчёте.

---

## Принятые решения (не пересматривать)

| Вопрос | Решение |
|--------|---------|
| Библиотека отправки | **PHPMailer v7.5.0**, разрешён пользователем. Подключается **без Composer**: файлы `src/` и `LICENSE` релиза лежат в `server/vendor/phpmailer/`, загрузка через `require_once`. Это единственная сторонняя библиотека проекта |
| Шифрование соединения | `ssl` (SMTPS, обычно 465), `tls` (STARTTLS, обычно 587), `none` (без шифрования — только локальная проверка). Сертификат проверяется всегда |
| Хранение пароля SMTP | В БД зашифрованным (`sodium_crypto_secretbox`), ключ — `server/storage/mail-secret.key`. В форму, логи и журнал пароль не выводится |
| Формат писем | Уведомления (заказ, вопрос, тест настроек) — простой текст. Рассылки — HTML по общему макету + автоматическая текстовая версия (`AltBody`) |
| Шаблон и рассылка | Разные сущности. Рассылка при создании **копирует** поля шаблона и дальше живёт сама: правка шаблона не меняет созданные и отправленные рассылки |
| Содержимое писем рассылки | Только простой текст в полях (абзацы, переносы строк) и одна кнопка-ссылка. HTML, произвольные ссылки и картинки в первой версии не поддерживаем |
| Отправка рассылки | Порциями по 20 писем (`campaign_batch_size`), каждая порция — отдельный POST-запрос, страница прогресса шлёт их сама. Без cron и очередей. Закрыл вкладку — «Продолжить отправку» |
| Получатели рассылки | Только активные подписчики (не отписавшиеся). Каждое письмо — одному адресату (`To`), без `Bcc` |
| Отписка | Обязательна в каждом письме рассылки: ссылка в подвале + заголовки `List-Unsubscribe` и `List-Unsubscribe-Post` (отписка в один клик из почтового клиента) |
| Повторная подписка | Если отписавшийся снова подписался на лендинге — он снова активен |
| Ссылки в письмах | Только от `site_url` из `server/config/app.php`, не от `HTTP_HOST` |
| Уведомления о подписках | Не отправляем |

---

## Часть 1. PHPMailer и настройки SMTP

### Подключение библиотеки

1. Скачать релиз `v7.5.0` с GitHub (`https://github.com/PHPMailer/PHPMailer/archive/refs/tags/v7.5.0.zip`)
   во временную папку вне проекта. Скопировать в `server/vendor/phpmailer/` **только** `src/`
   (все файлы) и `LICENSE`. Добавить `server/vendor/phpmailer/VERSION` с текстом `7.5.0`.
   Сравнить контрольную сумму архива нечем, поэтому скачивать только по этой ссылке с github.com.
2. `server/app/services/mailer-service.php` подключает `Exception.php`, `PHPMailer.php`, `SMTP.php`
   через `require_once` и создаёт настроенный объект: `createMailer(array $settings, string $password): PHPMailer`.
   - `new PHPMailer(true)` (исключения), `isSMTP()`, `CharSet = PHPMailer::CHARSET_UTF8`,
     `Encoding = PHPMailer::ENCODING_BASE64`, `Timeout = 10`, `Hostname` и `Helo` — хост из `site_url`.
   - `ssl` → `SMTPSecure = PHPMailer::ENCRYPTION_SMTPS`; `tls` → `ENCRYPTION_STARTTLS`;
     `none` → `SMTPSecure = ''` и `SMTPAutoTLS = false`.
   - `SMTPAuth = true`, если логин не пустой.
   - `SMTPOptions` не задавать (проверка сертификата остаётся включённой по умолчанию).
   - `setFrom(from_email, from_name)`, `XMailer = ' '` (не раскрывать библиотеку и версию).
   - `SMTPDebug` — выключен всегда.
3. Обновить документацию стека: в [AGENTS.md](AGENTS.md) (таблица «Стек» и выжимка PHP) и
   [php.md](docs/specs/php.md) добавить: «Единственная внешняя библиотека — PHPMailer
   (`server/vendor/phpmailer/`, без Composer), только в `mailer-service.php`». В
   [html.md](docs/specs/html.md) и [css.md](docs/specs/css.md) — исключение: шаблоны писем
   `server/templates/emails/` используют табличную вёрстку и inline-стили, потому что почтовые
   клиенты не поддерживают внешние стили и CSS-переменные.

### Миграция `server/database/migrations/002-mail-settings.sql`

```sql
CREATE TABLE IF NOT EXISTS mail_settings (
    id                 INTEGER PRIMARY KEY CHECK (id = 1),
    is_enabled         INTEGER NOT NULL DEFAULT 0 CHECK (is_enabled IN (0, 1)),
    host               TEXT    NOT NULL DEFAULT '',
    port               INTEGER NOT NULL DEFAULT 465,
    encryption         TEXT    NOT NULL DEFAULT 'ssl' CHECK (encryption IN ('ssl', 'tls', 'none')),
    username           TEXT    NOT NULL DEFAULT '',
    password_encrypted TEXT    NOT NULL DEFAULT '',  -- base64(nonce . ciphertext), '' — пароля нет
    from_email         TEXT    NOT NULL DEFAULT '',
    from_name          TEXT    NOT NULL DEFAULT 'Альта-Кофе',
    recipients         TEXT    NOT NULL DEFAULT '',  -- получатели уведомлений, через \n
    notify_orders      INTEGER NOT NULL DEFAULT 1 CHECK (notify_orders IN (0, 1)),
    notify_questions   INTEGER NOT NULL DEFAULT 1 CHECK (notify_questions IN (0, 1)),
    updated_at         TEXT    NOT NULL
);

INSERT OR IGNORE INTO mail_settings (id, updated_at) VALUES (1, '1970-01-01 00:00:00');

CREATE TABLE IF NOT EXISTS mail_log (
    id         INTEGER PRIMARY KEY,
    kind       TEXT NOT NULL CHECK (kind IN ('order', 'question', 'test')),
    recipients TEXT NOT NULL,
    subject    TEXT NOT NULL,
    status     TEXT NOT NULL CHECK (status IN ('sent', 'failed')),
    error      TEXT NOT NULL DEFAULT '',
    created_at TEXT NOT NULL
);
CREATE INDEX IF NOT EXISTS idx_mail_log_created ON mail_log (created_at);
```

Тестовые отправки шаблонов и рассылок тоже пишутся в `mail_log` с `kind = 'test'`. Письма
рассылки в `mail_log` **не** пишутся — их статус хранится в `campaign_recipients`.

Модели: `mail-settings-model.php` (`getMailSettings()`, `updateMailSettings()`),
`mail-log-model.php` (`addMailLogEntry()` — после вставки оставляет последние 200 строк,
`getRecentMailLogEntries(int $limit)`).

### Ключ шифрования (`server/app/services/mail-secret-service.php`)

- `server/storage/mail-secret.key` — 32 байта `random_bytes(SODIUM_CRYPTO_SECRETBOX_KEYBYTES)` в
  base64. Создаётся автоматически при первом сохранении пароля, если его нет.
- `encryptMailPassword(string $plain): string`, `decryptMailPassword(string $encrypted): ?string`.
  Ключа нет или расшифровка не удалась — `null`: на странице «Почта» сообщение «Пароль не удаётся
  прочитать — введите его заново», отправка не выполняется, ошибка — в журнал.
- Проверь, что `server/storage/` в `.gitignore` и что `/server/storage/mail-secret.key` по HTTP → 403.

### Страница «Почта» — `/admin/mail`

| Метод | Путь | Обработчик |
|-------|------|------------|
| GET | `/admin/mail` | `showAdminMailSettings` |
| POST | `/admin/mail` | `updateAdminMailSettings` |
| POST | `/admin/mail/test` | `sendAdminTestMail` |

Контроллер `server/app/controllers/admin/mail-controller.php`, шаблон `server/templates/admin/mail.tpl`.
Обычные POST-формы с CSRF и PRG.

Форма (группы `<fieldset>`):
1. **Уведомления:** «Отправлять письма» (`is_enabled`), «О новых заказах», «О новых вопросах».
2. **Сервер:** хост, порт, шифрование (`<select>`: «SSL (обычно порт 465)», «STARTTLS (обычно порт
   587)», «Без шифрования — только для локальной проверки»), логин, пароль.
3. **Письма:** адрес и имя отправителя (используются и для рассылок), получатели уведомлений
   (`<textarea>`, по одному адресу на строку).

Пароль: `type="password"`, `autocomplete="new-password"`, всегда пустой при выводе; подпись
«Пароль сохранён. Оставьте поле пустым, чтобы не менять» или «Пароль не задан»; чекбокс
«Удалить сохранённый пароль». Подсказка: «Яндекс, Mail.ru и Gmail требуют отдельный пароль
приложения, а не пароль от почты».

Валидатор `mail-settings-validator.php` — формат всегда, обязательность при `is_enabled = 1`:

| Поле | Правило |
|------|---------|
| `host` | обязательно при включении; до 255; `^[A-Za-z0-9.-]+$` |
| `port` | целое 1–65535 |
| `encryption` | `ssl` \| `tls` \| `none` |
| `username`, `password` | до 255, без `\r` и `\n`; при непустом логине пароль должен быть (новый или сохранённый) |
| `from_email` | обязательно при включении; `PHPMailer::validateAddress()`, до 254 |
| `from_name` | до 100, без `\r` и `\n` |
| `recipients` | обязательно при включении; 1–5 строк, каждая — корректный email; дубликаты убрать |

Ниже формы — журнал: последние 20 записей `mail_log` (дата, тип «Заказ» / «Вопрос» / «Тест»,
получатели, тема, «Отправлено» / «Ошибка», текст ошибки). Пусто — «Писем ещё не было».

Навигация админки: «Почта» → `/admin/mail` (после «Настроек»).

---

## Часть 2. Тест настроек и уведомления

### Отправка (`server/app/services/notification-service.php`)

Функции: `sendSettingsTestMail(): array` (результат для flash), `notifyAboutNewOrder(int $orderId): void`,
`notifyAboutNewQuestion(int $questionId): void`.

Порядок в функциях уведомлений:
1. Прочитать `mail_settings`. `is_enabled = 0` или выключен нужный тип — выйти молча, без записи в журнал.
2. Прочитать заявку из БД по id (сохранённые данные, не `$_POST`).
3. `createMailer()`, `addAddress()` для каждого получателя, тема, текст (`isHTML(false)`), `send()`.
4. Результат — в `mail_log`; ошибка — ещё и `error_log()` в `app.log`. Текст ошибки — сообщение
   исключения PHPMailer, без пароля.
5. Любое исключение ловится внутри функции, наружу ничего не выбрасывается.

Подключение в [form-controller.php](server/app/controllers/form-controller.php): сразу после
успешного `createOrder()` / `createQuestion()` и **до** `respondFormSuccess()` —
`register_shutdown_function('notifyAboutNewOrder', $orderId)` (аналогично для вопроса).
`sendJson()` и `redirect()` завершают скрипт через `exit`, письмо уходит в функции завершения.
В начале функций уведомлений: если есть `fastcgi_finish_request()` — вызвать её (на хостинге с
PHP-FPM гость не ждёт письма); `ignore_user_abort(true)`.

### Тексты уведомлений

**Заказ.** Тема `Новый заказ №{id}: {item_title} к {HH:MM} {d.m.Y}`.

```
Новый заказ №{id}

Позиция: {item_title}, {цена ₽} ({категория})
Получение: {d.m.Y} в {HH:MM}
Имя: {name}
Телефон: {phone}
Комментарий: {note или «—»}

Заказы на этот день: {site_url}/admin/orders?date={Y-m-d}
```

**Вопрос.** Тема `Новый вопрос от {name}`. Если `contact` — корректный email, он же в `addReplyTo()`.

```
Новый вопрос №{id}

Имя: {name}
Контакт: {contact}

{message}

Все вопросы: {site_url}/admin/questions
```

**Тест настроек** (`POST /admin/mail/test`). Тема `Проверка почты — Альта-Кофе`, текст «Это
тестовое письмо из админки Альта-Кофе. Если ты его видишь, настройки SMTP работают. Отправлено:
{d.m.Y H:i}». Отправляется по **сохранённым** настройкам на получателей уведомлений, даже если
«Отправлять письма» выключено. Не заполнены сервер, отправитель или получатели — flash «Сначала
заполни и сохрани настройки».

---

## Часть 3. Шаблоны писем

### Миграция `server/database/migrations/003-newsletters.sql`

```sql
CREATE TABLE IF NOT EXISTS mail_templates (
    id           INTEGER PRIMARY KEY,
    name         TEXT    NOT NULL,                -- 'Акция' — видно только в админке
    style        TEXT    NOT NULL CHECK (style IN ('sale', 'promo', 'news', 'plain')),
    is_system    INTEGER NOT NULL DEFAULT 0 CHECK (is_system IN (0, 1)),
    subject      TEXT    NOT NULL,
    preheader    TEXT    NOT NULL DEFAULT '',     -- строка-превью в списке писем
    badge        TEXT    NOT NULL DEFAULT '',     -- метка над заголовком: 'Акция'
    heading      TEXT    NOT NULL,
    body         TEXT    NOT NULL,                -- простой текст, абзацы через пустую строку
    button_text  TEXT    NOT NULL DEFAULT '',
    button_url   TEXT    NOT NULL DEFAULT '',
    created_at   TEXT    NOT NULL,
    updated_at   TEXT    NOT NULL
);

CREATE TABLE IF NOT EXISTS campaigns (
    id                 INTEGER PRIMARY KEY,
    template_id        INTEGER REFERENCES mail_templates (id) ON DELETE SET NULL,
    name               TEXT    NOT NULL,
    style              TEXT    NOT NULL CHECK (style IN ('sale', 'promo', 'news', 'plain')),
    subject            TEXT    NOT NULL,
    preheader          TEXT    NOT NULL DEFAULT '',
    badge              TEXT    NOT NULL DEFAULT '',
    heading            TEXT    NOT NULL,
    body               TEXT    NOT NULL,
    button_text        TEXT    NOT NULL DEFAULT '',
    button_url         TEXT    NOT NULL DEFAULT '',
    status             TEXT    NOT NULL DEFAULT 'draft' CHECK (status IN ('draft', 'sending', 'sent')),
    recipients_total   INTEGER NOT NULL DEFAULT 0,
    sent_count         INTEGER NOT NULL DEFAULT 0,
    failed_count       INTEGER NOT NULL DEFAULT 0,
    batch_locked_until TEXT,                      -- защита от отправки из двух вкладок
    created_at         TEXT    NOT NULL,
    updated_at         TEXT    NOT NULL,
    started_at         TEXT,
    finished_at        TEXT
);

CREATE TABLE IF NOT EXISTS campaign_recipients (
    id            INTEGER PRIMARY KEY,
    campaign_id   INTEGER NOT NULL REFERENCES campaigns (id) ON DELETE CASCADE,
    subscriber_id INTEGER REFERENCES subscribers (id) ON DELETE SET NULL,
    email         TEXT    NOT NULL,
    status        TEXT    NOT NULL DEFAULT 'pending' CHECK (status IN ('pending', 'sent', 'failed', 'skipped')),
    error         TEXT    NOT NULL DEFAULT '',
    sent_at       TEXT,
    UNIQUE (campaign_id, email)
);
CREATE INDEX IF NOT EXISTS idx_campaign_recipients_status ON campaign_recipients (campaign_id, status);

ALTER TABLE subscribers ADD COLUMN unsubscribe_token TEXT;
ALTER TABLE subscribers ADD COLUMN unsubscribed_at TEXT;
UPDATE subscribers SET unsubscribe_token = lower(hex(randomblob(16))) WHERE unsubscribe_token IS NULL;
CREATE UNIQUE INDEX IF NOT EXISTS idx_subscribers_unsubscribe_token ON subscribers (unsubscribe_token);
```

+ `INSERT` трёх системных шаблонов (ниже), `is_system = 1`. Время `created_at`/`updated_at` в
миграции — фиксированная строка (SQL не знает часового пояса Москвы).

- `ALTER TABLE` нельзя повторить: эта миграция выполняется ровно один раз через
  `schema_migrations`, поэтому `IF NOT EXISTS` для колонок не нужен. В `schema.sql` эти колонки
  и таблицы прописать сразу в `CREATE TABLE`.
- Новые подписчики получают `unsubscribe_token = bin2hex(random_bytes(16))` в
  `createSubscriberIfNotExists()`. Повторная подписка отписавшегося: `unsubscribed_at = NULL`,
  токен прежний. Сообщение гостю не меняется.
- `countSubscribers()` (сводка и live-сводка) теперь считает **только активных**
  (`unsubscribed_at IS NULL`). Подпись на сводке — «Подписчики» без изменений.

### Системные шаблоны (содержимое для `INSERT`)

Тексты — на «ты», информационный стиль. Квадратные скобки `[…]` — места, которые администратор
обязан заменить: рассылку с `[` или `]` в теме, заголовке или тексте **запустить нельзя**
(шаблон сохранить можно).

| Поле | «Акция» (`sale`) | «Промо» (`promo`) | «Новости» (`news`) |
|------|------------------|-------------------|--------------------|
| subject | `[Название акции] в Альта-Кофе` | `Скидка {discount_percent}% на первый кофе — промокод внутри` | `[Тема новости] — новости Альта-Кофе` |
| preheader | `[Коротко: что, на сколько дешевле, до какого числа]` | `Назови промокод бариста у стойки` | `[Одна фраза о главном]` |
| badge | `Акция` | `Промокод` | `Новости` |
| heading | `[Что и на сколько дешевле]` | `Первый кофе со скидкой {discount_percent}%` | `[Заголовок новости]` |
| body | `[Условия: на что скидка, размер, сроки].`↵↵`Ждём тебя на {address}, ежедневно {opening_hours}.` | `Назови бариста промокод {promo_code} — скидка {discount_percent}% на первую чашку.`↵↵`Ждём тебя на {address}, ежедневно {opening_hours}.` | `[Что нового: лот, напиток или изменение графика — коротко и с фактами].`↵↵`Заходи на {address}, мы работаем ежедневно {opening_hours}.` |
| button_text | `Выбрать кофе` | `Как нас найти` | `Открыть сайт` |
| button_url | `/#hits` | `/#contacts` | `/` |

↵↵ — пустая строка между абзацами (`\n\n`).

### Подстановки

В `subject`, `preheader`, `badge`, `heading`, `body`, `button_text` разрешены только:

| Подстановка | Значение |
|-------------|----------|
| `{promo_code}` | `site_settings.promo_code` |
| `{discount_percent}` | `site_settings.subscribe_discount_percent` |
| `{address}` | `site_settings.address_street` |
| `{opening_hours}` | `с {opens_at} до {closes_at}` |
| `{site_url}` | `site_url` из конфига |

Значения берутся **в момент отправки** (и предпросмотра). Любая другая конструкция в фигурных
скобках — ошибка валидации «Неизвестная подстановка {…}».

### Поля и проверки (общие для шаблона и рассылки)

Валидатор `mail-template-validator.php` (используется и для рассылок):

| Поле | Правило |
|------|---------|
| `name` | 1–80 |
| `style` | `sale` \| `promo` \| `news` \| `plain` |
| `subject` | 1–150, без переносов строк |
| `preheader` | 0–150, без переносов строк |
| `badge` | 0–30, без переносов строк |
| `heading` | 1–120, без переносов строк |
| `body` | 1–3000, `postText()` |
| `button_text` / `button_url` | оба пустые или оба заполнены; текст 1–40; ссылка начинается с `/` (относительная, от `site_url`) или с `https://`, до 500, без пробелов |
| подстановки | только из таблицы выше |

### Макет письма (`server/templates/emails/`)

- `newsletter.tpl` — HTML-письмо: `<!DOCTYPE html>`, `lang="ru"`, таблицы, ширина 600px по центру,
  inline-стили, шрифт `Arial, Helvetica, sans-serif` (Jost в почте не загружается).
  Структура: скрытый `preheader` → шапка «A Альта-Кофе» текстом (без картинок) → `badge` →
  `heading` → абзацы `body` → кнопка (ссылка-«пуля» из таблицы, если задана) → подвал.
- Подвал: «Ты получил(а) это письмо, потому что подписался(-ась) на скидку на сайте Альта-Кофе.»,
  адрес и часы кофейни из настроек, ссылка «Отписаться от рассылки» на `{unsubscribe_url}`.
- Стили вариантов: цвета задаются в `server/config/email.php` (`'styles' => ['sale' => [...], ...]`:
  фон метки, цвет метки, цвет кнопки, цвет текста кнопки, цвет акцентной полосы). Значения — hex,
  **скопированные из базовых токенов `vars.css`** (почта не понимает CSS-переменные). `plain` —
  без метки и акцентной полосы.
- Вывод текста — только через `e()`. `body`: абзацы по пустой строке → `<p>`, одиночный перевод
  строки → `<br />`. HTML из полей в письмо не попадает.
- `newsletter-text.tpl` — текстовая версия для `AltBody`: заголовок, текст, «{button_text}: {url}»,
  ссылка отписки.
- Рендер — `renderNewsletterEmail(array $content, string $unsubscribeUrl): array` в
  `server/app/services/newsletter-service.php`, возвращает `['subject', 'html', 'text']` с уже
  применёнными подстановками. Используется предпросмотром, тестом и рассылкой — одна функция на всё.

### Раздел «Шаблоны писем»

| Метод | Путь | Что делает |
|-------|------|------------|
| GET | `/admin/mail-templates` | Список: название, стиль, «Системный», дата изменения, действия |
| GET | `/admin/mail-templates/new?style=…` | Форма создания; поля заполнены текстами системного шаблона этого стиля (для `plain` — пустые) |
| POST | `/admin/mail-templates` | Создать |
| GET | `/admin/mail-templates/{id}/edit` | Форма + предпросмотр |
| POST | `/admin/mail-templates/{id}` | Сохранить |
| POST | `/admin/mail-templates/{id}/duplicate` | Копия «{name} (копия)», `is_system = 0` |
| POST | `/admin/mail-templates/{id}/delete` | Удалить — **только** `is_system = 0`, с подтверждением `admin-confirm` |
| GET | `/admin/mail-templates/{id}/preview` | HTML письма для `<iframe>` |
| POST | `/admin/mail-templates/{id}/test` | Тест на получателей уведомлений из «Почты» |

- Системные шаблоны можно редактировать и копировать, но не удалять.
- Предпросмотр: на странице правки `<iframe sandbox src=".../preview" title="Предпросмотр письма">`
  шириной до 640px. Ответ `preview` — с заголовком
  `Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; img-src https: data:`.
  Ссылка отписки в предпросмотре и тесте — `{site_url}/unsubscribe/preview` (страница отписки
  покажет «Ссылка недействительна»).
- Тест: письмо как в рассылке, тема с префиксом `[Тест] `, в `mail_log` с `kind = 'test'`.

---

## Часть 4. Рассылки

### Раздел «Рассылки»

Навигация: «Рассылки» → `/admin/campaigns`. На страницах рассылок и шаблонов — вкладки-ссылки
«Рассылки | Шаблоны писем».

| Метод | Путь | Что делает |
|-------|------|------------|
| GET | `/admin/campaigns` | Список: название, статус («Черновик», «Отправляется», «Отправлена»), отправлено / всего, ошибки, даты |
| GET | `/admin/campaigns/new` | Выбор шаблона (список шаблонов с кнопкой «Создать из шаблона») |
| POST | `/admin/campaigns` | Поле `template_id` → черновик с копией полей шаблона, редирект на правку |
| GET | `/admin/campaigns/{id}/edit` | Форма (только `draft`) + предпросмотр + число активных подписчиков |
| POST | `/admin/campaigns/{id}` | Сохранить (только `draft`) |
| POST | `/admin/campaigns/{id}/delete` | Удалить (только `draft`) |
| GET | `/admin/campaigns/{id}/preview` | HTML письма |
| POST | `/admin/campaigns/{id}/test` | Тест на получателей уведомлений |
| POST | `/admin/campaigns/{id}/start` | Запуск: снимок получателей, статус `sending`, редирект на прогресс |
| GET | `/admin/campaigns/{id}` | Страница прогресса / итогов |
| POST | `/admin/campaigns/{id}/send-batch` | Отправить следующую порцию |

### Запуск (`start`)

Проверки (ошибка → flash, рассылка остаётся черновиком):
- статус `draft`;
- «Почта» заполнена и пароль читается (если нужен);
- в `subject`, `heading`, `body`, `preheader`, `badge`, `button_text` нет `[` и `]`;
- поля проходят валидатор;
- есть хотя бы один активный подписчик.

Подтверждение через `admin-confirm`: «Отправить рассылку «{name}» {N} подписчикам? Отменить
отправку после запуска нельзя».

В одной транзакции: `INSERT INTO campaign_recipients … SELECT` всех активных подписчиков
(`status = 'pending'`), `recipients_total`, `status = 'sending'`, `started_at`.

### Порция (`send-batch`)

1. Статус `sending`, иначе 409.
2. Захват блокировки: `UPDATE campaigns SET batch_locked_until = {сейчас + 120 с} WHERE id = ? AND (batch_locked_until IS NULL OR batch_locked_until < {сейчас})`.
   0 изменённых строк → 409 «Отправка уже идёт в другой вкладке».
3. `session_write_close()` после проверки доступа и CSRF.
4. Взять до `campaign_batch_size` (20, `server/config/app.php`) получателей `pending` по `id`.
   Подписчик отписался после запуска → `skipped`, не отправлять.
5. Один объект PHPMailer на порцию, `SMTPKeepAlive = true`. Для каждого: `clearAddresses()`,
   `clearCustomHeaders()`, `addAddress()`, заголовки
   `List-Unsubscribe: <{unsubscribe_url}>` и `List-Unsubscribe-Post: List-Unsubscribe=One-Click`,
   `Subject`, `Body` (HTML), `AltBody`, `send()`. Успех → `sent`, `sent_at`; исключение → `failed`,
   `error` (без пароля), продолжить со следующим. В конце `smtpClose()`.
6. Пересчитать `sent_count`, `failed_count`. Не осталось `pending` → `status = 'sent'`, `finished_at`.
7. Снять блокировку (`batch_locked_until = NULL`).
8. Ответ: JSON (если `Accept: application/json`) `{ success, data: { sent, failed, skipped, pending, total, status } }`,
   иначе PRG на страницу прогресса.

Если SMTP недоступен (ошибка соединения или авторизации на первом письме) — остановить порцию,
не помечая остальных `failed`, вернуть 503 с текстом ошибки. Страница прогресса показывает
ошибку и кнопку «Продолжить отправку».

### Страница прогресса (`GET /admin/campaigns/{id}`)

- Название, тема, `<progress max="{total}" value="{обработано}">`, счётчики «Отправлено»,
  «Ошибки», «Пропущено», «Осталось», строка состояния `aria-live="polite"`.
- При `sending` — кнопка «Продолжить отправку» (обычная POST-форма на `send-batch`, работает без JS).
- JS-модуль `assets/js/modules/admin-campaign-send.js` (`initAdminCampaignSend()`): если статус
  `sending`, сам отправляет `send-batch` через `fetch` по одной порции, пауза **1 с** между
  порциями (`data-batch-pause`, из `campaign_batch_pause_ms` в конфиге), обновляет прогресс.
  Ошибка сети или 503 — остановиться, показать текст и кнопку. 409 — «Отправка идёт в другой
  вкладке», повторить через 10 с. `beforeunload` во время отправки — предупреждение. Подключение
  в `admin.js`.
- После `sent` — итоги и таблица получателей со статусом `failed` (email, ошибка).

### Отписка (публичная)

| Метод | Путь | Что делает |
|-------|------|------------|
| GET | `/unsubscribe/{token}` | Страница «Отписаться от рассылки Альта-Кофе?» с кнопкой (POST-форма с CSRF) |
| POST | `/unsubscribe/{token}` | Отписка, страница «Готово, ты отписан(а) от рассылки». Повторный POST — тот же результат |

- Роутер ([router.php](server/app/core/router.php)) сейчас понимает только `{id}` (цифры, передаётся
  как `int`). Добавить параметр `{token}`: `(?P<token>[A-Za-z0-9]{1,64})`, передаётся в обработчик
  строкой. Поведение `{id}` не менять.
- Обработчик сам проверяет формат `^[a-f0-9]{32}$`. Для неверного формата (в том числе `preview`
  из предпросмотра) и неизвестного токена — одна и та же страница «Ссылка недействительна» со
  статусом 404 (без подсказок, есть ли такой подписчик).
- **One-click:** почтовые клиенты шлют `POST` с телом `List-Unsubscribe=One-Click` без CSRF-токена.
  В [app.php](server/app/core/app.php) добавить **единственное** исключение из проверки CSRF:
  путь `POST` совпадает с `~\A/unsubscribe/[a-f0-9]{32}\z~`. Токен — секрет, сам по себе он
  защищает от подделки.
- Шаблон `server/templates/pages/unsubscribe.tpl` в стиле страницы 404 (тот же layout, стили
  лендинга), `<meta name="robots" content="noindex, nofollow">`.
- GET страницы ничего не меняет (почтовые сканеры открывают ссылки из писем).

### Подписчики в админке

- Колонка «Статус»: «Активен» / «Отписан {d.m.Y}». Фильтр «Все / Активные / Отписавшиеся».
- CSV-экспорт: добавить колонки статуса и даты отписки.

---

## Локальная проверка через Mailpit

В OSPanel есть модуль **Mailpit** — локальный SMTP-сервер, который ничего не отправляет наружу и
показывает письма в веб-интерфейсе (из меню OSPanel, адрес вида `https://mailpit`). Порт SMTP **25**,
без авторизации и шифрования.

Настройки для проверки: хост — адрес модуля Mailpit в OSPanel, порт 25, «Без шифрования», логин и
пароль пустые. Для рассылки создай 3–5 тестовых подписчиков с адресами `@example.com` через форму
лендинга. Если Mailpit не запущен или адрес не определить — **остановись и попроси пользователя**
включить модуль. Реальные почтовые ящики в проверках не используй.

---

## Документация

1. `docs/integrations/smtp.md` — PHPMailer (версия, где лежит, как обновить: заменить `src/` и
   `VERSION`), настройки и шифрование, хранение пароля и ключа, проверка через Mailpit, типовые
   настройки Яндекса, Mail.ru и Gmail (сервер, порт, шифрование, пароль приложения). Строка в
   реестре «Интеграции» AGENTS.md.
2. `docs/product/logic/notifications.md` — когда и кому уходят уведомления, тексты, поведение при
   ошибке.
3. `docs/product/logic/newsletters.md` — шаблоны (системные и свои), подстановки, правило `[…]`,
   жизненный цикл рассылки, порции, отписка и повторная подписка, кто считается активным.
4. `docs/modules/newsletter.md` — макет письма, рендер, `send-batch` и блокировка, JS прогресса.
5. Строки в реестрах AGENTS.md, [database-schema.md](docs/app/database-schema.md) (все новые
   таблицы и колонки), README (разделы «Почта» и «Рассылки»).

---

## Порядок работы

Пять коммитов в ветке `admin-dev-branch`, перед каждым `php bin/build-assets.php`:

1. `feat(mail): PHPMailer и настройки SMTP` — vendor, `mailer-service.php`, миграция 002, ключ,
   страница «Почта», документация стека.
2. `feat(mail): тест настроек, журнал и уведомления о заказах и вопросах`.
3. `feat(newsletter): шаблоны писем и предпросмотр` — миграция 003, макет, системные шаблоны,
   раздел шаблонов, подписчики с токенами.
4. `feat(newsletter): рассылки с пакетной отправкой` — рассылки, прогресс, JS.
5. `feat(newsletter): отписка и статусы подписчиков` + документация.

После каждого коммита с миграцией — `migrate.php` на локальной БД, данные на месте.

## Готово, когда

**SMTP и уведомления**
1. `migrate.php` применяет 002 и 003, данные на месте, повторный запуск — «Нет новых миграций».
   `init-db.php --reset` на **копии** БД создаёт БД с тремя системными шаблонами.
2. В `server/vendor/phpmailer/` только `src/`, `LICENSE`, `VERSION`; `/server/vendor/...` по HTTP → 403.
3. Пароль: в БД нет открытым текстом; поле на странице пустое с подписью «Пароль сохранён»;
   пустое поле не стирает пароль, чекбокс удаляет. `/server/storage/mail-secret.key` → 403,
   файла нет в `git status`.
4. Тест настроек через Mailpit — письмо пришло, кириллица в теме, имени отправителя и тексте
   читается; в журнале «Отправлено». Неверный порт / выключенный Mailpit — понятная ошибка не
   позже ~15 с, в журнале «Ошибка».
5. Заказ и вопрос с лендинга → письма в Mailpit; ссылка в письме о заказе ведёт на
   `/admin/orders?date=…`; вопрос с email — есть `Reply-To`, с Telegram-ником — нет.
6. Mailpit выключен → заказ и вопрос сохраняются, гость видит успех, ошибка в журнале и `app.log`.
   «Отправлять письма» выключено → писем и записей нет. Подписка писем не вызывает.
7. Имя гостя с переводом строки и `Bcc: x@example.com` не создаёт новых заголовков.

**Шаблоны**
8. Три системных шаблона есть, удалить их нельзя (кнопки нет, прямой POST → 403); свой шаблон
   создаётся, копируется, правится, удаляется.
9. Предпросмотр показывает письмо с подставленными промокодом, скидкой, адресом и часами;
   смена промокода в «Настройках» сразу меняет предпросмотр. `{unknown}` → ошибка валидации.
10. Тест шаблона приходит в Mailpit с темой `[Тест] …`; HTML-версия выглядит как предпросмотр,
    текстовая (`AltBody`) читается; `<script>` в тексте шаблона выводится как текст.

**Рассылки**
11. Рассылка из «Акции» без замены `[…]` не запускается; после замены — запускается с
    подтверждением.
12. 45 тестовых подписчиков (создать скриптом или формой) → три порции (20 + 20 + 5), прогресс
    обновляется, в Mailpit 45 писем, у каждого один получатель в `To`, заголовки
    `List-Unsubscribe` и `List-Unsubscribe-Post` на месте.
13. Закрыть вкладку посреди отправки → в списке «Отправляется», «Продолжить отправку» досылает
    остальным; дублей нет. Вторая вкладка с той же рассылкой получает «Отправка уже идёт в
    другой вкладке».
14. Выключить Mailpit посреди отправки → ошибка и кнопка «Продолжить», получатели остаются
    `pending`; включить — отправка продолжается.
15. Правка шаблона после создания рассылки не меняет рассылку.

**Отписка**
16. Ссылка из письма → страница с кнопкой; GET ничего не меняет; после POST подписчик
    «Отписан», в следующую рассылку не попадает, на сводке счётчик уменьшился.
17. `curl -X POST -d "List-Unsubscribe=One-Click" {site}/unsubscribe/{token}` без CSRF → отписка
    работает; любой другой POST без CSRF по-прежнему 419. Неизвестный токен → «Ссылка
    недействительна».
18. Повторная подписка того же email на лендинге делает его снова активным.

**Общее**
19. Пароль, `AUTH` и base64 логина не встречаются в `app.log`, `mail_log`, `campaign_recipients`
    и на страницах.
20. Консоль чистая, `php bin/build-assets.php` без ошибок, страницы «Почта», «Шаблоны»,
    «Рассылки» и прогресс удобны с 320px, `grep -n innerHTML` по новым модулям пуст.

## Чего не делать

- Не ставить Composer и другие библиотеки, кроме PHPMailer; не класть в `server/vendor/` лишние
  файлы релиза (примеры, тесты, `docs`).
- Не использовать `mail()` и `sendmail`; не включать `SMTPDebug`; не отключать проверку сертификата.
- Не хранить пароль открытым текстом, не выводить его в форму, логи и журналы.
- Не отправлять рассылку через `Bcc` и одним письмом на всех.
- Не делать cron, очереди и фоновые процессы.
- Не давать HTML и произвольные ссылки в полях шаблонов; не вставлять картинки в письма.
- Не показывать гостю ошибки почты и не отменять сохранение заявки из-за почты.
- Не брать адреса для ссылок из `HTTP_HOST`.
- Не делать других исключений из CSRF, кроме one-click отписки.
- Не использовать реальные почтовые ящики в проверках — только Mailpit.
- Не трогать [deploy.md](deploy.md).
- Не править `assets/build/` руками.

## Стоп-условия — спросить пользователя

- Рабочее дерево не чистое перед началом.
- Mailpit не запущен или его адрес не удаётся определить.
- Релиз PHPMailer v7.5.0 не скачивается или не работает на PHP 8.3.
- Нужна ещё какая-то библиотека или расширение PHP.
- Код форм, настроек, подписчиков или миграций заметно отличается от описанного здесь.
- Требование противоречит спеке в `docs/` (кроме исключений, которые эта задача сама вносит:
  PHPMailer и inline-стили в письмах).
- Проверка из «Готово, когда» не проходит по причине вне этой задачи.

## Отчёт

По формату AGENTS.md: план, изменённые файлы, реализация, что проверить вручную (конкретные URL
и действия, включая проверку с настоящим почтовым ящиком, которую делает пользователь),
следующий шаг. Отдельной строкой — какие пункты «Готово, когда» проверены и как.
