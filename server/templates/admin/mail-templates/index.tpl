<section class="admin-section" aria-labelledby="mail-templates-title">
	<div class="admin-toolbar">
		<div>
			<h1 class="admin-toolbar__title" id="mail-templates-title">Шаблоны писем</h1>
			<p class="admin-toolbar__subtitle">Готовые заготовки для рассылок. Правка шаблона не меняет уже созданные рассылки.</p>
		</div>
		<div class="admin-toolbar__actions">
			<a class="btn btn--primary" href="/admin/mail-templates/new?style=plain">Новый шаблон</a>
		</div>
	</div>

	<?= renderTemplate('components/admin-newsletter-tabs', ['activeTab' => 'mail-templates']) ?>

	<div class="admin-toolbar__tabs">
		<ul class="admin-toolbar__tab-list">
<?php foreach ($styleLabels as $styleKey => $styleLabel): ?>
			<li>
				<a class="btn btn--secondary admin-table__btn" href="/admin/mail-templates/new?style=<?= e($styleKey) ?>">
					Создать: <?= e($styleLabel) ?>
				</a>
			</li>
<?php endforeach; ?>
		</ul>
	</div>

<?php if ($templates === []): ?>
	<div class="admin-card">
		<p class="admin-card__label">Шаблонов пока нет.</p>
	</div>
<?php else: ?>
	<div class="admin-table__wrap">
		<table class="admin-table">
			<caption class="admin-table__caption">
				Всего шаблонов: <?= e((string) count($templates)) ?>
			</caption>
			<thead class="admin-table__head">
				<tr>
					<th class="admin-table__cell admin-table__cell--head admin-table__cell--title" scope="col">Название</th>
					<th class="admin-table__cell admin-table__cell--head admin-table__cell--fit" scope="col">Стиль</th>
					<th class="admin-table__cell admin-table__cell--head admin-table__cell--fit" scope="col">Тип</th>
					<th class="admin-table__cell admin-table__cell--head admin-table__cell--fit" scope="col">Изменён</th>
					<th class="admin-table__cell admin-table__cell--head admin-table__cell--actions" scope="col">Действия</th>
				</tr>
			</thead>
			<tbody>
<?php foreach ($templates as $template): ?>
				<tr class="admin-table__row">
					<th class="admin-table__cell admin-table__cell--title" scope="row">
						<span class="admin-table__primary"><?= e((string) $template['name']) ?></span>
						<span class="admin-table__meta"><?= e((string) $template['subject']) ?></span>
					</th>
					<td class="admin-table__cell admin-table__cell--nowrap">
						<?= e((string) $template['style_label']) ?>
					</td>
					<td class="admin-table__cell admin-table__cell--nowrap">
<?php if ((int) $template['is_system'] === 1): ?>
						<span class="admin-table__badge admin-table__badge--info">Системный</span>
<?php else: ?>
						<span class="admin-table__badge admin-table__badge--hidden">Свой</span>
<?php endif; ?>
					</td>
					<td class="admin-table__cell admin-table__cell--nowrap">
						<?= e((string) $template['updated_label']) ?>
					</td>
					<td class="admin-table__cell admin-table__cell--actions">
						<div class="admin-table__actions admin-table__actions--end">
							<a
								class="btn btn--secondary admin-table__btn admin-table__btn--compact"
								href="/admin/mail-templates/<?= e((string) $template['id']) ?>/edit"
							>
								Изменить
							</a>

							<form
								class="admin-table__inline-form"
								action="/admin/mail-templates/<?= e((string) $template['id']) ?>/duplicate"
								method="post"
							>
								<input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>" />
								<button class="btn btn--secondary admin-table__btn admin-table__btn--compact" type="submit">
									Копировать
								</button>
							</form>

<?php if ((int) $template['is_system'] === 0): ?>
							<form
								class="admin-table__inline-form"
								action="/admin/mail-templates/<?= e((string) $template['id']) ?>/delete"
								method="post"
								data-confirm-message="Удалить шаблон «<?= e((string) $template['name']) ?>»? Это действие нельзя отменить."
							>
								<input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>" />
								<button class="btn btn--secondary admin-table__btn admin-table__btn--compact admin-table__btn--danger" type="submit">
									Удалить
								</button>
							</form>
<?php endif; ?>
						</div>
					</td>
				</tr>
<?php endforeach; ?>
			</tbody>
		</table>
	</div>
<?php endif; ?>
</section>
