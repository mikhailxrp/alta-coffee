<section class="admin-section" aria-labelledby="mail-template-form-title">
	<div class="admin-toolbar">
		<div>
			<h1 class="admin-toolbar__title" id="mail-template-form-title">
				<?= $isEdit ? 'Редактирование шаблона' : 'Новый шаблон письма' ?>
			</h1>
			<p class="admin-toolbar__subtitle">
				<?= $isSystem ? 'Системный шаблон можно редактировать и копировать, но нельзя удалить.' : 'После сохранения доступен предпросмотр и тестовая отправка.' ?>
			</p>
		</div>
		<div class="admin-toolbar__actions">
			<a class="btn btn--secondary" href="/admin/mail-templates">К списку шаблонов</a>
<?php if ($isEdit && $templateId !== null): ?>
			<form class="admin-table__inline-form" action="/admin/mail-templates/<?= e((string) $templateId) ?>/test" method="post">
				<input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>" />
				<button class="btn btn--secondary" type="submit">Отправить тест</button>
			</form>
<?php endif; ?>
		</div>
	</div>

	<?= renderTemplate('components/admin-newsletter-tabs', ['activeTab' => 'mail-templates']) ?>

<?php if ($errors !== []): ?>
	<p class="notify notify--error" role="alert">Проверь выделенные поля и сохрани форму ещё раз.</p>
<?php endif; ?>

	<form class="form" action="<?= e($formAction) ?>" method="post" novalidate>
		<input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>" />

		<?= renderTemplate('components/admin-email-fields', [
			'idPrefix' => 'mail-template',
			'values' => $values,
			'errors' => $errors,
			'styleLabels' => $styleLabels,
			'placeholders' => $placeholders,
		]) ?>

		<div class="admin-toolbar__actions">
			<a class="btn btn--secondary" href="/admin/mail-templates">Отмена</a>
			<button class="btn btn--primary" type="submit">
				<?= $isEdit ? 'Сохранить шаблон' : 'Создать шаблон' ?>
			</button>
		</div>
	</form>
</section>

<?php if ($isEdit && $templateId !== null): ?>
<section class="admin-section" aria-labelledby="mail-template-preview-title">
	<div class="admin-toolbar">
		<div>
			<h2 class="admin-toolbar__title" id="mail-template-preview-title">Предпросмотр письма</h2>
			<p class="admin-toolbar__subtitle">Показана сохранённая версия шаблона с текущими настройками сайта.</p>
		</div>
	</div>

	<div class="admin-card admin-mail-preview">
		<iframe
			class="admin-mail-preview__frame"
			sandbox
			src="/admin/mail-templates/<?= e((string) $templateId) ?>/preview"
			title="Предпросмотр письма"
		></iframe>
	</div>
</section>
<?php endif; ?>
