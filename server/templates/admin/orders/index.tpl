<div
	class="admin-workspace"
	data-orders-workspace
	data-order-fragment-base="/admin/orders/"
>
	<div class="admin-tabs" data-admin-tabs role="group" aria-label="Открытые вкладки"></div>

	<div class="admin-tabs__panels" data-admin-tab-panels>
		<div class="admin-tabs__panel" data-admin-tab-panel="orders">
			<section
				class="admin-section"
				aria-labelledby="orders-admin-title"
				data-live-orders
				data-live-url="/admin/live/orders"
				data-live-interval="<?= e((string) $liveIntervalMs) ?>"
			>
	<div class="admin-toolbar">
		<div>
			<h1 class="admin-toolbar__title" id="orders-admin-title">Заказы</h1>
			<p class="admin-toolbar__subtitle">
				<?= $onlyUpcoming ? 'Все предстоящие заказы (сортировка по времени получения).' : 'Заказы на выбранную дату (сортировка по времени получения).' ?>
			</p>
			<p class="admin-live-status" data-live-status aria-live="polite">
				Обновляется автоматически
			</p>
		</div>
		<div class="admin-toolbar__actions">
			<a
				class="admin-nav__link<?= $onlyUpcoming ? ' is-active' : '' ?>"
				href="/admin/orders<?= $statusFilter !== '' ? '?status=' . e(urlencode($statusFilter)) : '' ?>"<?= $onlyUpcoming ? ' aria-current="page"' : '' ?>
			>
				Все предстоящие
			</a>
			<a
				class="admin-nav__link<?= !$onlyUpcoming && $dateFilter === $todayYmd ? ' is-active' : '' ?>"
				href="/admin/orders?date=<?= e($todayYmd) ?><?= $statusFilter !== '' ? '&status=' . e(urlencode($statusFilter)) : '' ?>"<?= !$onlyUpcoming && $dateFilter === $todayYmd ? ' aria-current="page"' : '' ?>
			>
				Сегодня
			</a>
		</div>
	</div>

	<form class="admin-card admin-toolbar__filters" action="/admin/orders" method="get">
		<div class="form__field">
			<label class="form__label" for="orders-filter-date">Дата получения</label>
			<input
				class="form__input admin-toolbar__input"
				type="date"
				id="orders-filter-date"
				name="date"
				value="<?= e($dateFilter) ?>"
			/>
		</div>

		<div class="form__field">
			<label class="form__label" for="orders-filter-status">Статус</label>
			<select class="form__select admin-toolbar__input" id="orders-filter-status" name="status">
				<option value="">Все статусы</option>
<?php foreach ($statusLabels as $statusKey => $statusLabel): ?>
				<option value="<?= e($statusKey) ?>"<?= $statusFilter === $statusKey ? ' selected' : '' ?>>
					<?= e($statusLabel) ?>
				</option>
<?php endforeach; ?>
			</select>
		</div>

		<div class="admin-toolbar__filter-actions">
			<button class="btn btn--primary admin-table__btn" type="submit">Показать</button>
			<a class="btn btn--secondary admin-table__btn" href="/admin/orders">Сбросить</a>
		</div>
	</form>

	<p class="sr-only" data-live-announce aria-live="polite"></p>

	<div class="admin-card" data-live-empty<?= $orders !== [] ? ' hidden' : '' ?>>
		<p class="admin-card__label">По выбранному фильтру заказов нет.</p>
	</div>

	<div class="admin-table__wrap" data-live-table-wrap<?= $orders === [] ? ' hidden' : '' ?>>
		<table class="admin-table">
			<caption class="admin-table__caption">
				Найдено заказов: <span data-live-count><?= e((string) $count) ?></span>
			</caption>
			<thead class="admin-table__head">
				<tr>
					<th class="admin-table__cell admin-table__cell--head" scope="col">Время получения</th>
					<th class="admin-table__cell admin-table__cell--head" scope="col">Позиция и цена</th>
					<th class="admin-table__cell admin-table__cell--head" scope="col">Имя</th>
					<th class="admin-table__cell admin-table__cell--head" scope="col">Телефон</th>
					<th class="admin-table__cell admin-table__cell--head" scope="col">Комментарий</th>
					<th class="admin-table__cell admin-table__cell--head" scope="col">Статус</th>
					<th class="admin-table__cell admin-table__cell--head admin-table__cell--actions" scope="col">Действия</th>
				</tr>
			</thead>
			<tbody data-live-rows data-live-signature="<?= e($signature) ?>">
<?php foreach ($orders as $order): ?>
				<?= renderTemplate('components/admin-order-row', [
					'order' => $order,
					'statusLabels' => $statusLabels,
					'csrfToken' => $csrfToken,
					'returnDate' => $returnDate,
					'statusFilter' => $statusFilter,
				]) ?>
<?php endforeach; ?>
			</tbody>
		</table>
	</div>

	<template data-live-row-template>
		<?= renderTemplate('components/admin-order-row', [
			'order' => [
				'id' => 0,
				'status' => '',
				'pickupTimeLabel' => '',
				'pickupDateLabel' => '',
				'itemTitle' => '',
				'formattedPrice' => '',
				'categoryLabel' => '',
				'name' => '',
				'phone' => '',
				'phoneHref' => '',
				'note' => '',
			],
			'statusLabels' => $statusLabels,
			'csrfToken' => $csrfToken,
			'returnDate' => $returnDate,
			'statusFilter' => $statusFilter,
		]) ?>
	</template>
			</section>
		</div>
	</div>
</div>
