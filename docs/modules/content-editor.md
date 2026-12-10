# Визуальный редактор текстов лендинга (`content-editor`)

## Назначение

Позволяет администратору редактировать статические тексты лендинга из белого списка прямо на
странице (`/admin/editor`) и сохранять изменения в SQLite (`content_blocks`).

## Архитектура

- **Реестр ключей:** `server/config/content-blocks.php` — единственный источник правды о списке
  редактируемых блоков (`label`, `kind`, `multiline`, `max_length`, `default`).
- **Хранение:** таблица `content_blocks` и модель `server/app/models/content-block-model.php`
  (`getContentBlockOverrides()`, `saveContentBlockOverrides()`). Хранятся только изменённые
  тексты; при совпадении с `default` строка удаляется.
- **Подготовка вывода:** `server/app/services/landing-data-service.php`
  (`getContentBlockRegistry()`, `prepareContentBlocks()`, `getContentBlock()`).
  - На обычном `/` формируется только безопасный `html` (экранирование `e()`, для `multiline`
    переносы `\n` → `<br />\n`), а `attributes` остаётся пустой строкой.
  - В режиме редактирования (`isEditMode = true`) добавляются `data-content-*` и `tabindex="0"`.
  - Обращение к несуществующему ключу через `getContentBlock()` выбрасывает `InvalidArgumentException`.
- **Маршруты и контроллер:** `server/app/controllers/admin/content-editor-controller.php`
  - `GET /admin/editor` (`showContentEditor`) — рендерит тот же лендинг через
    `renderLandingPage(true)` с `<meta name="robots" content="noindex, nofollow">`, бандлами
    `editor.css` и `editor.js`, классами `is-content-editing is-content-highlight` на `<body>`
    и панелью `server/templates/components/content-editor-panel.tpl`.
  - `POST /admin/editor/content` (`saveContentEditorBlocks`) — валидирует `$_POST['blocks']`
    через `server/app/validators/content-block-validator.php` и сохраняет изменения в одной
    транзакции.
- **Клиентская часть:**
  - Точка входа: `assets/js/editor.js` (подключается поверх `main.js`).
  - `assets/js/modules/content-editor.js` (`initContentEditor()`) — черновик (`Map`), выбор
    элемента, инлайн-правка `contenteditable="plaintext-only"` для `kind = text`, поле `<input>`
    в панели для `kind = control`, перехват кликов и `submit` в фазе `capture`, нормализация,
    отмена (`Esc`, «Отменить все», «Исходный текст»), `beforeunload`.
  - `assets/js/modules/content-editor-save.js` (`saveContentChanges()`) — отправка `FormData`
    через `fetch` и разбор JSON-ответа.
  - Стили: `assets/css/editor.css` импортирует `assets/css/editor/content-editor.css` и
    `assets/css/editor/content-editor-panel.css`. Все цвета и тени задаются переменными
    блока `content-editor` в `assets/css/base/vars.css`.

## Хуки `data-content-*`

При `isEditMode = true` редактируемым элементам назначаются атрибуты:

| Атрибут | Назначение |
|---------|------------|
| `data-content-key` | Ключ из реестра (`^[a-z_]+\.[a-z0-9_]+$`) |
| `data-content-kind` | `text` (инлайн) или `control` (поле `<input>` в панели) |
| `data-content-multiline` | `true` или `false` |
| `data-content-max` | Максимальная длина текста в символах |
| `data-content-label` | Понятное название блока для панели |
| `data-content-default` | Исходный текст из реестра для кнопки «Исходный текст» |

На панели используются хуки `data-content-editor-panel`, `data-save-url`, `data-editor-csrf`,
`data-editor-status`, `data-editor-highlight-toggle`, `data-editor-cancel-all`, `data-editor-save`,
`data-editor-inspector`, `data-editor-label`, `data-editor-counter`, `data-editor-reset-default`,
`data-editor-done`, `data-editor-control-wrap`, `data-editor-control-input`,
`data-editor-inspector-error`.

## Протокол сохранения

Запрос: `POST /admin/editor/content` с заголовком `Accept: application/json`, телом `FormData`:

- `csrf_token`: CSRF-токен сессии (проверяется ядром `app.php`; при ошибке — HTTP `419`).
- `blocks[<ключ>]`: строка для каждого изменённого блока.

Ответы:

- `200`: `{ "success": true, "data": { "saved": N, "values": { "<ключ>": "<нормализованный текст>" } } }`.
  Клиент заменяет черновик на `values` из ответа и перерисовывает элементы через `createTextNode` / `createElement('br')`.
- `422`: `{ "success": false, "errors": { "<ключ или form>": "<текст ошибки>" } }`. Ничего не сохраняется.
- `401` / `419`: сессия или CSRF устарели, черновик в браузере сохраняется.

## Как добавить новый редактируемый текст

1. Добавь описание ключа в `server/config/content-blocks.php`:
   уникальный ключ `секция.элемент`, `label`, `kind` (`text` или `control`), `multiline`,
   `max_length` и дословный `default` из текущего шаблона.
2. В шаблоне `server/templates/landing/*.tpl` подключи атрибуты и HTML через `getContentBlock()`:
   ```php
   <h2 class="section-heading__title"<?= getContentBlock($contentBlocks, 'section.title')['attributes'] ?>>
       <?= getContentBlock($contentBlocks, 'section.title')['html'] ?>
   </h2>
   ```
3. Убедись, что текст не смешан с настройками из `site_settings` и не дублирует сущности из
   разделов админки, а видимый текст `/` не изменился.
