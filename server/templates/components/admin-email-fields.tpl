<fieldset class="admin-card admin-card--fieldset">
	<legend class="admin-card__legend">Содержимое письма</legend>
	<div class="admin-card__fields">
		<div class="form__field">
			<label class="form__label" for="<?= e($idPrefix) ?>-name">Название (видно только в админке)</label>
			<input
				class="form__input"
				type="text"
				id="<?= e($idPrefix) ?>-name"
				name="name"
				value="<?= e($values['name']) ?>"
				maxlength="80"
				required
				aria-describedby="<?= e($idPrefix) ?>-name-error"<?= isset($errors['name']) ? ' aria-invalid="true"' : '' ?>
			/>
			<p class="form__error" id="<?= e($idPrefix) ?>-name-error" aria-live="polite"><?= e((string) ($errors['name'] ?? '')) ?></p>
		</div>

		<div class="form__field">
			<label class="form__label" for="<?= e($idPrefix) ?>-style">Стиль оформления</label>
			<select
				class="form__select"
				id="<?= e($idPrefix) ?>-style"
				name="style"
				aria-describedby="<?= e($idPrefix) ?>-style-error"<?= isset($errors['style']) ? ' aria-invalid="true"' : '' ?>
			>
<?php foreach ($styleLabels as $styleKey => $styleLabel): ?>
				<option value="<?= e($styleKey) ?>"<?= $values['style'] === $styleKey ? ' selected' : '' ?>>
					<?= e($styleLabel) ?>
				</option>
<?php endforeach; ?>
			</select>
			<p class="form__error" id="<?= e($idPrefix) ?>-style-error" aria-live="polite"><?= e((string) ($errors['style'] ?? '')) ?></p>
		</div>

		<div class="form__field admin-card__field--full">
			<label class="form__label" for="<?= e($idPrefix) ?>-subject">Тема письма</label>
			<input
				class="form__input"
				type="text"
				id="<?= e($idPrefix) ?>-subject"
				name="subject"
				value="<?= e($values['subject']) ?>"
				maxlength="150"
				required
				aria-describedby="<?= e($idPrefix) ?>-subject-error"<?= isset($errors['subject']) ? ' aria-invalid="true"' : '' ?>
			/>
			<p class="form__error" id="<?= e($idPrefix) ?>-subject-error" aria-live="polite"><?= e((string) ($errors['subject'] ?? '')) ?></p>
		</div>

		<div class="form__field">
			<label class="form__label" for="<?= e($idPrefix) ?>-preheader">Прехедер (строка превью в почте)</label>
			<input
				class="form__input"
				type="text"
				id="<?= e($idPrefix) ?>-preheader"
				name="preheader"
				value="<?= e($values['preheader']) ?>"
				maxlength="150"
				aria-describedby="<?= e($idPrefix) ?>-preheader-error"<?= isset($errors['preheader']) ? ' aria-invalid="true"' : '' ?>
			/>
			<p class="form__error" id="<?= e($idPrefix) ?>-preheader-error" aria-live="polite"><?= e((string) ($errors['preheader'] ?? '')) ?></p>
		</div>

		<div class="form__field">
			<label class="form__label" for="<?= e($idPrefix) ?>-badge">Метка над заголовком</label>
			<input
				class="form__input"
				type="text"
				id="<?= e($idPrefix) ?>-badge"
				name="badge"
				value="<?= e($values['badge']) ?>"
				maxlength="30"
				aria-describedby="<?= e($idPrefix) ?>-badge-hint <?= e($idPrefix) ?>-badge-error"<?= isset($errors['badge']) ? ' aria-invalid="true"' : '' ?>
			/>
			<p class="form__hint" id="<?= e($idPrefix) ?>-badge-hint">До 30 символов. Для стиля «Простой» не выводится.</p>
			<p class="form__error" id="<?= e($idPrefix) ?>-badge-error" aria-live="polite"><?= e((string) ($errors['badge'] ?? '')) ?></p>
		</div>

		<div class="form__field admin-card__field--full">
			<label class="form__label" for="<?= e($idPrefix) ?>-heading">Заголовок в письме</label>
			<input
				class="form__input"
				type="text"
				id="<?= e($idPrefix) ?>-heading"
				name="heading"
				value="<?= e($values['heading']) ?>"
				maxlength="120"
				required
				aria-describedby="<?= e($idPrefix) ?>-heading-error"<?= isset($errors['heading']) ? ' aria-invalid="true"' : '' ?>
			/>
			<p class="form__error" id="<?= e($idPrefix) ?>-heading-error" aria-live="polite"><?= e((string) ($errors['heading'] ?? '')) ?></p>
		</div>

		<div class="form__field admin-card__field--full">
			<label class="form__label" for="<?= e($idPrefix) ?>-body">Текст письма</label>
			<textarea
				class="form__textarea"
				id="<?= e($idPrefix) ?>-body"
				name="body"
				rows="7"
				maxlength="3000"
				required
				aria-describedby="<?= e($idPrefix) ?>-body-hint <?= e($idPrefix) ?>-body-error"<?= isset($errors['body']) ? ' aria-invalid="true"' : '' ?>
			><?= e($values['body']) ?></textarea>
			<p class="form__hint" id="<?= e($idPrefix) ?>-body-hint">Простой текст без HTML, до 3000 символов. Абзацы разделяй пустой строкой.</p>
			<p class="form__error" id="<?= e($idPrefix) ?>-body-error" aria-live="polite"><?= e((string) ($errors['body'] ?? '')) ?></p>
		</div>

		<div class="form__field">
			<label class="form__label" for="<?= e($idPrefix) ?>-button-text">Текст кнопки (необязательно)</label>
			<input
				class="form__input"
				type="text"
				id="<?= e($idPrefix) ?>-button-text"
				name="button_text"
				value="<?= e($values['button_text']) ?>"
				maxlength="40"
				aria-describedby="<?= e($idPrefix) ?>-button-text-error"<?= isset($errors['button_text']) ? ' aria-invalid="true"' : '' ?>
			/>
			<p class="form__error" id="<?= e($idPrefix) ?>-button-text-error" aria-live="polite"><?= e((string) ($errors['button_text'] ?? '')) ?></p>
		</div>

		<div class="form__field">
			<label class="form__label" for="<?= e($idPrefix) ?>-button-url">Ссылка кнопки</label>
			<input
				class="form__input"
				type="text"
				id="<?= e($idPrefix) ?>-button-url"
				name="button_url"
				value="<?= e($values['button_url']) ?>"
				maxlength="500"
				aria-describedby="<?= e($idPrefix) ?>-button-url-hint <?= e($idPrefix) ?>-button-url-error"<?= isset($errors['button_url']) ? ' aria-invalid="true"' : '' ?>
			/>
			<p class="form__hint" id="<?= e($idPrefix) ?>-button-url-hint">Начинается с / (например, /#hits) или с https://.</p>
			<p class="form__error" id="<?= e($idPrefix) ?>-button-url-error" aria-live="polite"><?= e((string) ($errors['button_url'] ?? '')) ?></p>
		</div>

		<div class="form__field admin-card__field--full">
			<p class="form__hint">
				Доступные подстановки:
<?php foreach ($placeholders as $token => $description): ?>
				<code><?= e($token) ?></code> — <?= e($description) ?>;
<?php endforeach; ?>
			</p>
		</div>
	</div>
</fieldset>
