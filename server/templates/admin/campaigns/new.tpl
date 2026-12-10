<section class="admin-section" aria-labelledby="campaign-new-title">
	<div class="admin-toolbar">
		<div>
			<h1 class="admin-toolbar__title" id="campaign-new-title">Новая рассылка</h1>
			<p class="admin-toolbar__subtitle">Выбери шаблон: рассылка скопирует его поля, и дальше её можно править отдельно.</p>
		</div>
		<div class="admin-toolbar__actions">
			<a class="btn btn--secondary" href="/admin/campaigns">К списку рассылок</a>
		</div>
	</div>

	<?= renderTemplate('components/admin-newsletter-tabs', ['activeTab' => 'campaigns']) ?>

<?php if ($templates === []): ?>
	<div class="admin-card">
		<p class="admin-card__label">Шаблонов писем пока нет. Сначала создай шаблон.</p>
		<div class="admin-toolbar__actions">
			<a class="btn btn--primary" href="/admin/mail-templates/new?style=plain">Создать шаблон</a>
		</div>
	</div>
<?php else: ?>
	<div class="admin-table__wrap">
		<table class="admin-table">
			<caption class="admin-table__caption">
				Выбор шаблона — всего <?= e((string) count($templates)) ?>
			</caption>
			<thead class="admin-table__head">
				<tr>
					<th class="admin-table__cell admin-table__cell--head admin-table__cell--title" scope="col">Шаблон</th>
					<th class="admin-table__cell admin-table__cell--head admin-table__cell--fit" scope="col">Стиль</th>
					<th class="admin-table__cell admin-table__cell--head admin-table__cell--actions" scope="col">Действие</th>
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
					<td class="admin-table__cell admin-table__cell--actions">
						<form class="admin-table__inline-form" action="/admin/campaigns" method="post">
							<input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>" />
							<input type="hidden" name="template_id" value="<?= e((string) $template['id']) ?>" />
							<button class="btn btn--primary admin-table__btn admin-table__btn--compact" type="submit">
								Создать из шаблона
							</button>
						</form>
					</td>
				</tr>
<?php endforeach; ?>
			</tbody>
		</table>
	</div>
<?php endif; ?>
</section>
