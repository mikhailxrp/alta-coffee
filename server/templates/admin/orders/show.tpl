<div
	class="admin-workspace"
	data-orders-workspace
	data-order-fragment-base="/admin/orders/"
	data-current-order-id="<?= e((string) $order['id']) ?>"
	data-current-order-label="Заказ №<?= e((string) $order['id']) ?>"
>
	<div class="admin-tabs" data-admin-tabs role="group" aria-label="Открытые вкладки"></div>

	<div class="admin-tabs__panels" data-admin-tab-panels>
		<div class="admin-tabs__panel" data-admin-tab-panel="order-<?= e((string) $order['id']) ?>">
<section class="admin-section" aria-labelledby="order-detail-title-<?= e((string) $order['id']) ?>">
	<div class="admin-toolbar">
		<div>
			<h1 class="admin-toolbar__title" id="order-detail-title-<?= e((string) $order['id']) ?>">Заказ №<?= e((string) $order['id']) ?></h1>
			<p class="admin-toolbar__subtitle">
				<?= e((string) $order['status_label']) ?> · создан <?= e((string) $order['created_label']) ?>
			</p>
		</div>
		<div class="admin-toolbar__actions">
			<a class="btn btn--secondary" href="/admin/orders">К заказам</a>
		</div>
	</div>

	<div class="admin-card">
		<dl class="admin-order">
			<div class="admin-order__field">
				<dt class="admin-order__label">Получение</dt>
				<dd class="admin-order__value admin-order__value--strong">
					<?= e((string) $order['pickup_date_label']) ?>, <?= e((string) $order['pickup_time_label']) ?>
				</dd>
			</div>

			<div class="admin-order__field">
				<dt class="admin-order__label">Позиция</dt>
				<dd class="admin-order__value"><?= e((string) $order['item_title']) ?></dd>
			</div>

			<div class="admin-order__field">
				<dt class="admin-order__label">Цена и категория</dt>
				<dd class="admin-order__value">
					<?= e((string) $order['formatted_price']) ?> · <?= e((string) $order['category_label']) ?>
				</dd>
			</div>

			<div class="admin-order__field">
				<dt class="admin-order__label">Имя гостя</dt>
				<dd class="admin-order__value"><?= e((string) $order['name']) ?></dd>
			</div>

			<div class="admin-order__field">
				<dt class="admin-order__label">Телефон</dt>
				<dd class="admin-order__value">
					<a class="admin-table__link" href="<?= e((string) $order['phone_href']) ?>"><?= e((string) $order['phone']) ?></a>
				</dd>
			</div>

			<div class="admin-order__field">
				<dt class="admin-order__label">Пожелание гостя</dt>
				<dd class="admin-order__value">
					<span class="admin-table__text"><?= e((string) $order['note']) ?></span>
				</dd>
			</div>

			<div class="admin-order__field">
				<dt class="admin-order__label">Создан</dt>
				<dd class="admin-order__value"><?= e((string) $order['created_label']) ?></dd>
			</div>

			<div class="admin-order__field">
				<dt class="admin-order__label">Обновлён</dt>
				<dd class="admin-order__value"><?= e((string) $order['updated_label']) ?></dd>
			</div>
		</dl>

		<form
			class="admin-table__status-form"
			action="/admin/orders/<?= e((string) $order['id']) ?>/status"
			method="post"
		>
			<input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>" />
			<input type="hidden" name="return_to" value="detail" />
			<label class="sr-only" for="order-status-detail-<?= e((string) $order['id']) ?>">Статус заказа №<?= e((string) $order['id']) ?></label>
			<select class="form__select admin-table__select" id="order-status-detail-<?= e((string) $order['id']) ?>" name="status">
<?php foreach ($statusLabels as $statusKey => $statusLabel): ?>
				<option value="<?= e($statusKey) ?>"<?= (string) $order['status'] === $statusKey ? ' selected' : '' ?>>
					<?= e($statusLabel) ?>
				</option>
<?php endforeach; ?>
			</select>
			<button class="btn btn--secondary admin-table__btn" type="submit">Сохранить статус</button>
		</form>
	</div>
</section>

<section class="admin-section" id="order-comments-<?= e((string) $order['id']) ?>" aria-labelledby="order-comments-title-<?= e((string) $order['id']) ?>">
	<div class="admin-toolbar">
		<div>
			<h2 class="admin-toolbar__title" id="order-comments-title-<?= e((string) $order['id']) ?>">Комментарии</h2>
			<p class="admin-toolbar__subtitle">
				Видны только администраторам. Всего: <?= e((string) count($comments)) ?>.
			</p>
		</div>
	</div>

<?php if ($comments === []): ?>
	<div class="admin-card">
		<p class="admin-card__label">Комментариев пока нет.</p>
	</div>
<?php else: ?>
	<div class="admin-order__comments">
<?php foreach ($comments as $comment): ?>
		<article class="admin-order__comment">
			<div class="admin-order__comment-head">
				<span class="admin-order__comment-author"><?= e((string) $comment['author']) ?></span>
				<span class="admin-order__comment-date"><?= e((string) $comment['created_label']) ?></span>
			</div>
			<p class="admin-order__comment-text"><?= e((string) $comment['body']) ?></p>
		</article>
<?php endforeach; ?>
	</div>
<?php endif; ?>

	<form class="form admin-order__form" action="/admin/orders/<?= e((string) $order['id']) ?>/comment" method="post">
		<input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>" />
		<div class="form__field">
			<label class="form__label" for="order-comment-body-<?= e((string) $order['id']) ?>">Новый комментарий</label>
			<textarea
				class="form__textarea"
				id="order-comment-body-<?= e((string) $order['id']) ?>"
				name="body"
				rows="4"
				maxlength="1000"
				required
				aria-describedby="order-comment-hint-<?= e((string) $order['id']) ?>"
			></textarea>
			<p class="form__hint" id="order-comment-hint-<?= e((string) $order['id']) ?>">
				До 1000 символов. Комментарий увидит только администратор.
			</p>
		</div>
		<div class="admin-toolbar__actions">
			<button class="btn btn--primary" type="submit">Добавить комментарий</button>
		</div>
	</form>
</section>
		</div>
	</div>
</div>
