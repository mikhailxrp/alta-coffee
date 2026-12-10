<section class="admin-section" aria-labelledby="campaign-edit-title">
	<div class="admin-toolbar">
		<div>
			<h1 class="admin-toolbar__title" id="campaign-edit-title">Черновик рассылки</h1>
			<p class="admin-toolbar__subtitle">
				Активных подписчиков: <strong><?= e((string) $activeSubscribersCount) ?></strong>. Перед запуском проверь текст, сохрани изменения и отправь тестовое письмо.
			</p>
		</div>
		<div class="admin-toolbar__actions">
			<a class="btn btn--secondary" href="/admin/campaigns">К списку рассылок</a>
			<form class="admin-table__inline-form" action="/admin/campaigns/<?= e((string) $campaignId) ?>/test" method="post">
				<input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>" />
				<button class="btn btn--secondary" type="submit">Отправить тест</button>
			</form>
			<form
				class="admin-table__inline-form"
				action="/admin/campaigns/<?= e((string) $campaignId) ?>/start"
				method="post"
				data-confirm-message="Отправить рассылку «<?= e($campaignName) ?>» <?= e((string) $activeSubscribersCount) ?> подписчикам? Отменить отправку после запуска нельзя."
			>
				<input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>" />
				<button class="btn btn--primary" type="submit">Запустить рассылку</button>
			</form>
		</div>
	</div>

	<?= renderTemplate('components/admin-newsletter-tabs', ['activeTab' => 'campaigns']) ?>

<?php if ($errors !== []): ?>
	<p class="notify notify--error" role="alert">Проверь выделенные поля и сохрани форму ещё раз.</p>
<?php endif; ?>

	<form class="form" action="<?= e($formAction) ?>" method="post" novalidate>
		<input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>" />

		<?= renderTemplate('components/admin-email-fields', [
			'idPrefix' => 'campaign',
			'values' => $values,
			'errors' => $errors,
			'styleLabels' => $styleLabels,
			'placeholders' => $placeholders,
		]) ?>

		<div class="admin-toolbar__actions">
			<a class="btn btn--secondary" href="/admin/campaigns">Назад</a>
			<button class="btn btn--primary" type="submit">Сохранить черновик</button>
		</div>
	</form>
</section>

<section class="admin-section" aria-labelledby="campaign-preview-title">
	<div class="admin-toolbar">
		<div>
			<h2 class="admin-toolbar__title" id="campaign-preview-title">Предпросмотр письма</h2>
			<p class="admin-toolbar__subtitle">Показана сохранённая версия рассылки с текущими настройками сайта.</p>
		</div>
	</div>

	<div class="admin-card admin-mail-preview">
		<iframe
			class="admin-mail-preview__frame"
			sandbox
			src="/admin/campaigns/<?= e((string) $campaignId) ?>/preview"
			title="Предпросмотр письма"
		></iframe>
	</div>
</section>
