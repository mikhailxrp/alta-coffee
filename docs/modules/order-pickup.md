# Выбор времени получения заказа

Модуль `assets/js/modules/order-pickup.js` (экспортирует `initOrderPickup()`) управляет
выбором дня и времени в модальной форме заказа `#order-modal` по правилам из
[order-pickup.md](../product/logic/order-pickup.md). Стили — блок `pickup`
(`assets/css/blocks/pickup.css`, переменные `--pickup-*` в `vars.css`).

## Интерфейс

Вместо нативных `<input type="date">` и `<select>` — плашки на radio-кнопках:

- **День** (`pickup_date`) — 8 плашек «сегодня / завтра / пт» с числом, сетка 4×2.
  Для напитков группа скрыта атрибутом `hidden`, единственный вариант — сегодня.
- **Час** (`pickup_hour`) — плашки 08–20; часы без свободных слотов `disabled`.
- **Минуты** (`pickup_minute`) — `:00 :15 :30 :45`; прошедшие для выбранного часа `disabled`.
- **Итог** (`data-pickup-summary`) — «Заберёшь сегодня в 12:30».

Скрытое поле `pickup_time` (`HH:MM`) собирается из часа и минут — его и читают
`form.js` и будущий сервер. `pickup_hour` и `pickup_minute` нужны только интерфейсу.
Навигация стрелками внутри группы — нативная для radio; плашки обновляются на месте,
поэтому фокус не теряется. По умолчанию выбран ближайший доступный слот.

## JS-хуки (`data-*`)

- `data-order-category` — на кнопках витрины (`drinks`, `beans`, `merch`);
- `data-order-pickup` — на форме заказа;
- `data-order-category-input` — скрытое поле `category`;
- `data-order-desc` — описание модального окна (`textContent` по категории);
- `data-pickup-time` — скрытое поле `pickup_time`;
- `data-pickup-date-field` — `<fieldset>` выбора дня;
- `data-pickup-days`, `data-pickup-hours`, `data-pickup-minutes` — контейнеры плашек;
- `data-pickup-summary`, `data-pickup-hint`, `data-pickup-error` — итог, подсказка, ошибка.

## Связь с `modal.js` и `form.js`

- **`modal.js` → `order-pickup.js`:** при открытии диалога `modal.js` переносит
  `data-order-category` в `[data-order-category-input]` и генерирует на `<dialog>`
  событие `modal:open`. Модуль сбрасывает выбор и строит плашки от ближайшего слота.
- **`form.js` → `order-pickup.js`:** перед валидацией `form.js` генерирует на форме
  отменяемое событие `form:before-validate`. Модуль пересчитывает слоты по текущему
  времени. Если выбранный слот уже прошёл — выбирает ближайший, пишет ошибку
  в `data-pickup-error` и отменяет отправку. Если для напитков слотов на сегодня нет —
  плашки и кнопка отправки заблокированы, отправка отменяется.
- `form.js` формирует сообщение об успехе из `pickup_date` и `pickup_time` через `FormData`.
