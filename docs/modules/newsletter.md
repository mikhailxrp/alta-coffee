# Модуль рассылок и шаблонов писем

Описывает техническую реализацию рендера HTML/текстовых писем, пакетной отправки `send-batch`, блокировки от параллельных вкладок и клиентского модуля прогресса.

## Состав файлов

- `server/config/email.php` — палитра макета и стилей (`sale`, `promo`, `news`, `plain`); значения hex скопированы из базовых токенов `assets/css/base/vars.css`.
- `server/templates/emails/newsletter.tpl` — табличный HTML-макет шириной 600 px с inline-стилями и шрифтом `Arial, Helvetica, sans-serif` (исключение из запрета inline-стилей и таблиц для вёрстки).
- `server/templates/emails/newsletter-text.tpl` — текстовая версия письма для `AltBody`.
- `server/app/services/newsletter-service.php` — единая функция `renderNewsletterEmail()`, тестовая отправка `sendNewsletterTestEmail()`, пакетная отправка `sendCampaignBatch()`.
- `server/app/models/mail-template-model.php`, `server/app/models/campaign-model.php` — SQLite-запросы шаблонов, рассылок и получателей.
- `server/app/validators/mail-template-validator.php` — общая валидация полей шаблонов и рассылок.
- `server/app/controllers/admin/mail-template-controller.php`, `server/app/controllers/admin/campaign-controller.php`, `server/app/controllers/unsubscribe-controller.php`.
- `assets/js/modules/admin-campaign-send.js` — автоматическая пошаговая отправка порций на странице прогресса.
- `assets/css/admin/admin-mail-preview.css`, `assets/css/admin/admin-campaign.css` — стили предпросмотра и прогресса.

## Рендер и предпросмотр

- `renderNewsletterEmail(array $content, string $unsubscribeUrl): array` подставляет актуальные настройки из `site_settings`, экранирует весь пользовательский текст через `e()`, разбивает `body` по пустым строкам на `<p>` (одиночные переносы — `<br />`) и возвращает `['subject', 'html', 'text']`.
- Предпросмотр (`/admin/mail-templates/{id}/preview` и `/admin/campaigns/{id}/preview`) отдаёт HTML с заголовком `Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; img-src https: data:` и встраивается в `<iframe sandbox>`.

## Пакетная отправка (`POST /admin/campaigns/{id}/send-batch`)

1. Доступ и CSRF проверяются ядром (`app.php`), затем контроллер вызывает `session_write_close()`, чтобы не блокировать другие вкладки админки во время SMTP-обмена.
2. Проверяется статус `sending` (иначе `409`).
3. Сервис сначала захватывает неблокирующий эксклюзивный `flock` файла
   `server/storage/campaign-{id}.lock` (рядом с настроенной БД), затем атомарную
   блокировку БД (`batch_locked_until = сейчас + 120 с`). Занятый файл или БД дают
   `409` («Отправка уже идёт в другой вкладке»). Файловый замок удерживается до
   завершения всей порции независимо от TTL БД: второй процесс не может начать
   выборку получателей или снять чужую блокировку при медленном SMTP.
   После захвата статус рассылки проверяется повторно. В `finally` сначала снимается
   своя блокировка БД, затем закрывается файл; аварийное завершение процесса
   освобождает файловый замок средствами ОС. Файл не удаляется, чтобы все процессы
   блокировали один inode. Нужна файловая система с рабочим `flock`, общая для всех
   PHP-процессов этого экземпляра сайта; оставшийся после аварии TTL БД истекает
   через 120 секунд. SMTP-сбой между принятием письма и записью `sent` по-прежнему
   не даёт гарантии exactly-once доставки.
4. Выбираются до `campaign_batch_size` (20) получателей со статусом `pending` с `LEFT JOIN subscribers`. Отписавшиеся после запуска помечаются `skipped`.
5. Открывается одно SMTP-соединение на порцию (`SMTPKeepAlive = true`, `smtpConnect()`). Если подключение или авторизация падают до отправки первого письма — порция останавливается с кодом `503`, получатели остаются `pending`.
6. Каждое письмо уходит на один адрес `To` с заголовками `List-Unsubscribe` и `List-Unsubscribe-Post`. Ошибка отдельного получателя записывается в `campaign_recipients` (`failed`, очищенная ошибка) и не останавливает остальных. В `finally` вызывается `smtpClose()`.
7. Пересчитываются счётчики `sent_count`, `failed_count`; при `pending = 0` рассылка переходит в `sent` с фиксацией `finished_at`.
8. При `Accept: application/json` возвращается `{ success: true, data: { sent, failed, skipped, pending, total, status } }`; без JS — PRG-редирект на страницу прогресса.

## Клиентский модуль `admin-campaign-send.js`

- Инициализируется функцией `initAdminCampaignSend()` из `assets/js/admin.js` при наличии `[data-campaign-sender]` со статусом `sending`.
- Отправляет порции через `fetch` с паузой `data-batch-pause` (`campaign_batch_pause_ms`, по умолчанию 1000 мс), обновляет `<progress>`, счётчики и `aria-live="polite"` через `textContent` (без `innerHTML`).
- При `409` сообщает о работе в другой вкладке и повторяет попытку через 10 с.
- При `503` или сетевой ошибке останавливает цикл, показывает ошибку и разблокирует кнопку «Продолжить отправку».
- Во время активного цикла вешает предупреждение `beforeunload`.
