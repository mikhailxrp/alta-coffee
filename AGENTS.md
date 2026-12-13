# AGENTS.md

Инструкции для любого AI-агента (Claude Code, Codex, Cursor и др.), который работает
с этим проектом. Прочитай этот файл целиком перед началом любой задачи.

Это единственный источник правил для агентов. `CLAUDE.md` только подключает этот файл —
правила меняются здесь, а не там. Ссылки ниже ведут на документы в `docs/`: открывай
нужные перед работой, сами по себе они не подгружаются.

## О проекте

**«Альта-Кофе»** — учебный лендинг локальной спешелти-кофейни. Бриф —
[docs/product/product.md](docs/product/product.md), дизайн-направление —
[docs/design/direction.md](docs/design/direction.md). Документация — источник правды
о стеке, архитектуре и стиле кода. Если задача противоречит документации — остановись и спроси
пользователя, а не «улучшай» правила молча.

### Текущее состояние

- **Готово (фаза 1):** прототип лендинга, перенесённый на PHP в фазе 2,
  стили в `assets/css/`, ES-модули в `assets/js/`, сборка бандлов `bin/build-assets.php`.
- **В работе (фаза 2):** серверная часть на PHP + SQLite и админ-панель лендинга.
  Готовы этапы 1–8: `index.php`, `server/app/`, `server/templates/`, `server/config/`,
  `server/database/` (`schema.sql`, `seed.php`), `server/bin/` (`init-db.php`, `create-admin.php`);
  лендинг и JSON-LD собираются из `.tpl` и SQLite; формы лендинга (`/forms/order`,
  `/forms/question`, `/forms/subscribe`) принимаются на сервере с валидацией, CSRF, JSON и PRG;
  в админке реализованы вход (`/admin/login`, `/admin/logout`), защита `/admin/*`, ограничение
  попыток входа, сводка `/admin`, настройки `/admin/settings`, CRUD товаров `/admin/products`,
  FAQ `/admin/faq`, отзывов `/admin/reviews` с загрузкой фото в WebP (`image-service.php`,
  `server/config/images.php`), а также разделы заявок `/admin/orders`, `/admin/questions` и
  `/admin/subscribers` (с экспортом CSV), бандлы `admin.css` и `admin.js`. Остался этап 9
  (публикация: динамический `/llms.txt`, `robots.txt`, `deploy.md`, `README.md`).
  План — [current-task.md](current-task.md), правила PHP — [docs/specs/php.md](docs/specs/php.md).
  Требования к заявкам и бэклог админки —
  в [docs/product/logic/order-pickup.md](docs/product/logic/order-pickup.md).
- Порядок выгрузки на хостинг пересматривается вместе с серверной частью
  ([docs/specs/deploy.md](docs/specs/deploy.md)).

## Стек (не менять без явного решения пользователя)

| Слой      | Технологии                                                                        |
|-----------|-----------------------------------------------------------------------------------|
| Backend   | PHP 8+, процедурный стиль на функциях, простой MVC, свой роутер, шаблоны `.tpl`. Единственная внешняя библиотека — PHPMailer (`server/vendor/phpmailer/`, без Composer), только в `mailer-service.php` |
| БД        | Только SQLite, доступ только через PDO с подготовленными запросами, без ORM       |
| Разметка  | HTML5, семантика, доступность WCAG 2.1 AA                                          |
| Стили     | Чистый CSS, BEM, `@import`, CSS-переменные. Без SCSS/Tailwind/CSS-in-JS/фреймворков |
| JS        | Нативный ES2020+, ES modules. Без jQuery, фреймворков, библиотек, TypeScript       |
| Сборка    | Только собственный `bin/build-assets.php` (CSS + JS в `assets/build/`), без Webpack/Vite/Babel |
| Картинки  | GD, загрузки сохраняются в webp; иконки — SVG                                      |

## Как работать (обязательно)

Полные правила: [docs/ai-rules/ai-rules.md](docs/ai-rules/ai-rules.md) и
[docs/ai-rules/change-policy.md](docs/ai-rules/change-policy.md).

- Сначала прочитай документацию, относящуюся к задаче (карта ниже), потом пиши код.
- Работай только в рамках текущей задачи и текущей фазы. Одна задача = один завершённый
  логический результат.
- Не меняй больше одной подсистемы за шаг без явной причины.
- Не смешивай рефакторинг и новую функциональность. Не трогай несвязанный код.
- Не переписывай рабочий код целиком, не добавляй абстракции, не меняй стек и стиль кода.
- Сначала минимально рабочая версия, потом улучшения.
- Перед большим рефакторингом или крупными изменениями — backup/commit.

### Формат ответа

1. Краткий план
2. Изменяемые файлы
3. Реализация
4. Что проверить вручную
5. Следующий логичный шаг

## Карта документации

### Проектные навыки агентов

В проект установлены 7 навыков из архива `Design skills.zip`:
`copywriting`, `gpt-taste`, `high-end-visual-design`, `minimalist-ui`,
`redesign-existing-projects`, `semantic-html-css-bem`, `stitch-design-taste`.
Отдельно из архива `security-audit.zip` установлен навык `security-audit` — статический
аудит безопасности PHP / JS / HTML / CSS с отчётом и исправлением по выбору пользователя.

- Codex и Antigravity: `.agents/skills/<имя>/SKILL.md`.
- Claude Code: `.claude/skills/<имя>/SKILL.md` (полная копия общего набора).
- Выбирай навыки по задаче; перед применением читай соответствующий `SKILL.md`.
- Навыки дополняют `AGENTS.md` и документацию, но не разрешают менять стек,
  утверждённое дизайн-направление, структуру лендинга или факты о продукте.
  Примеры с React, Tailwind, GSAP и другими библиотеками не являются разрешением
  использовать их в проекте. Если выполнение задачи требует отступления от документации,
  остановись и уточни решение у пользователя, как предписано выше.
- Не применяй одновременно взаимоисключающие визуальные направления. Ориентируйся
  на `docs/design/direction.md` и текущую задачу.
- `security-audit` запускается только по просьбе пользователя. Аудит статический:
  без запросов к рабочему сайту и без изменения файлов до выбора варианта исправления.
  Отчёты `security-audit-*.md` не коммитятся (они в `.gitignore`); правила безопасности
  проекта — [docs/specs/php.md](docs/specs/php.md), они главнее базовых правил `SR-*` навыка.
- При обновлении навыка синхронно обновляй оба каталога вместе со справочными файлами.

Состав, совместимость и проверка установки:
[docs/integrations/agent-skills.md](docs/integrations/agent-skills.md).

Читай файл, когда задача затрагивает соответствующую область.

| Файл | Когда читать |
|------|--------------|
| [docs/product/product.md](docs/product/product.md) | Любая задача — понимание продукта и сценариев |
| [docs/product/specs.md](docs/product/specs.md) | Структура лендинга, смыслы, оффер, тексты, новые блоки |
| [docs/product/dod-global.md](docs/product/dod-global.md) | Перед сдачей **любой** задачи — общий Definition of Done |
| [docs/design/direction.md](docs/design/direction.md) | Любая вёрстка и стили |
| [docs/design/refs/](docs/design/refs/) | Визуальные референсы к дизайн-направлению |
| [docs/ai-rules/ai-rules.md](docs/ai-rules/ai-rules.md) | Всегда — правила поведения агента |
| [docs/ai-rules/change-policy.md](docs/ai-rules/change-policy.md) | Всегда — как дробить изменения |
| [docs/specs/php.md](docs/specs/php.md) | Контроллеры, модели, сервисы, валидаторы, роутинг, БД, шаблоны `.tpl`, загрузки, JSON-ответы, безопасность |
| [docs/specs/html.md](docs/specs/html.md) | Разметка, шаблоны, формы, изображения, a11y, ARIA |
| [docs/specs/css.md](docs/specs/css.md) | Любые стили, структура CSS, сборка `main.css` |
| [docs/specs/css-component-vars.md](docs/specs/css-component-vars.md) | Цвета и состояния компонентов, контекстное переопределение |
| [docs/specs/theming.md](docs/specs/theming.md) | Единая светлая цветовая схема |
| [docs/specs/js.md](docs/specs/js.md) | Любой JS, модули, формы, fetch, уведомления, сборка `main.js` |
| [docs/specs/deploy.md](docs/specs/deploy.md) | Подготовка к публикации на хостинге, `.htaccess`, кеш, графика и SEO-файлы |
| [docs/specs/deploy-checklist.md](docs/specs/deploy-checklist.md) | Выгрузка на хостинг: что не грузить, миграции, проверки и откат |

## Смыслы, структура и тексты лендинга — [docs/product/specs.md](docs/product/specs.md)

Обязательно прочитай этот файл, если задача касается структуры лендинга, его содержания,
смыслов, текстов или нового блока. Как применять:

- **Content-first.** Сначала смысл и текст блока, потом вёрстка. Порядок работы: бриф
  ([product.md](docs/product/product.md)) → структура → референсы
  ([direction.md](docs/design/direction.md), [refs/](docs/design/refs/)) → вёрстка.
  Если текста для блока нет — сначала предложи текст, не верстай блок с «рыбой».
- **Оффер** выводи из JTBD: какую задачу человек решает, когда ищет продукт. Боли, выгоды
  и задачи клиента сопоставляй с тем, что даёт продукт (Value Proposition Canvas).
- **Заголовки** проверяй по формуле 4U: полезность, уникальность, ультраконкретность, срочность.
- **Порядок блоков** — по типовому скелету: первый экран (оффер + CTA) → проблема → решение →
  выгоды → как это работает → соцдоказательства → цены → возражения/FAQ → финальный CTA.
  Роли блоков сверяй со StoryBrand (SB7), порядок подачи внутри блока — с AIDA / PAS.
- **Возражения** собирай в матрицу «почему не купят» и закрывай блоками FAQ, гарантий и кейсов.
- **Тексты** — в информационном стиле: без штампов, только факты. Проверяй по этому критерию
  каждый текст, который сгенерировал сам. Факты, цифры, отзывы и кейсы бери из `product.md`
  или у пользователя — не выдумывай.
- **Первый экран** проходит тест 5 секунд: понятно, что это, для кого и что делать дальше.

В ответе на такие задачи укажи, какую роль в структуре играет блок, и отметь в «Что проверить
вручную», прошёл ли заголовок 4U, а первый экран — тест 5 секунд.

## Ключевые правила по слоям (кратко)

Это выжимка. Детали и примеры — в спеках по ссылкам.

### PHP — [docs/specs/php.md](docs/specs/php.md)

- Структура: `app/controllers/`, `app/models/`, `app/services/`, `app/validators/`,
  `app/helpers/`, `app/core/`, `templates/` (`.tpl`), `config/`, `index.php` (фронт-контроллер).
- Поток: запрос → роутер → контроллер → модель/сервис → шаблон.
- Контроллеры тонкие: без SQL, без HTML, без объёмной логики. SQL — только в моделях.
- Шаблоны только выводят подготовленные данные и экранируют вывод: без SQL, логики и изменения состояния.
- ООП только где оправдано (PDO, внешние библиотеки, мелкая инфраструктура). Единственная внешняя библиотека — PHPMailer (`server/vendor/phpmailer/`, без Composer), только в `mailer-service.php`.
- Каждый файл — `declare(strict_types=1);`, типы у аргументов и возвращаемых значений.
- Имена функций — глагол + смысл (`getPageBySlug()`, `validateContactRequestData()`), не `processData()`.
- Ввод: однострочные поля — `trim($_POST['x'] ?? '')`, textarea — `postText('x')` из `app/helpers/`
  (хранится только `\n`).
- Вывод в шаблонах — через `e()`, ассеты — через `asset()`. POST-формы — с CSRF-токеном.
- JSON для `fetch`: 200 `{ success: true, data }`, 422 `{ success: false, errors }`.
- Загрузки: проверка размера, типа и расширения; санитизация имён; обработка — в сервисах.

### HTML — [docs/specs/html.md](docs/specs/html.md)

- `<!DOCTYPE html>`, `lang`, `UTF-8`, `viewport`, `description`, уникальный `<title>` на каждой странице.
- Вёрстка только семантическая: элемент выбирается по смыслу, `<div>`/`<span>` — только для раскладки.
- Один `<header>`/`<main>`/`<footer>` верхнего уровня, один `<h1>`, заголовки без пропуска уровней,
  у `<section>` есть заголовок, однотипные элементы — списком. Ссылка «Перейти к содержимому».
- Формы: `<label for>` у каждого поля, `autocomplete`, `aria-describedby` для ошибок, `type="submit"`.
- `<img>`: всегда `alt`, `width`, `height`; загруженные картинки — только через
  `templates/components/responsive-image.tpl`.
- `<button>` — для действий, `<a href>` — для навигации. `target="_blank"` только с `rel="noopener noreferrer"`.
- `<strong>`/`<em>` вместо `<b>`/`<i>`. Модальные окна — `<dialog>` + `showModal()`, FAQ — `<details>`.
- Без inline-стилей и inline-JS. JS-хуки — `data-*` или `js-*`, не классы оформления. ID не для стилей.

### CSS — [docs/specs/css.md](docs/specs/css.md)

- Структура `assets/css/`: `base/` (vars, reset, base) → `blocks/` → `sections/` → `utils/` — в этом порядке импорта.
- Только BEM (`block__element--modifier`), строчные, через дефис, по смыслу. Один блок/секция = один файл.
  Исключение — классы состояния `is-*`, только в паре с классом блока (`.tabs__tab.is-active`).
- Новый файл подключается только через `@import url('./…');` в `main.css`.
- Простые селекторы по классам, низкая специфичность, flex/grid, без хаков.
- Цвета, отступы, шрифты, радиусы, тени — только через переменные из `vars.css`.
- Адаптив обязателен: mobile-first от 320px, `min-width` в `em` по сетке Bootstrap 6 (36/48/64/80/96em = 576/768/1024/1280/1536px), медиа-запросы рядом с блоком.
- Состояния форм явные: hover, focus-visible, active, disabled, error, success, loading.
- Учитывается `prefers-reduced-motion`.

### Переменные компонентов и темы — [css-component-vars.md](docs/specs/css-component-vars.md), [theming.md](docs/specs/theming.md)

- Дефолты переменных компонента — в `:root`, отдельным
  именованным блоком в `assets/css/base/vars.css`. Для всех компонентов без исключения,
  включая кнопки. Других файлов токенов нет.
- Компонент только **читает** переменные, никогда не объявляет их в своём селекторе.
- Контекст (`.hero` и т. п.) переопределяет переменные на своём уровне, в своём файле.
- Значения переменных — только через базовые токены; «сырые» цвета — только в базовых токенах `vars.css`.
- Именование: `--{класс-компонента}-{элемент?}-{состояние?}-{свойство}`, свойства — `color`, `bg`,
  `border-color`, `shadow` (`--btn-ghost-hover-bg`, `--card-desc-color`).
- В проекте одна светлая цветовая схема; переключатель темы и `.dark-mode` не используются.

### JS — [docs/specs/js.md](docs/specs/js.md)

- `assets/js/main.js` — только импорты и вызовы `init*()` внутри `DOMContentLoaded`. В HTML — собранный
  файл через `asset()` с `type="module"`.
- Каждая фича — свой модуль в `assets/js/modules/` (kebab-case), экспортирует одну `init*`,
  в начале проверяет наличие своих элементов.
- Только `const`/`let`, `async/await`, `fetch` в `try/catch` с проверкой `response.ok`.
- Ответ сервера: 200 `{ success: true, data }` / 422 `{ success: false, errors }`.
- Сначала нативный HTML (`<dialog>`, `<details>`), JS — только для недостающего. Без `innerHTML` с данными.
- Классы состояния — `is-*`; показ/скрытие — атрибутом `hidden`.
- Уведомления — только через `notify.js`; `alert/confirm/prompt` запрещены. Ошибки не глушить.
- Клиентская валидация — только UX, настоящая — в PHP.
- Ограничения сборщика на синтаксис `import`/`export` — см. раздел «Сборка» в js.md
  (нельзя `export default`, `import * as`, `import()` с переменной и др.).

## Сборка ассетов и подготовка к публикации

- `bin/build-assets.php` собирает `assets/css/main.css` и `assets/js/main.js` в `assets/build/`.
- `asset('assets/css/main.css')` / `asset('assets/js/main.js')` отдают билд с хэшем `?v=`
  через хелпер `server/app/helpers/html.php`; шаблоны подключают только собранные ассеты.
- Правила публикации (`.htaccess`, кеш, графика, SEO-файлы) — [docs/specs/deploy.md](docs/specs/deploy.md).
  Сборщика дистрибутива и папки `dist/` больше нет.
- `assets/build/` руками **никогда** не правится. Билд `assets/build/` хранится в git:
  перед коммитом запусти `php bin/build-assets.php` и закоммить билд вместе с изменением.

## Definition of Done

Задача не завершена, пока не выполнены все пункты
[docs/product/dod-global.md](docs/product/dod-global.md) и DoD соответствующих спек
(разделы «Definition of Done» в php.md, html.md, css.md, js.md). В ответе всегда перечисляй,
что нужно проверить вручную.

## Реестры проекта

Обязательны по DoD: при добавлении или изменении бизнес-логики, модуля или интеграции —
создай/обнови документ и добавь строку в таблицу ниже.

### Бизнес-логика (`docs/product/logic/`)

| Документ | Что описывает |
|----------|---------------|
| [order-pickup.md](docs/product/logic/order-pickup.md) | Время получения заказа по категориям; бэклог сервера и админки заказов |
| [admin-sorting.md](docs/product/logic/admin-sorting.md) | Сортировка товаров, FAQ и отзывов: перетаскивание, кнопки и ограничения |
| [content-editor.md](docs/product/logic/content-editor.md) | Визуальный редактор статических текстов: границы, формат, лимиты и сохранение |
| [notifications.md](docs/product/logic/notifications.md) | Почтовые уведомления о новых заказах и вопросах: правила, тексты, поведение при ошибке |
| [newsletters.md](docs/product/logic/newsletters.md) | Шаблоны писем, подстановки, жизненный цикл рассылок, отписка и повторная подписка |
| [request-protection.md](docs/product/logic/request-protection.md) | Лимиты публичных форм, атомарные счётчики и сроки админских сессий |

### Модули (`docs/modules/`)

| Документ | Что описывает |
|----------|---------------|
| [assets-build.md](docs/modules/assets-build.md) | Сборка CSS/JS бандлов (`bin/build-assets.php`) |
| [images.md](docs/modules/images.md) | Загрузка, проверка `finfo`, ресайз и сохранение фото в WebP через GD |
| [server.md](docs/modules/server.md) | Каркас PHP, БД SQLite, приём форм и полная админка (этапы 1–8) |
| [order-pickup.md](docs/modules/order-pickup.md) | Выбор даты и времени получения заказа в модалке `#order-modal` |
| [show-more.md](docs/modules/show-more.md) | Раскрытие и сворачивание списка товаров |
| [admin-sort.md](docs/modules/admin-sort.md) | Перетаскивание строк админки, мобильные кнопки и сохранение порядка |
| [admin-live.md](docs/modules/admin-live.md) | Автообновление сводки и списка заказов в админке через опрос `fetch` |
| [content-editor.md](docs/modules/content-editor.md) | Визуальный редактор текстов лендинга (`/admin/editor`), хуки `data-content-*` и API сохранения |
| [newsletter.md](docs/modules/newsletter.md) | Макет писем, рендер рассылок, пакетная отправка `send-batch`, блокировка и JS прогресса |
| [database-status.md](docs/modules/database-status.md) | Страница «База данных»: версия схемы, миграции и скачивание резервной копии SQLite |
| [order-detail.md](docs/modules/order-detail.md) | Карточка заказа `/admin/orders/{id}`: данные, смена статуса и внутренние комментарии |

### Интеграции (`docs/integrations/`)

| Документ | Что описывает |
|----------|---------------|
| [agent-skills.md](docs/integrations/agent-skills.md) | Проектные навыки для Codex, Claude Code и Antigravity |
| [smtp.md](docs/integrations/smtp.md) | Интеграция PHPMailer и SMTP: шифрование, хранение пароля, проверка через Mailpit и провайдеры |

### Схема БД

Изменения схемы фиксируются в [docs/app/database-schema.md](docs/app/database-schema.md).

## Документы, на которые ссылается документация, но которых пока нет

Создавай их, когда появится соответствующая часть проекта. Не считай их отсутствие ошибкой.

- `server/templates/components/responsive-image.tpl` — адаптивный вывод загруженных изображений (при появлении нескольких размеров)

## Если документация противоречит сама себе

Не выбирай вариант молча — уточни у пользователя и после ответа исправь спеку,
чтобы противоречие не повторилось.
