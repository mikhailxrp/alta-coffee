<section
	class="admin-section"
	aria-labelledby="campaign-progress-title"
	data-campaign-sender
	data-campaign-status="<?= e((string) $stats['status']) ?>"
	data-batch-url="/admin/campaigns/<?= e((string) $campaign['id']) ?>/send-batch"
	data-batch-pause="<?= e((string) $batchPauseMs) ?>"
>
	<div class="admin-toolbar">
		<div>
			<h1 class="admin-toolbar__title" id="campaign-progress-title"><?= e((string) $campaign['name']) ?></h1>
			<p class="admin-toolbar__subtitle">Тема: <?= e((string) $campaign['subject']) ?></p>
		</div>
		<div class="admin-toolbar__actions">
			<a class="btn btn--secondary" href="/admin/campaigns">К списку рассылок</a>
		</div>
	</div>

	<?= renderTemplate('components/admin-newsletter-tabs', ['activeTab' => 'campaigns']) ?>

	<div class="admin-card admin-campaign">
		<div class="admin-campaign__head">
			<div>
				<p class="admin-card__label">
					Статус:
					<strong data-campaign-status-badge><?= e($statusLabel) ?></strong>
				</p>
				<p class="admin-table__meta">
					Запущена: <?= e($startedLabel) ?><?php if ($campaign['finished_at'] !== null): ?> · Завершена: <?= e($finishedLabel) ?><?php endif; ?>
				</p>
			</div>
			<p class="admin-campaign__fraction" data-campaign-fraction>
				<?= e((string) $processed) ?> / <?= e((string) $stats['total']) ?>
			</p>
		</div>

		<progress
			class="admin-campaign__progress"
			max="<?= e((string) max(1, (int) $stats['total'])) ?>"
			value="<?= e((string) $processed) ?>"
			data-campaign-progress
		></progress>

		<div class="admin-campaign__stats">
			<div class="admin-campaign__stat">
				<span class="admin-card__label">Отправлено</span>
				<strong class="admin-campaign__stat-value" data-campaign-sent><?= e((string) $stats['sent']) ?></strong>
			</div>
			<div class="admin-campaign__stat">
				<span class="admin-card__label">Ошибки</span>
				<strong class="admin-campaign__stat-value" data-campaign-failed><?= e((string) $stats['failed']) ?></strong>
			</div>
			<div class="admin-campaign__stat">
				<span class="admin-card__label">Пропущено</span>
				<strong class="admin-campaign__stat-value" data-campaign-skipped><?= e((string) $stats['skipped']) ?></strong>
			</div>
			<div class="admin-campaign__stat">
				<span class="admin-card__label">Осталось</span>
				<strong class="admin-campaign__stat-value" data-campaign-pending><?= e((string) $stats['pending']) ?></strong>
			</div>
		</div>

		<p class="admin-campaign__status-text" aria-live="polite" data-campaign-status-text>
<?php if ((string) $stats['status'] === 'sending'): ?>
			Ожидает отправки следующей порции. Не закрывай вкладку, пока отправка не завершится.
<?php else: ?>
			Рассылка завершена.
<?php endif; ?>
		</p>

<?php if ((string) $stats['status'] === 'sending'): ?>
		<form
			class="admin-toolbar__actions"
			action="/admin/campaigns/<?= e((string) $campaign['id']) ?>/send-batch"
			method="post"
			data-campaign-batch-form
		>
			<input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>" />
			<button class="btn btn--primary" type="submit" data-campaign-resume-btn>
				Продолжить отправку
			</button>
		</form>
<?php endif; ?>
	</div>
</section>

<?php if ((string) $stats['status'] === 'sent' && $failedRecipients !== []): ?>
<section class="admin-section" aria-labelledby="campaign-failed-title">
	<div class="admin-toolbar">
		<div>
			<h2 class="admin-toolbar__title" id="campaign-failed-title">Получатели с ошибками</h2>
			<p class="admin-toolbar__subtitle">Этим адресам письмо доставить не удалось.</p>
		</div>
	</div>

	<div class="admin-table__wrap">
		<table class="admin-table">
			<caption class="admin-table__caption">
				Ошибок доставки: <?= e((string) count($failedRecipients)) ?>
			</caption>
			<thead class="admin-table__head">
				<tr>
					<th class="admin-table__cell admin-table__cell--head" scope="col">Email</th>
					<th class="admin-table__cell admin-table__cell--head" scope="col">Ошибка</th>
				</tr>
			</thead>
			<tbody>
<?php foreach ($failedRecipients as $recipient): ?>
				<tr class="admin-table__row">
					<th class="admin-table__cell admin-table__cell--nowrap" scope="row">
						<?= e((string) $recipient['email']) ?>
					</th>
					<td class="admin-table__cell">
						<span class="admin-table__text"><?= e((string) $recipient['error']) ?></span>
					</td>
				</tr>
<?php endforeach; ?>
			</tbody>
		</table>
	</div>
</section>
<?php endif; ?>
