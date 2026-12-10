<section class="admin-section" aria-labelledby="orders-admin-title">
	<div class="admin-toolbar">
		<div>
			<h1 class="admin-toolbar__title" id="orders-admin-title">Заказы</h1>
			<p class="admin-toolbar__subtitle">
				<?= $onlyUpcoming ? 'Все предстоящие заказы (сортировка по времени получения).' : 'Заказы на выбранную дату (сортировка по времени получения).' ?>
			</p>
		</div>
		<div class="admin-toolbar__actions">
			<a
				class="admin-nav__link<?= !$onlyUpcoming && $dateFilter === $todayYmd ? ' is-active' : '' ?>"
				href="/admin/orders<?= $statusFilter !== '' ? '?status=' . e(urlencode($statusFilter)) : '' ?>"
			>
				Сегодня
			</a>
			<a
				class="admin-nav__link<?= $onlyUpcoming ? ' is-active' : '' ?>"
				href="/admin/orders?date=upcoming<?= $statusFilter !== '' ? '&status=' . e(urlencode($statusFilter)) : '' ?>"
			>
				Все предстоящие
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

<?php if ($orders === []): ?>
	<div class="admin-card">
		<p class="admin-card__label">По выбранному фильтру заказов нет.</p>
	</div>
<?php else: ?>
	<div class="admin-table__wrap">
		<table class="admin-table">
			<caption class="admin-table__caption">
				Найдено заказов: <?= e((string) count($orders)) ?>
			</caption>
			<thead class="admin-table__head">
				<tr>
					<th class="admin-table__cell admin-table__cell--head" scope="col">Время получения</th>
					<th class="admin-table__cell admin-table__cell--head" scope="col">Позиция и цена</th>
					<th class="admin-table__cell admin-table__cell--head" scope="col">Имя</th>
					<th class="admin-table__cell admin-table__cell--head" scope="col">Телефон</th>
					<th class="admin-table__cell admin-table__cell--head" scope="col">Комментарий</th>
					<th class="admin-table__cell admin-table__cell--head" scope="col">Статус</th>
				</tr>
			</thead>
			<tbody>
<?php foreach ($orders as $order): ?>
				<tr class="admin-table__row">
					<th class="admin-table__cell admin-table__cell--nowrap" scope="row">
						<span class="admin-table__primary"><?= e((string) $order['pickup_time_label']) ?></span>
						<span class="admin-table__meta"><?= e((string) $order['pickup_date_label']) ?></span>
					</th>
					<td class="admin-table__cell">
						<span class="admin-table__primary"><?= e((string) $order['item_title']) ?></span>
						<span class="admin-table__meta">
							<?= e((string) $order['formatted_price']) ?> · <?= e((string) $order['category_label']) ?>
						</span>
					</td>
					<td class="admin-table__cell"><?= e((string) $order['name']) ?></td>
					<td class="admin-table__cell admin-table__cell--nowrap">
						<a class="admin-table__link" href="<?= e((string) $order['phone_href']) ?>">
							<?= e((string) $order['phone']) ?>
						</a>
					</td>
					<td class="admin-table__cell">
						<span class="admin-table__text"><?= (string) $order['note'] !== '' ? e((string) $order['note']) : '—' ?></span>
					</td>
					<td class="admin-table__cell">
						<form
							class="admin-table__status-form"
							action="/admin/orders/<?= e((string) $order['id']) ?>/status"
							method="post"
						>
							<input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>" />
							<input type="hidden" name="return_date" value="<?= e($returnDate) ?>" />
							<input type="hidden" name="return_status" value="<?= e($statusFilter) ?>" />
							<label class="sr-only" for="order-status-<?= e((string) $order['id']) ?>">
								Статус заказа №<?= e((string) $order['id']) ?>
							</label>
							<select
								class="form__select admin-table__select"
								id="order-status-<?= e((string) $order['id']) ?>"
								name="status"
							>
<?php foreach ($statusLabels as $statusKey => $statusLabel): ?>
								<option value="<?= e($statusKey) ?>"<?= (string) $order['status'] === $statusKey ? ' selected' : '' ?>>
									<?= e($statusLabel) ?>
								</option>
<?php endforeach; ?>
							</select>
							<button class="btn btn--secondary admin-table__btn" type="submit">Сохранить</button>
						</form>
					</td>
				</tr>
<?php endforeach; ?>
			</tbody>
		</table>
	</div>
<?php endif; ?>
</section>
