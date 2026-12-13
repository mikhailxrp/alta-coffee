<section class="admin-section" aria-labelledby="database-title">
	<div class="admin-toolbar">
		<div>
			<h1 class="admin-toolbar__title" id="database-title">База данных</h1>
			<p class="admin-toolbar__subtitle">
				Версия схемы, миграции и файл SQLite.
			</p>
		</div>
	</div>

	<?= renderTemplate('components/admin-database-tabs', ['activeTab' => 'status']) ?>

<?php if ($notices !== []): ?>
	<div class="admin-section__notices" role="status" aria-live="polite" data-admin-flash-list>
<?php foreach ($notices as $notice): ?>
		<div
			class="notify notify--<?= e((string) $notice['type']) ?> notify--dismissible"
			data-admin-flash
			data-flash-type="<?= e((string) $notice['type']) ?>"
		>
			<p class="notify__text"><?= e((string) $notice['message']) ?></p>
			<button
				class="notify__close"
				type="button"
				aria-label="Закрыть уведомление"
				data-admin-flash-close
			>
				<svg
					aria-hidden="true"
					focusable="false"
					width="16"
					height="16"
					viewBox="0 0 24 24"
					fill="none"
					stroke="currentColor"
					stroke-width="2"
					stroke-linecap="round"
				>
					<path d="M18 6 6 18M6 6l12 12"></path>
				</svg>
			</button>
		</div>
<?php endforeach; ?>
	</div>
<?php endif; ?>

	<ul class="admin-card__grid">
		<li>
			<article class="admin-card admin-card--stat">
				<h2 class="admin-card__label">Версия БД</h2>
				<p class="admin-card__metric"><?= e($databaseVersionLabel) ?></p>
				<p class="admin-card__hint">Номер последней применённой миграции.</p>
			</article>
		</li>

		<li>
			<article class="admin-card admin-card--stat">
				<h2 class="admin-card__label">Таблиц</h2>
				<p class="admin-card__metric"><?= e((string) $tablesCount) ?></p>
				<p class="admin-card__hint">Без служебных таблиц SQLite.</p>
			</article>
		</li>

		<li>
			<article class="admin-card admin-card--stat">
				<h2 class="admin-card__label">Размер файла</h2>
				<p class="admin-card__metric"><?= e($databaseSizeLabel) ?></p>
				<p class="admin-card__path"><?= e($databasePath) ?></p>
			</article>
		</li>
	</ul>
</section>

<section class="admin-section" aria-labelledby="database-migrations-title">
	<div class="admin-toolbar">
		<div>
			<h2 class="admin-toolbar__title" id="database-migrations-title">Миграции</h2>
			<p class="admin-toolbar__subtitle">
				Применено <?= e((string) $appliedCount) ?> из <?= e((string) $totalCount) ?>.
			</p>
		</div>
	</div>

	<div class="admin-table__wrap">
		<table class="admin-table">
			<caption class="admin-table__caption">
				Версия БД — номер последней применённой миграции.
			</caption>
			<thead class="admin-table__head">
				<tr>
					<th class="admin-table__cell admin-table__cell--head" scope="col">№</th>
					<th class="admin-table__cell admin-table__cell--head" scope="col">Миграция</th>
					<th class="admin-table__cell admin-table__cell--head" scope="col">Статус</th>
					<th class="admin-table__cell admin-table__cell--head" scope="col">Применена</th>
				</tr>
			</thead>
			<tbody>
<?php foreach ($migrations as $migration): ?>
				<tr class="admin-table__row">
					<td class="admin-table__cell admin-table__cell--nowrap">
						<?= e((string) $migration['number_label']) ?>
					</td>
					<th class="admin-table__cell" scope="row">
						<span class="admin-table__primary"><?= e((string) $migration['title']) ?></span>
<?php if ((string) $migration['description'] !== ''): ?>
						<span class="admin-table__meta"><?= e((string) $migration['description']) ?></span>
<?php endif; ?>
						<span class="admin-table__meta"><?= e((string) $migration['name']) ?></span>
					</th>
					<td class="admin-table__cell admin-table__cell--nowrap">
<?php if ($migration['is_missing']): ?>
						<span class="admin-table__badge admin-table__badge--danger">Файл не найден</span>
<?php elseif ($migration['is_applied']): ?>
						<span class="admin-table__badge admin-table__badge--published">Применена</span>
<?php else: ?>
						<span class="admin-table__badge admin-table__badge--hidden">Не применена</span>
<?php endif; ?>
					</td>
					<td class="admin-table__cell admin-table__cell--nowrap">
<?php if ((string) $migration['applied_at_label'] !== ''): ?>
						<?= e((string) $migration['applied_at_label']) ?>
<?php else: ?>
						<span class="admin-table__meta">—</span>
<?php endif; ?>
					</td>
				</tr>
<?php endforeach; ?>
			</tbody>
		</table>
	</div>
</section>
