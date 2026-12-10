<section class="admin-section" aria-labelledby="questions-admin-title">
	<div class="admin-toolbar">
		<div>
			<h1 class="admin-toolbar__title" id="questions-admin-title">Вопросы</h1>
			<p class="admin-toolbar__subtitle">Обращения гостей из формы «Спросить бариста», новые сверху.</p>
		</div>
	</div>

	<nav class="admin-toolbar__tabs" aria-label="Фильтр вопросов по статусу">
		<ul class="admin-toolbar__tab-list">
			<li>
				<a
					class="admin-nav__link<?= $statusFilter === '' ? ' is-active' : '' ?>"
					href="/admin/questions"<?= $statusFilter === '' ? ' aria-current="page"' : '' ?>
				>
					Все (<?= e((string) ($statusCounts['all'] ?? 0)) ?>)
				</a>
			</li>
<?php foreach ($statusLabels as $statusKey => $statusLabel): ?>
			<li>
				<a
					class="admin-nav__link<?= $statusFilter === $statusKey ? ' is-active' : '' ?>"
					href="/admin/questions?status=<?= e($statusKey) ?>"<?= $statusFilter === $statusKey ? ' aria-current="page"' : '' ?>
				>
					<?= e($statusLabel) ?> (<?= e((string) ($statusCounts[$statusKey] ?? 0)) ?>)
				</a>
			</li>
<?php endforeach; ?>
		</ul>
	</nav>

<?php if ($questions === []): ?>
	<div class="admin-card">
		<p class="admin-card__label">Вопросов по выбранному фильтру нет.</p>
	</div>
<?php else: ?>
	<div class="admin-table__wrap">
		<table class="admin-table">
			<caption class="admin-table__caption">
				Найдено вопросов: <?= e((string) count($questions)) ?>
			</caption>
			<thead class="admin-table__head">
				<tr>
					<th class="admin-table__cell admin-table__cell--head" scope="col">Дата</th>
					<th class="admin-table__cell admin-table__cell--head" scope="col">Гость и контакт</th>
					<th class="admin-table__cell admin-table__cell--head" scope="col">Вопрос</th>
					<th class="admin-table__cell admin-table__cell--head" scope="col">Статус</th>
				</tr>
			</thead>
			<tbody>
<?php foreach ($questions as $question): ?>
				<tr class="admin-table__row">
					<td class="admin-table__cell admin-table__cell--nowrap">
						<?= e((string) $question['created_label']) ?>
					</td>
					<th class="admin-table__cell" scope="row">
						<span class="admin-table__primary"><?= e((string) $question['name']) ?></span>
<?php if ($question['is_email_contact']): ?>
						<a class="admin-table__meta admin-table__link" href="mailto:<?= e((string) $question['contact']) ?>">
							<?= e((string) $question['contact']) ?>
						</a>
<?php else: ?>
						<span class="admin-table__meta"><?= e((string) $question['contact']) ?></span>
<?php endif; ?>
					</th>
					<td class="admin-table__cell">
						<span class="admin-table__text"><?= e((string) $question['message']) ?></span>
					</td>
					<td class="admin-table__cell">
						<form
							class="admin-table__status-form"
							action="/admin/questions/<?= e((string) $question['id']) ?>/status"
							method="post"
						>
							<input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>" />
							<input type="hidden" name="return_status" value="<?= e($statusFilter) ?>" />
							<label class="sr-only" for="question-status-<?= e((string) $question['id']) ?>">
								Статус вопроса №<?= e((string) $question['id']) ?>
							</label>
							<select
								class="form__select admin-table__select"
								id="question-status-<?= e((string) $question['id']) ?>"
								name="status"
							>
<?php foreach ($statusLabels as $statusKey => $statusLabel): ?>
								<option value="<?= e($statusKey) ?>"<?= (string) $question['status'] === $statusKey ? ' selected' : '' ?>>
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
