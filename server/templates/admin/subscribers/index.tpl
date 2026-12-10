<section class="admin-section" aria-labelledby="subscribers-admin-title">
	<div class="admin-toolbar">
		<div>
			<h1 class="admin-toolbar__title" id="subscribers-admin-title">Подписчики</h1>
			<p class="admin-toolbar__subtitle">Гости, оставившие почту ради промокода на первый кофе, новые сверху.</p>
		</div>
		<div class="admin-toolbar__actions">
			<a class="btn btn--primary" href="/admin/subscribers/export<?= $statusFilter !== '' ? '?status=' . e($statusFilter) : '' ?>">Экспорт CSV</a>
		</div>
	</div>

	<nav class="admin-toolbar__tabs" aria-label="Фильтр подписчиков по статусу">
		<ul class="admin-toolbar__tab-list">
			<li>
				<a
					class="admin-nav__link<?= $statusFilter === '' ? ' is-active' : '' ?>"
					href="/admin/subscribers"<?= $statusFilter === '' ? ' aria-current="page"' : '' ?>
				>
					Все (<?= e((string) ($statusCounts['all'] ?? 0)) ?>)
				</a>
			</li>
<?php foreach ($filterLabels as $filterKey => $filterLabel): ?>
			<li>
				<a
					class="admin-nav__link<?= $statusFilter === $filterKey ? ' is-active' : '' ?>"
					href="/admin/subscribers?status=<?= e($filterKey) ?>"<?= $statusFilter === $filterKey ? ' aria-current="page"' : '' ?>
				>
					<?= e($filterLabel) ?> (<?= e((string) ($statusCounts[$filterKey] ?? 0)) ?>)
				</a>
			</li>
<?php endforeach; ?>
		</ul>
	</nav>

<?php if ($subscribers === []): ?>
	<div class="admin-card">
		<p class="admin-card__label">Подписчиков по выбранному фильтру нет.</p>
	</div>
<?php else: ?>
	<div class="admin-table__wrap">
		<table class="admin-table">
			<caption class="admin-table__caption">
				Найдено подписчиков: <?= e((string) count($subscribers)) ?>
			</caption>
			<thead class="admin-table__head">
				<tr>
					<th class="admin-table__cell admin-table__cell--head" scope="col">Email</th>
					<th class="admin-table__cell admin-table__cell--head" scope="col">Статус</th>
					<th class="admin-table__cell admin-table__cell--head" scope="col">Дата подписки</th>
				</tr>
			</thead>
			<tbody>
<?php foreach ($subscribers as $subscriber): ?>
				<tr class="admin-table__row">
					<th class="admin-table__cell" scope="row">
						<a class="admin-table__link" href="mailto:<?= e((string) $subscriber['email']) ?>">
							<?= e((string) $subscriber['email']) ?>
						</a>
					</th>
					<td class="admin-table__cell admin-table__cell--nowrap">
<?php if ($subscriber['is_active']): ?>
						<span class="admin-table__badge admin-table__badge--published"><?= e((string) $subscriber['status_label']) ?></span>
<?php else: ?>
						<span class="admin-table__badge admin-table__badge--hidden"><?= e((string) $subscriber['status_label']) ?></span>
<?php endif; ?>
					</td>
					<td class="admin-table__cell admin-table__cell--nowrap">
						<?= e((string) $subscriber['created_label']) ?>
					</td>
				</tr>
<?php endforeach; ?>
			</tbody>
		</table>
	</div>
<?php endif; ?>
</section>
