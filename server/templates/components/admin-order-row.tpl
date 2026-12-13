<?php
$orderId = (int) ($order['id'] ?? 0);
$orderStatus = (string) ($order['status'] ?? '');
$orderNote = (string) ($order['note'] ?? '');
$statusRowClass = in_array($orderStatus, ['new', 'done', 'cancelled'], true)
	? ' admin-table__row--status-' . $orderStatus
	: '';
?>
<tr class="admin-table__row<?= e($statusRowClass) ?>" data-order-id="<?= e((string) $orderId) ?>">
	<th class="admin-table__cell admin-table__cell--nowrap" scope="row">
		<a
			class="admin-table__link"
			data-field-href="orderHref"
			data-order-open
			data-order-id="<?= e((string) $orderId) ?>"
			href="/admin/orders/<?= e((string) $orderId) ?>"
		>
			<span class="admin-table__primary" data-field="pickupTimeLabel"><?= e((string) ($order['pickupTimeLabel'] ?? '')) ?></span>
		</a>
		<span class="admin-table__meta" data-field="pickupDateLabel"><?= e((string) ($order['pickupDateLabel'] ?? '')) ?></span>
	</th>
	<td class="admin-table__cell">
		<a
			class="admin-table__link"
			data-field-href="orderHref"
			data-order-open
			data-order-id="<?= e((string) $orderId) ?>"
			href="/admin/orders/<?= e((string) $orderId) ?>"
		>
			<span class="admin-table__primary" data-field="itemTitle"><?= e((string) ($order['itemTitle'] ?? '')) ?></span>
		</a>
		<span class="admin-table__meta">
			<span data-field="formattedPrice"><?= e((string) ($order['formattedPrice'] ?? '')) ?></span> · <span data-field="categoryLabel"><?= e((string) ($order['categoryLabel'] ?? '')) ?></span>
		</span>
	</td>
	<td class="admin-table__cell" data-field="name"><?= e((string) ($order['name'] ?? '')) ?></td>
	<td class="admin-table__cell admin-table__cell--nowrap">
		<a class="admin-table__link" data-field="phone" data-field-href="phoneHref" href="<?= e((string) ($order['phoneHref'] ?? '')) ?>">
			<?= e((string) ($order['phone'] ?? '')) ?>
		</a>
	</td>
	<td class="admin-table__cell">
		<span class="admin-table__text" data-field="note"><?= $orderNote !== '' ? e($orderNote) : '—' ?></span>
	</td>
	<td class="admin-table__cell">
		<form
			class="admin-table__status-form"
			action="/admin/orders/<?= e((string) $orderId) ?>/status"
			method="post"
			data-order-status-form
		>
			<input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>" />
			<input type="hidden" name="return_date" value="<?= e($returnDate) ?>" />
			<input type="hidden" name="return_status" value="<?= e($statusFilter) ?>" />
			<label class="sr-only" for="order-status-<?= e((string) $orderId) ?>" data-order-status-label>
				Статус заказа №<?= e((string) $orderId) ?>
			</label>
			<select
				class="form__select admin-table__select"
				id="order-status-<?= e((string) $orderId) ?>"
				name="status"
				data-initial-status="<?= e($orderStatus) ?>"
				data-order-status-select
			>
<?php foreach ($statusLabels as $statusKey => $statusLabel): ?>
				<option value="<?= e($statusKey) ?>"<?= $orderStatus === $statusKey ? ' selected' : '' ?>>
					<?= e($statusLabel) ?>
				</option>
<?php endforeach; ?>
			</select>
			<button class="btn btn--secondary admin-table__btn" type="submit">Сохранить</button>
		</form>
	</td>
	<td class="admin-table__cell admin-table__cell--actions">
		<a
			class="btn btn--secondary admin-table__btn admin-table__btn--compact"
			data-field-href="orderHref"
			data-order-open
			data-order-id="<?= e((string) $orderId) ?>"
			href="/admin/orders/<?= e((string) $orderId) ?>"
		>
			Открыть
		</a>
	</td>
</tr>
