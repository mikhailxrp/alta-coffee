<section class="admin-section" aria-labelledby="faq-form-title">
	<div class="admin-toolbar">
		<div>
			<h1 class="admin-toolbar__title" id="faq-form-title">
				<?= $isEdit ? 'Редактирование вопроса' : 'Новый вопрос FAQ' ?>
			</h1>
			<p class="admin-toolbar__subtitle">
				<?= $isEdit ? 'Изменения сразу обновят секцию FAQ и FAQPage в JSON-LD.' : 'Новый вопрос добавится в конец списка.' ?>
			</p>
		</div>
		<div class="admin-toolbar__actions">
			<a class="btn btn--secondary" href="/admin/faq">К списку вопросов</a>
		</div>
	</div>

<?php if ($errors !== []): ?>
	<p class="notify notify--error" role="alert">Проверь выделенные поля и сохрани форму ещё раз.</p>
<?php endif; ?>

	<form class="form" action="<?= e($formAction) ?>" method="post" novalidate>
		<input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>" />

		<fieldset class="admin-card admin-card--fieldset">
			<legend class="admin-card__legend">Содержимое</legend>
			<div class="admin-card__fields">
				<div class="form__field admin-card__field--full">
					<label class="form__label" for="faq-question">Вопрос</label>
					<input
						class="form__input"
						type="text"
						id="faq-question"
						name="question"
						value="<?= e($values['question']) ?>"
						maxlength="200"
						required
						aria-describedby="faq-question-hint faq-question-error"<?= isset($errors['question']) ? ' aria-invalid="true"' : '' ?>
					/>
					<p class="form__hint" id="faq-question-hint">От 1 до 200 символов.</p>
					<p class="form__error" id="faq-question-error" aria-live="polite"><?= e((string) ($errors['question'] ?? '')) ?></p>
				</div>

				<div class="form__field admin-card__field--full">
					<label class="form__label" for="faq-answer">Ответ</label>
					<textarea
						class="form__textarea"
						id="faq-answer"
						name="answer"
						rows="6"
						maxlength="1500"
						required
						aria-describedby="faq-answer-hint faq-answer-error"<?= isset($errors['answer']) ? ' aria-invalid="true"' : '' ?>
					><?= e($values['answer']) ?></textarea>
					<p class="form__hint" id="faq-answer-hint">От 1 до 1500 символов. Абзацы разделяй пустой строкой.</p>
					<p class="form__error" id="faq-answer-error" aria-live="polite"><?= e((string) ($errors['answer'] ?? '')) ?></p>
				</div>

				<div class="form__field admin-card__field--full">
					<label class="admin-card__checkbox" for="faq-is-published">
						<input
							class="admin-card__checkbox-input"
							type="checkbox"
							id="faq-is-published"
							name="is_published"
							value="1"<?= $values['is_published'] === '1' ? ' checked' : '' ?>
						/>
						<span>Показывать на сайте</span>
					</label>
				</div>
			</div>
		</fieldset>

		<div class="admin-toolbar__actions">
			<a class="btn btn--secondary" href="/admin/faq">Отмена</a>
			<button class="btn btn--primary" type="submit">
				<?= $isEdit ? 'Сохранить изменения' : 'Добавить вопрос' ?>
			</button>
		</div>
	</form>
</section>
