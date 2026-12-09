# Текущая задача: Tweaker — панель для экспериментов с дизайном лендинга

Исполнитель: агент Neon (Gemini, Antigravity).
Объём: **только фронтенд** статического прототипа ([index.html](index.html)). Сервер не делаем.

## Цель

Инструмент разработчика: плавающая панель, в которой меняются шрифты, цвета, типографика,
скругления, отступы, рамки, тени и анимации. Лендинг перерисовывается **сразу при движении
ползунка**, без перезагрузки. Настройки сохраняются между перезагрузками, их можно сбросить,
сравнить с исходным видом и выгрузить готовым CSS-блоком `:root { … }` для переноса
в [vars.css](assets/css/base/vars.css).

Твикер — **не часть продукта**. Гость сайта его не видит: панель включается только
по параметру в URL (см. «Включение»).

## Перед началом

1. Прочитай [AGENTS.md](AGENTS.md) целиком и спеки: [docs/specs/css.md](docs/specs/css.md),
   [docs/specs/css-component-vars.md](docs/specs/css-component-vars.md),
   [docs/specs/theming.md](docs/specs/theming.md), [docs/specs/html.md](docs/specs/html.md),
   [docs/specs/js.md](docs/specs/js.md), [docs/product/dod-global.md](docs/product/dod-global.md),
   [docs/ai-rules/change-policy.md](docs/ai-rules/change-policy.md).
2. Прочитай [assets/css/base/vars.css](assets/css/base/vars.css) целиком: твикер управляет
   **только** этими токенами. Значения по умолчанию в конфиге твикера должны совпадать
   с ними символ в символ.
3. Выполни `git status`. Если рабочее дерево не чистое — **остановись и спроси пользователя**,
   что делать с изменениями. Потом сделай commit текущего состояния.
4. Проект — статический прототип: ассеты подключаются напрямую из `assets/`.
   `bin/build-assets.php` и `assets/build/` пока нет — сборку не запускай, `assets/build/` не создавай.
   Но синтаксис `import`/`export` всё равно соблюдай по разделу «Сборка» в [js.md](docs/specs/js.md)
   (нет `export default`, `export { … }`, `import * as`, циклических импортов).

## Принцип работы (прочитай до кода)

1. Все стили лендинга читают CSS-переменные из `:root` в `vars.css`. Твикер **не трогает
   CSS-файлы блоков и не меняет стили элементов напрямую** — он переопределяет только
   переменные `:root`.
2. Переопределения живут в **одной конструируемой таблице стилей**:
   `const sheet = new CSSStyleSheet(); document.adoptedStyleSheets = [...document.adoptedStyleSheets, sheet];`
   и обновляются через `sheet.replaceSync(cssText)`. Так нет inline-атрибутов `style`,
   нет `<style>` с `innerHTML`, а сравнение «до/после» — это `sheet.disabled = true/false`.
   `cssText` — тот же текст, что уходит в экспорт.
3. В `cssText` попадают **только изменённые** токены. При значениях по умолчанию таблица
   пустая, и лендинг выглядит в точности как без твикера.
4. Панель **не должна зависеть от токенов, которые меняет**: если пользователь выкрутит
   шрифт в 2 раза или сделает фон чёрным, панель остаётся читаемой. Для этого у неё свои
   базовые токены `--color-tool-*`, `--font-family-tool`, которые в конфиг твикера
   не попадают (см. этап 2, «Стили панели»).

## Этап 1. Рефакторинг: вынести оставшиеся «жёсткие» значения в токены

Отдельный коммит, **без изменения внешнего вида** и без кода твикера. Причина: насыщенность,
межбуквенный интервал, регистр кнопок и толщина рамок сейчас записаны числами в файлах
блоков, и переменными их не поменять.

### 1.1. Новые базовые токены в `vars.css` (блок `Base tokens`)

Добавь в раздел `/* Typography */`:

| Токен | Значение | Где сейчас стоит это число |
|-------|----------|----------------------------|
| `--font-family-heading` | `var(--font-family-base)` | — (новый: семейство заголовков отдельно от текста) |
| `--font-weight-body` | `400` | `pickup.css` |
| `--font-weight-ui` | `500` | кнопки, вкладки, навигация, подписи форм, уведомления, `skip-link`, `faq`, `hero`, `home-ritual`, `card`, `pickup` |
| `--font-weight-strong` | `600` | `card`, `form`, `faq`, `story`, `site-footer`, `pickup` |
| `--font-weight-title` | `700` | `card` (заголовок карточки), `modal` (заголовок), `site-footer` |
| `--font-weight-heading` | `800` | `.section-heading__title` (`base.css`), заголовок `hero`, `reviews` |
| `--letter-spacing-heading` | `-0.02em` | `.section-heading__title` |
| `--letter-spacing-display` | `-0.025em` | заголовок `hero` |
| `--letter-spacing-title` | `-0.01em` | заголовок карточки |
| `--letter-spacing-caps` | `0.05em` | `btn`, `site-footer` |
| `--text-transform-caps` | `uppercase` | `btn`, `site-footer` |

Добавь новый раздел `/* Borders */`: `--border-width: 1px;`.

Добавь в раздел `/* Radii */`: `--radius-btn: var(--radius-pill);` — только если кнопки сейчас
используют `--radius-pill` (проверь в [btn.css](assets/css/blocks/btn.css)); иначе — то значение,
которое там стоит.

Добавь в раздел `/* Z-index */`: `--z-tweaker: 200;` (выше `--z-notify`).

### 1.2. Замена в файлах блоков и секций

1. Сам найди все вхождения: `font-weight`, `letter-spacing`, `text-transform`,
   `border…: 1px`, `border-radius` у `.btn` в `assets/css/base/base.css`, `assets/css/blocks/*.css`,
   `assets/css/sections/*.css`. Таблица выше — ориентир, не полный список.
2. Замени каждое число на токен **с тем же значением**. Если смысл вхождения неочевиден
   (например, `600` — это «акцент» или «заголовок»?) — выбирай по роли элемента
   и запиши решение в отчёт.
3. **Не трогай:** логотип (`logo.css` — фирменный знак, его вес и трекинг не настраиваются),
   толщину ползунка прокрутки в `modal.css` (`0.25rem`), `outline` фокуса (`2px`),
   подчёркивание `.btn--link` (`1.5px`), `transform: translateY(…px)`, `blur(4px)`.
4. В `base.css` добавь `font-family: var(--font-family-heading);` для `h1, h2, h3`
   (если для заголовков есть общее правило — допиши в него, нет — создай одно правило
   для элементов в `base.css`).
5. Проверка: сделай скриншоты страницы до и после рефакторинга на 375px и 1440px
   (вся страница и открытая модалка заказа) — они должны совпадать. Поиск по
   `assets/css/blocks` и `assets/css/sections` не должен находить числовых `font-weight`,
   кроме `logo.css`.

Коммит: `refactor: move font weights, letter spacing and border width to tokens`.

## Этап 2. Модуль твикера

### 2.1. Файлы

| Файл | Что внутри |
|------|-----------|
| `assets/js/modules/tweaker.js` | `export function initTweaker()` — включение, построение панели, события, сохранение |
| `assets/js/modules/tweaker-config.js` | `export const TWEAKER_GROUPS` — описание групп и контролов, значения по умолчанию; `export const CONTRAST_PAIRS` |
| `assets/js/modules/tweaker-css.js` | Чистые функции без DOM: `export function buildTweakerCss(values)`, `export function sanitizeTweakerValues(raw)`, `export function getContrastRatio(hexA, hexB)` |
| `assets/css/blocks/tweaker.css` | Стили панели (блок `tweaker`) |
| `assets/css/base/vars.css` | Токены панели (`--color-tool-*`, `--font-family-tool`) и блок переменных `tweaker` |
| `assets/css/main.css` | `@import url('./blocks/tweaker.css');` — последним в разделе Blocks |
| `assets/js/main.js` | `import { initTweaker } from './modules/tweaker.js';` и вызов `initTweaker();` **последним** в `DOMContentLoaded` |

Граф импортов: `tweaker.js` → `tweaker-config.js`, `tweaker-css.js`, `notify.js`.
`tweaker-css.js` → `tweaker-config.js`. Других импортов и циклов нет.

### 2.2. Включение

- `?tweaker` или `?tweaker=1` в URL → записать `localStorage['tweaker:enabled'] = '1'`.
- `?tweaker=0` → удалить ключ, удалить сохранённое состояние не нужно.
- Если флага нет — `initTweaker()` сразу делает `return`: ни таблицы стилей, ни кнопки, ни слушателей.
- Если флаг есть — применить сохранённые значения и показать кнопку-переключатель панели.
- Весь доступ к `localStorage` — через две маленькие функции в `try/catch` (в приватном
  режиме Safari он бросает исключения). Ошибку не глушить: `console.warn` один раз.
- Ключи: `tweaker:enabled`, `tweaker:v1:values`, `tweaker:v1:snapshots`, `tweaker:v1:ui`
  (открыта ли панель и какие группы раскрыты).

### 2.3. Формат конфига

Конфиг — единственный источник правды о контролах: панель строится из него, CSS
собирается из него, проверка загруженных данных — по нему. Не дублируй списки токенов
в других местах.

```js
// tweaker-config.js
export const TWEAKER_GROUPS = [
    {
        id: 'colors-surface',
        title: 'Фоны',
        controls: [
            { id: 'color-bg-page', label: 'Фон страницы', type: 'color', default: '#f8f8fa', token: '--color-bg-page' },
            // …
        ],
    },
    // …
];
```

Типы контролов:

| `type` | Поля | Разметка | Значение в state |
|--------|------|----------|------------------|
| `color` | `default` (`#rrggbb`) | `<input type="color">` + `<input type="text">` для HEX, синхронизированы | строка `#rrggbb`, в нижнем регистре |
| `range` | `default`, `min`, `max`, `step`, `unit` (`rem`, `px`, `em`, `''`, `ms`, `×`) | `<input type="range">` + `<output>` со значением и единицей | число |
| `select` | `default`, `options: [{ value, label, css }]` | `<select>` | `value` одной из опций |
| `toggle` | `default` (`true/false`) | `<input type="checkbox">` | boolean |
| `text` | `default`, `pattern`, `maxLength` | `<input type="text">` | строка |

Как значение превращается в CSS:

- Простой случай — поле `token`: `--token: ${value}${unit}`. Для `select` в CSS идёт
  `option.css`, а не `option.value` (в `value` — короткий ключ вроде `system-sans`).
- Составной случай — поле `build(values)`, возвращает объект `{ '--token': 'значение', … }`.
  Используется, когда один токен зависит от нескольких контролов (тени, `clamp()`
  заголовков, множитель отступов). У такого контрола нет `token`; `build` стоит у первого
  контрола группы и получает все значения.
- У каждого выхода есть список контролов, от которых он зависит. Если все они равны
  значениям по умолчанию — токен **не пишется** в CSS (иначе из-за округлений исходный
  вид поменяется).
- Числа в CSS округляй до 3 знаков (`Number(x.toFixed(3))`), чтобы не было `0.30000000004rem`.

### 2.4. Состав панели

Значения по умолчанию — из текущего [vars.css](assets/css/base/vars.css). Если в файле
значение другое, верь файлу и поправь таблицу в отчёте.

**1. Шрифты**

| Контрол | Тип | Диапазон / опции | Токены |
|---------|-----|------------------|--------|
| Шрифт текста | select | см. список ниже, по умолчанию `jost` | `--font-family-base` |
| Шрифт заголовков | select | тот же список + «Как у текста» (по умолчанию) | `--font-family-heading` |
| Свой шрифт (имя установленного) | text | `^[\p{L}\p{N} \-]{0,40}$`, флаг `u` | при непустом значении — `'${имя}', ` + стек выбранного шрифта текста |
| Применить свой шрифт к | select | текст / заголовки / оба | — |

Список шрифтов — только локальные и системные, **без внешних запросов** (Google Fonts не
подключаем):

| `value` | `label` | `css` |
|---------|---------|-------|
| `jost` | Jost (фирменный) | `'Jost', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif` |
| `system-sans` | Системный без засечек | `system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif` |
| `neo-grotesk` | Helvetica / Arial | `'Helvetica Neue', Helvetica, Arial, sans-serif` |
| `serif` | С засечками (Georgia) | `Georgia, 'Times New Roman', serif` |
| `ui-serif` | Системный с засечками | `ui-serif, Georgia, serif` |
| `mono` | Моноширинный | `ui-monospace, 'SF Mono', Consolas, 'Liberation Mono', monospace` |

Под списком — подсказка: «Системные шрифты могут не иметь всех насыщенностей — браузер
подставит ближайшую».

**2. Типографика: заголовки**

| Контрол | Тип | Диапазон | Токены |
|---------|-----|----------|--------|
| H1: мобильный / десктоп | 2 × range | 1.5–6 rem, шаг 0.125 (умолч. 2.5 / 4.75) | `--font-size-h1: clamp(${min}rem, 5.2vw, ${max}rem)` |
| H2: мобильный / десктоп | 2 × range | 1.25–5 rem (умолч. 2 / 3.5) | `--font-size-h2: clamp(…, 4.2vw, …)` |
| H3: мобильный / десктоп | 2 × range | 1–3 rem (умолч. 1.375 / 1.875) | `--font-size-h3: clamp(…, 2.2vw, …)` |
| Подзаголовок (lg): мобильный / десктоп | 2 × range | 1–2.5 rem (умолч. 1.25 / 1.5) | `--font-size-lg: clamp(…, 1.8vw, …)` |
| Насыщенность заголовков | range | 300–900, шаг 100 (умолч. 800) | `--font-weight-heading` |
| Насыщенность подзаголовков | range | 300–900 (умолч. 700) | `--font-weight-title` |
| Трекинг заголовков | range | −0.06–0.06 em, шаг 0.005 (умолч. −0.02) | `--letter-spacing-heading`; `--letter-spacing-display` сдвигается на ту же разницу |
| Межстрочный: плотный / сжатый | 2 × range | 0.9–1.6, шаг 0.02 (умолч. 1.08 / 1.2) | `--line-height-tight`, `--line-height-snug` |

Значение `vw` в `clamp()` не настраивается — берётся из исходного токена. Если `min > max`,
не сохраняй некорректное значение: подтяни второй ползунок к первому и покажи это в `<output>`.

**3. Типографика: текст**

| Контрол | Тип | Диапазон | Токены |
|---------|-----|----------|--------|
| Размер основного текста | range | 0.875–1.25 rem, шаг 0.0625 (умолч. 1) | `--font-size-base` |
| Масштаб мелкого текста | range | 0.8–1.2 ×, шаг 0.05 (умолч. 1) | `--font-size-xs`, `--font-size-sm`, `--font-size-md` = исходное значение × масштаб |
| Межстрочный текста | range | 1.2–2, шаг 0.05 (умолч. 1.6) | `--line-height-base` |
| Насыщенность текста | range | 300–600 (умолч. 400) | `--font-weight-body` |
| Насыщенность интерфейса (кнопки, вкладки, подписи) | range | 300–700 (умолч. 500) | `--font-weight-ui` |
| Насыщенность акцентов | range | 400–800 (умолч. 600) | `--font-weight-strong` |

Размер шрифта корневого элемента (`html`) **не менять никогда**: от него зависят `rem`,
медиа-запросы в `em` и сама панель.

**4. Цвета**

Группа «Фоны»: `--color-bg-page`, `--color-bg-hero`, `--color-bg-surface`,
`--color-bg-surface-subtle`, `--color-bg-surface-hover`, `--color-bg-elevated`.

Группа «Текст»: `--color-text-primary`, `--color-text-secondary`, `--color-text-inverse`.

Группа «Акцент и кнопки»: `--color-accent`, `--color-accent-hover`, `--color-accent-active`,
`--color-focus-ring` + toggle «Подбирать hover и active автоматически» (по умолчанию выключен).
Когда включён: контролы hover/active получают `disabled`, а в CSS пишется
`--color-accent-hover: color-mix(in srgb, var(--color-accent), white 12%)` и
`--color-accent-active: color-mix(in srgb, var(--color-accent), black 25%)`.

Группа «Бренд и статусы»: `--color-brand-green`, `--color-brand-green-soft`, `--color-brand-star`,
`--color-danger`, `--color-danger-soft`, `--color-success`, `--color-success-soft`.

Группа «Рамки»: `--color-border`, `--color-border-strong`.

Подложка модалки: цвет (умолч. `#1b1b1d`) + прозрачность 0–1, шаг 0.02 (умолч. 0.56) →
`--color-bg-backdrop: rgb(R G B / a)`.

Переменные компонентов (`--btn-*`, `--card-*`…) в панель **не выносить**: они ссылаются на
базовые токены и меняются вместе с ними. Так соблюдается правило из
[css-component-vars.md](docs/specs/css-component-vars.md).

**5. Элементы интерфейса**

| Контрол | Тип | Диапазон | Токены |
|---------|-----|----------|--------|
| Скругление малое / среднее / большое | 3 × range | 0–2 rem, шаг 0.125 (умолч. 0.75 / 1.25 / 1.5) | `--radius-sm`, `--radius-md`, `--radius-lg` |
| Скругление кнопок | select | «Пилюля» (умолч., `var(--radius-pill)`), «Как малое» (`var(--radius-sm)`), «Квадратные» (`0`) | `--radius-btn` |
| Толщина рамок | range | 0–3 px, шаг 0.5 (умолч. 1) | `--border-width` |
| Регистр кнопок | select | ПРОПИСНЫЕ (`uppercase`, умолч.) / Как в тексте (`none`) | `--text-transform-caps` |
| Трекинг кнопок | range | 0–0.15 em, шаг 0.01 (умолч. 0.05) | `--letter-spacing-caps` |

**6. Отступы и сетка**

| Контрол | Тип | Диапазон | Токены |
|---------|-----|----------|--------|
| Плотность (множитель отступов) | range | 0.6–1.6 ×, шаг 0.05 (умолч. 1) | `--space-1` … `--space-10` = исходное значение × k |
| Отступ между секциями | range | 0.5–1.75 ×, шаг 0.05 (умолч. 1) | `--space-section: clamp(4k rem, 7.5k vw, 7k rem)` |
| Ширина контейнера (xl / 2xl) | 2 × range | 960–1440 px, шаг 20 (умолч. 1200 / 1320) | `--container-xl`, `--container-2xl` |

**7. Тени**

| Контрол | Тип | Диапазон | Эффект |
|---------|-----|----------|--------|
| Цвет тени | color | умолч. `#1b1b1d` | цвет всех теней |
| Сила | range | 0–3 ×, шаг 0.1 (умолч. 1) | множитель прозрачности (результат не больше 1) |
| Размер | range | 0.5–2 ×, шаг 0.1 (умолч. 1) | множитель смещения и размытия |

`build` пересобирает `--shadow-sm`, `--shadow-md`, `--shadow-lg`, `--drop-shadow-product`
из исходных параметров (`0 8px 24px` и `0.06`; `0 20px 45px` и `0.07`; `0 28px 64px` и `0.12`;
`drop-shadow(0 16px 24px …)` и `0.14`) в формате `0 ${y*size}px ${blur*size}px rgb(R G B / ${alpha*strength})`.
`--shadow-focus` не трогать — это доступность фокуса.

**8. Анимации**

| Контрол | Тип | Диапазон | Токены |
|---------|-----|----------|--------|
| Скорость переходов | range | 0–3 ×, шаг 0.25 (умолч. 1) | `--transition-fast: ${160*k}ms ease`, `--transition-base: ${240*k}ms ease` |

**9. Отладка** (в экспорт **не попадает**)

- toggle «Контуры блоков»: в отдельную вторую конструируемую таблицу пишется
  `body *:not(.tweaker, .tweaker *) { outline: 1px dashed rgb(214 69 69 / 0.35); outline-offset: -1px; }`.

**10. Контраст** (только чтение, обновляется при каждом изменении цвета)

Список пар — `CONTRAST_PAIRS` в конфиге:

| Пара | Текст / фон |
|------|-------------|
| Текст на странице | `text-primary` / `bg-page` |
| Вторичный текст на карточке | `text-secondary` / `bg-surface` |
| Вторичный текст на hero | `text-secondary` / `bg-hero` |
| Текст основной кнопки | `text-inverse` / `accent` |
| Ошибка | `danger` / `danger-soft` |
| Успех | `success` / `success-soft` |

Для каждой пары показывай `4.82 : 1 — AA` или `3.10 : 1 — ниже AA` (порог 4.5 по WCAG 2.1,
формула относительной яркости из спецификации). Статус передавай **текстом**, не только
цветом; плохой пункт получает класс `is-fail`.

### 2.5. Панель: разметка и поведение

Панель создаётся в JS через `document.createElement` из конфига (в `index.html` её нет —
гость не должен получать разметку инструмента). `innerHTML` не используется. Структура:

```html
<button class="tweaker-toggle" type="button" aria-expanded="false" aria-controls="tweaker">Твикер</button>

<aside class="tweaker" id="tweaker" aria-labelledby="tweaker-title" hidden>
    <header class="tweaker__header">
        <h2 class="tweaker__title" id="tweaker-title">Твикер дизайна</h2>
        <button class="tweaker__close" type="button" aria-label="Закрыть твикер">…svg…</button>
    </header>

    <div class="tweaker__toolbar"> <!-- кнопки, см. ниже --> </div>

    <form class="tweaker__form" data-tweaker-form novalidate>
        <details class="tweaker__group" data-tweaker-group="fonts" open>
            <summary class="tweaker__group-title">Шрифты</summary>
            <div class="tweaker__control">
                <label class="tweaker__label" for="tweaker-font-family-base">Шрифт текста</label>
                <select class="tweaker__select" id="tweaker-font-family-base" data-tweaker-control="font-family-base">…</select>
                <button class="tweaker__reset" type="button" data-tweaker-reset="font-family-base" aria-label="Сбросить: Шрифт текста">↺</button>
            </div>
            …
        </details>
    </form>
</aside>
```

- Иконки (закрыть, сброс) — SVG через `document.createElementNS`, с `aria-hidden="true"`;
  смысл кнопки — в `aria-label`.
- Форма **без** `data-form`, чтобы её не подхватил [form.js](assets/js/modules/form.js).
  Все кнопки — `type="button"`; на `submit` формы — `preventDefault()`.
- `id` полей — `tweaker-${control.id}`; у `range` `<output for="…">` показывает значение
  с единицей; подсказки связываются через `aria-describedby`.
- Показ/скрытие панели — атрибутом `hidden`; кнопка-переключатель меняет `aria-expanded`.
  `Escape` при фокусе внутри панели закрывает её и возвращает фокус на переключатель.
  При открытии фокус уходит на заголовок панели (`tabindex="-1"`) или первый контрол.
- Состояние открытия панели и раскрытых `<details>` сохраняется в `tweaker:v1:ui`.

Панель инструментов (`tweaker__toolbar`):

| Кнопка | Действие |
|--------|----------|
| Сравнить с исходным | Пока кнопка зажата (`pointerdown`/`pointerup`/`pointerleave`, а с клавиатуры — `keydown`/`keyup` для Space и Enter): `sheet.disabled = true`. `aria-pressed` отражает состояние |
| Сбросить всё | Без `confirm()` (запрещён): первое нажатие меняет текст на «Точно сбросить?» на 3 секунды, второе сбрасывает. Сохраняется отменой (см. ниже) |
| Отменить / Повторить | История до 50 состояний. Новый шаг записывается на `change`, а не на каждый `input` ползунка. `Ctrl+Z` / `Ctrl+Shift+Z` — только когда фокус внутри панели и не в текстовом поле |
| Копировать CSS | `navigator.clipboard.writeText(cssText)` в `try/catch`, результат — через `notify()` |
| Скачать CSS | `Blob` + временная `<a download="tweaker-tokens.css">`, `URL.revokeObjectURL` после клика |
| Экспорт / Импорт JSON | Экспорт — `{ version: 1, values }` в файл. Импорт — `<input type="file" accept="application/json">`, `JSON.parse` в `try/catch`, затем **обязательно** `sanitizeTweakerValues()` |
| Варианты | Поле «Название» + «Сохранить вариант»; список сохранённых с кнопками «Применить» и «Удалить». Хранятся в `tweaker:v1:snapshots`, максимум 20 |

Экспортируемый CSS:

```css
/* Tweaker export — 2026-12-09 14:30. Перенеси нужные строки в assets/css/base/vars.css */
:root {
    --color-accent: #2b4a3f;
    --font-size-h1: clamp(2.75rem, 5.2vw, 5.25rem);
}
```

Если изменений нет — в буфер не копировать, `notify('Изменений нет — экспортировать нечего', 'info')`.

### 2.6. Обновление в реальном времени

1. Один делегированный слушатель `input` на форме: прочитать значение контрола,
   привести к типу, записать в `values`.
2. Перерисовку планировать через `requestAnimationFrame` (не больше одной за кадр):
   `sheet.replaceSync(buildTweakerCss(values))`, обновить `<output>`, контраст, состояние
   кнопок сброса (кнопка сброса контрола видна только при отличии от умолчания — атрибут `hidden`).
3. Сохранение в `localStorage` — с задержкой 300 мс после последнего изменения.
4. `buildTweakerCss` — чистая функция: на вход значения, на выход строка. Никакого DOM.
5. Синхронизация `color` ↔ HEX-поле: при вводе в текстовое поле применять значение только
   если оно проходит `^#[0-9a-f]{6}$` (после `toLowerCase()`, допускается ввод без `#`);
   иначе показать ошибку у поля и не менять state.

### 2.7. Проверка данных (защита от сломанного состояния)

`sanitizeTweakerValues(raw)` вызывается для данных из `localStorage`, импорта и вариантов:

- неизвестные ключи отбрасываются;
- `color` — только `#rrggbb`;
- `range` — число, `Number.isFinite`, обрезается до `min…max` и шага;
- `select` — только `value` из списка опций;
- `toggle` — только boolean;
- `text` — проверка по `pattern` и `maxLength`;
- невалидное значение заменяется значением по умолчанию, в консоль — `console.warn` с ключом.

Так в `cssText` никогда не попадёт произвольная строка (защита от CSS-инъекции через
импортированный файл).

Отдельно при старте (только когда твикер включён): сравни `default` каждого простого
контрола с `getComputedStyle(document.documentElement).getPropertyValue(token).trim()`
до применения своих стилей. Расхождение — `console.warn('Tweaker: default mismatch', token, …)`.
Это ловит рассинхрон конфига и `vars.css`. Сравнивай только `color` и числовые токены
с простыми единицами, `clamp()` и составные значения пропускай.

### 2.8. Стили панели

- Блок `tweaker` в [tweaker.css](assets/css/blocks/tweaker.css), элементы — по BEM:
  `tweaker__header`, `__title`, `__close`, `__toolbar`, `__form`, `__group`, `__group-title`,
  `__control`, `__label`, `__range`, `__output`, `__color`, `__hex`, `__select`, `__reset`,
  `__hint`, `__contrast`, `__contrast-item`. Кнопка-переключатель — отдельный блок `tweaker-toggle`
  в том же файле. Не используй классы `.btn`, `.form__*`, `.card` — они меняются твикером.
- Базовые токены панели добавь в `vars.css` в блок `Base tokens` отдельной подгруппой
  `/* Tool (tweaker) — не редактируются твикером */`: `--color-tool-bg: #ffffff`,
  `--color-tool-surface: #f3f4f6`, `--color-tool-text: #1b1b1d`, `--color-tool-muted: #64646a`,
  `--color-tool-border: #d5d7dd`, `--color-tool-accent: #1b1b1d`, `--color-tool-danger: #d64545`,
  `--color-tool-success: #2f7d32`, `--font-family-tool: system-ui, -apple-system, 'Segoe UI', sans-serif`.
- Блок переменных компонента в `vars.css` — `/* tweaker */ :root { --tweaker-bg: var(--color-tool-bg); --tweaker-color: …; --tweaker-border-color: …; --tweaker-shadow: …; --tweaker-control-hover-bg: …; --tweaker-contrast-fail-color: var(--color-tool-danger); … }`.
  Только `--color-tool-*`, никаких `--color-bg-*` / `--color-text-*`.
- Внутри панели **не используй** токены, которые меняет твикер: `--space-*`, `--radius-*`,
  `--font-size-*`, `--font-weight-*`, `--line-height-*`, `--shadow-*`, `--border-width`,
  `--transition-*`. Размеры — в `rem` прямо в `tweaker.css` (это исключение для инструмента,
  `rem` безопасен, потому что размер шрифта `html` твикер не меняет). Тень панели —
  через `--tweaker-shadow` с «сырым» значением в подгруппе `Tool`.
- На `.tweaker` явно задай `font-family: var(--font-family-tool)`, `font-size: 0.875rem`,
  `line-height: 1.4`, `font-weight: 400`, `letter-spacing: normal`, `text-transform: none`,
  `color`, `background-color` — чтобы ничего не наследовалось с `body`.
- Положение: панель у **левого** края (справа внизу живут уведомления `notify`),
  `position: fixed; inset-block: 0; inset-inline-start: 0; width: min(22rem, 100vw);`,
  `z-index: var(--z-tweaker)`, своя прокрутка, `overscroll-behavior: contain`.
  Переключатель — `fixed`, снизу слева, не перекрывает `skip-link` и кнопки hero на 320px.
- Состояния: `hover`, `focus-visible` (заметное кольцо `--color-tool-accent`), `disabled`,
  `is-fail` у контраста. Учти `prefers-reduced-motion`: анимация открытия панели отключается.

### 2.9. Известное ограничение

Пока открыта модалка `<dialog>` (через `showModal()`), остальная страница, включая панель,
неактивна. Чтобы настроить вид модалки: открыть модалку → посмотреть → закрыть → поменять
в панели → открыть снова. Не пытайся это обойти (popover, перенос панели в диалог) —
опиши ограничение в документации модуля.

## Этап 3. Документация (обязательно по DoD)

1. Создай `docs/modules/tweaker.md` в духе [docs/modules/show-more.md](docs/modules/show-more.md):
   назначение, как включить и выключить, какие ключи `localStorage`, как добавить новый контрол
   (только через `TWEAKER_GROUPS`), почему конструируемая таблица стилей, изоляция панели
   токенами `--color-tool-*`, ограничение с `<dialog>`, как перенести результат в `vars.css`.
2. Добавь строку в таблицу «Модули» в [AGENTS.md](AGENTS.md).
3. В [README.md](README.md) — короткий раздел «Твикер дизайна»: `?tweaker` включает,
   `?tweaker=0` выключает.
4. Перенос выбранных значений в `vars.css` — **не часть задачи**: это отдельное решение пользователя.

Коммит: `feat: add design tweaker panel for live token editing`.

## Что НЕ делать

- Не подключать библиотеки (color pickers, Pickr, Tweakpane, lil-gui, dat.gui) и внешние шрифты.
- Не менять стили элементов напрямую (`element.style.*`), не писать inline-`style` в разметку,
  не использовать `innerHTML`, `alert`, `confirm`, `prompt`.
- Не добавлять тёмную тему, переключатель темы и `.dark-mode`: по
  [theming.md](docs/specs/theming.md) схема одна. Твикер может сделать фон тёмным —
  это эксперимент, а не тема.
- Не менять содержимое лендинга, тексты, структуру секций, [docs/design/direction.md](docs/design/direction.md).
- Не менять размер шрифта `html`.
- Не смешивать этап 1 (рефакторинг) и этап 2 (новая функция) в одном коммите.
- Не трогать `logo.css`, логику модалки, формы и `order-pickup.js`.

## Критерии приёмки

- [ ] Без `?tweaker` страница работает как раньше: нет кнопки, нет таблицы стилей, нет ошибок в консоли.
- [ ] После этапа 1 скриншоты до и после совпадают на 375px и 1440px.
- [ ] С `?tweaker` появляется кнопка, панель открывается и закрывается мышью, клавиатурой и `Escape`.
- [ ] Каждый контрол меняет лендинг при движении ползунка, без перезагрузки и без задержек.
- [ ] При значениях по умолчанию `buildTweakerCss()` возвращает пустой блок, страница не отличается от исходной.
- [ ] Значения сохраняются после перезагрузки; «Сбросить» у контрола и «Сбросить всё» возвращают исходный вид.
- [ ] «Сравнить с исходным» временно показывает исходный дизайн и возвращает изменённый.
- [ ] «Копировать CSS» и «Скачать CSS» дают корректный `:root { … }` только с изменёнными токенами; вставка его в конец `vars.css` даёт тот же вид, что в твикере.
- [ ] Импорт JSON с мусорными значениями (`"--x": "red; } body { display:none"`, `font-weight: 99999`, неизвестные ключи) не ломает страницу, мусор отбрасывается.
- [ ] Панель читаема при крайних значениях: шрифт заголовков 6rem, тёмный фон, плотность 0.6 и 1.6, рамки 0 и 3px.
- [ ] Контраст пересчитывается при смене цвета; плохие пары помечены текстом.
- [ ] Отмена и повтор работают; варианты сохраняются, применяются, удаляются.
- [ ] Панель доступна с клавиатуры, у всех полей есть `label`, фокус виден; нет горизонтальной прокрутки от 320px.
- [ ] Нет ошибок и предупреждений в консоли (кроме намеренных `Tweaker: default mismatch`, если найдены, — тогда исправь конфиг).
- [ ] Документация обновлена.

## Что проверить вручную

- Chrome, Firefox, Safari (включая iOS): `adoptedStyleSheets`, `color-mix()`, `<input type="color">`.
- Приватный режим Safari: твикер работает, хотя `localStorage` недоступен (без сохранения, с одним предупреждением).
- Открыть модалку заказа после изменения радиусов, теней и цвета подложки — изменения применились к ней.
- Шрифт заголовков «С засечками», текст — «Моноширинный»: заголовки секций, hero, карточки и модалка поменялись, логотип — нет.
- Режим «уменьшить движение» в ОС: панель открывается без анимации.

## Формат ответа

Как требует [AGENTS.md](AGENTS.md): план → изменённые файлы → реализация →
что проверить вручную → следующий логичный шаг. Отдельно приложи таблицу замен
из этапа 1 (файл, строка, было, стало).
