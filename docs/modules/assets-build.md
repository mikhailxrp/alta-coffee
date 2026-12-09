# Сборка ассетов и дистрибутива

Инструменты сборки на чистом PHP 8+ (без Node.js, Webpack, Vite и сторонних зависимостей):

- `bin/build-assets.php` — объединяет CSS и JS-модули в `assets/build/`;
- `bin/build-dist.php` — формирует готовый к выгрузке на хостинг каталог `dist/` по
  правилам [docs/specs/deploy.md](../specs/deploy.md).

## Сборка ассетов (`bin/build-assets.php`)

Запуск из корня проекта:

```bash
php bin/build-assets.php
```

### Конфигурация бандлов

Точки входа задаются в `getDefaultAssetBundles()` (`bin/build-assets.php`):

- CSS: `assets/css/main.css` → `assets/build/main.css`
- JS: `assets/js/main.js` → `assets/build/main.js`

При необходимости разделения на несколько общих бандлов (например, для отдельных
страниц) достаточно добавить новые пары `вход => выход` в `getDefaultAssetBundles()`.

### Как работает CSS-сборщик (`buildCssBundle`)

1. Рекурсивно разворачивает директивы `@import url('./...');` (и `@import './...';`).
2. Запрещает `@import` с медиа-условиями, внешние/абсолютные пути, выход за пределы
   `assets/`, отсутствующие файлы и циклические импорты.
3. Вырезает CSS-комментарии `/* ... */`, не затрагивая строковые литералы в кавычках.
4. Переписывает относительные `url(...)` так, чтобы они корректно разрешались от
   `assets/build/` (например, `../../fonts/jost/...` → `../fonts/jost/...`), проверяет
   существование каждого файла и собирает список используемых ассетов.

### Как работает JS-сборщик (`buildJsBundle`)

1. Маскирует комментарии и строковые/шаблонные литералы (с учётом `${...}`) перед
   анализом импортов и экспортов — конструкции внутри строк не ломают сборку.
2. Поддерживает формы из [docs/specs/js.md](../specs/js.md):
   - `import { a, b as c } from './x.js';` (включая многострочные), `import './x.js';`
   - `export function`, `export async function`, `export const`, `export class`
   - ленивый `import('./path.js')` со строковым литералом (формирует отдельный чанк
     в `assets/build/` с `?v=<hash>`)
3. Отклоняет с указанием файла и строки неподдерживаемый синтаксис (`export default`,
   `export { ... }`, `import * as`, `import x from`, `export let/var`, `import.meta`,
   динамический `import()` с переменной, циклические импорты, выход за `assets/js/`).
4. Оборачивает каждый модуль в изолированную IIFE-область в `__modules[...]`,
   чтобы одноимённые локальные функции разных модулей не конфликтовали между собой.

## Сборка дистрибутива (`bin/build-dist.php`)

Запуск из корня проекта:

```bash
php bin/build-dist.php
```

Что делает скрипт:

1. Вызывает `buildAllAssets()` и получает актуальные бандлы и их SHA-256 хэши.
2. Проверяет наличие корневого `.htaccess` с директивами `Cache-Control`,
   непустых `llms.txt` и `robots.txt`, валидного XML в `sitemap.xml` и JSON в
   `site.webmanifest`.
3. Подменяет в `index.html` и `404.html` ссылки `assets/css/main.css` и
   `assets/js/main.js` на `assets/build/main.css?v=<hash>` и
   `assets/build/main.js?v=<hash>`.
4. Собирает белый список используемой графики и шрифтов из HTML (`src`, `href`,
   `srcset`, `poster`, `data-src`, `<meta content>`, JSON-LD и абсолютных URL
   домена `https://landing.nakode.online/assets/...`), `site.webmanifest`
   (`icons[].src`), CSS (`url(...)`) и собранного JS.
5. Полностью пересоздаёт `dist/` и копирует туда `.htaccess`, `llms.txt`,
   `robots.txt`, `sitemap.xml`, `site.webmanifest`, обновлённые `index.html` и
   `404.html`, собранные бандлы из `assets/build/` и **только используемые**
   файлы из `assets/img/` и `assets/fonts/`.
6. Проверяет целостность `dist/`: в `dist/` должны присутствовать `.htaccess`,
   `llms.txt`, `robots.txt`, `sitemap.xml`, `site.webmanifest` и `404.html`, все
   ссылки в HTML, `site.webmanifest` и `dist/assets/build/main.css` должны вести
   к существующим внутри `dist/` файлам, а исходные папки `assets/css/` и
   `assets/js/` не должны присутствовать в `dist/`.
