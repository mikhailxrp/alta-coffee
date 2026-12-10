<section class="admin-section" aria-labelledby="campaigns-title">
	<div class="admin-toolbar">
		<div>
			<h1 class="admin-toolbar__title" id="campaigns-title">Рассылки</h1>
			<p class="admin-toolbar__subtitle">Письма активным подписчикам: создаются из шаблона и отправляются порциями.</p>
		</div>
		<div class="admin-toolbar__actions">
			<a class="btn btn--primary" href="/admin/campaigns/new">Новая рассылка</a>
		</div>
	</div>

	<?= renderTemplate('components/admin-newsletter-tabs', ['activeTab' => 'campaigns']) ?>

<?php if ($campaigns === []): ?>
	<div class="admin-card">
		<p class="admin-card__label">Рассылок пока нет. Создай первую из готового шаблона.</p>
	</div>
<?php else: ?>
	<div class="admin-table__wrap">
		<table class="admin-table">
			<caption class="admin-table__caption">
				Всего рассылок: <?= e((string) count($campaigns)) ?>
			</caption>
			<thead class="admin-table__head">
				<tr>
					<th class="admin-table__cell admin-table__cell--head admin-table__cell--title" scope="col">Название</th>
					<th class="admin-table__cell admin-table__cell--head admin-table__cell--fit" scope="col">Статус</th>
					<th class="admin-table__cell admin-table__cell--head admin-table__cell--fit" scope="col">Отправлено</th>
					<th class="admin-table__cell admin-table__cell--head admin-table__cell--fit" scope="col">Ошибки</th>
					<th class="admin-table__cell admin-table__cell--head admin-table__cell--fit" scope="col">Даты</th>
					<th class="admin-table__cell admin-table__cell--head admin-table__cell--actions" scope="col">Действия</th>
				</tr>
			</thead>
			<tbody>
<?php foreach ($campaigns as $campaign): ?>
				<tr class="admin-table__row">
					<th class="admin-table__cell admin-table__cell--title" scope="row">
						<span class="admin-table__primary"><?= e((string) $campaign['name']) ?></span>
						<span class="admin-table__meta"><?= e((string) $campaign['subject']) ?></span>
					</th>
					<td class="admin-table__cell admin-table__cell--nowrap">
<?php if ((string) $campaign['status'] === 'sent'): ?>
						<span class="admin-table__badge admin-table__badge--published"><?= e((string) $campaign['status_label']) ?></span>
<?php elseif ((string) $campaign['status'] === 'sending'): ?>
						<span class="admin-table__badge admin-table__badge--info"><?= e((string) $campaign['status_label']) ?></span>
<?php else: ?>
						<span class="admin-table__badge admin-table__badge--hidden"><?= e((string) $campaign['status_label']) ?></span>
<?php endif; ?>
					</td>
					<td class="admin-table__cell admin-table__cell--nowrap">
<?php if ((string) $campaign['status'] === 'draft'): ?>
						—
<?php else: ?>
						<?= e((string) $campaign['sent_count']) ?> / <?= e((string) $campaign['recipients_total']) ?>
<?php endif; ?>
					</td>
					<td class="admin-table__cell admin-table__cell--nowrap">
<?php if ((string) $campaign['status'] === 'draft'): ?>
						—
<?php else: ?>
						<?= e((string) $campaign['failed_count']) ?>
<?php endif; ?>
					</td>
					<td class="admin-table__cell admin-table__cell--nowrap">
						<span class="admin-table__meta">Создана: <?= e((string) $campaign['created_label']) ?></span>
<?php if ($campaign['started_at'] !== null): ?>
						<span class="admin-table__meta">Старт: <?= e((string) $campaign['started_label']) ?></span>
<?php endif; ?>
<?php if ($campaign['finished_at'] !== null): ?>
						<span class="admin-table__meta">Финиш: <?= e((string) $campaign['finished_label']) ?></span>
<?php endif; ?>
					</td>
					<td class="admin-table__cell admin-table__cell--actions">
						<div class="admin-table__actions admin-table__actions--end">
<?php if ((string) $campaign['status'] === 'draft'): ?>
							<a
								class="btn btn--secondary admin-table__btn admin-table__btn--compact"
								href="/admin/campaigns/<?= e((string) $campaign['id']) ?>/edit"
							>
								Изменить
							</a>
							<form
								class="admin-table__inline-form"
								action="/admin/campaigns/<?= e((string) $campaign['id']) ?>/delete"
								method="post"
								data-confirm-message="Удалить черновик рассылки «<?= e((string) $campaign['name']) ?>»? Это действие нельзя отменить."
							>
								<input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>" />
								<button class="btn btn--secondary admin-table__btn admin-table__btn--compact admin-table__btn--danger" type="submit">
									Удалить
								</button>
							</form>
<?php else: ?>
							<a
								class="btn btn--secondary admin-table__btn admin-table__btn--compact"
								href="/admin/campaigns/<?= e((string) $campaign['id']) ?>"
							>
								<?= (string) $campaign['status'] === 'sending' ? 'Продолжить' : 'Итоги' ?>
							</a>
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
