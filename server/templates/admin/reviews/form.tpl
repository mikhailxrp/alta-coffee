<section class="admin-section" aria-labelledby="review-form-title">
	<div class="admin-toolbar">
		<div>
			<h1 class="admin-toolbar__title" id="review-form-title">
				<?= $isEdit ? 'Редактирование отзыва' : 'Новый отзыв' ?>
			</h1>
			<p class="admin-toolbar__subtitle">
				<?= $isEdit ? 'Изменения сразу отобразятся в слайдере отзывов на лендинге.' : 'Отзыв добавится в конец слайдера.' ?>
			</p>
		</div>
		<div class="admin-toolbar__actions">
			<a class="btn btn--secondary" href="/admin/reviews">К списку отзывов</a>
		</div>
	</div>

<?php if ($errors !== []): ?>
	<p class="notify notify--error" role="alert">Проверь выделенные поля и сохрани форму ещё раз.</p>
<?php endif; ?>

	<form class="form" action="<?= e($formAction) ?>" method="post" enctype="multipart/form-data" novalidate>
		<input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>" />

		<fieldset class="admin-card admin-card--fieldset">
			<legend class="admin-card__legend">Данные отзыва</legend>
			<div class="admin-card__fields">
				<div class="form__field">
					<label class="form__label" for="review-author">Автор</label>
					<input
						class="form__input"
						type="text"
						id="review-author"
						name="author_name"
						value="<?= e($values['author_name']) ?>"
						maxlength="60"
						required
						aria-describedby="review-author-hint review-author-error"<?= isset($errors['author_name']) ? ' aria-invalid="true"' : '' ?>
					/>
					<p class="form__hint" id="review-author-hint">От 1 до 60 символов.</p>
					<p class="form__error" id="review-author-error" aria-live="polite"><?= e((string) ($errors['author_name'] ?? '')) ?></p>
				</div>

				<div class="form__field">
					<label class="form__label" for="review-rating">Оценка</label>
					<select
						class="form__select"
						id="review-rating"
						name="rating"
						required
						aria-describedby="review-rating-error"<?= isset($errors['rating']) ? ' aria-invalid="true"' : '' ?>
					>
<?php for ($score = 5; $score >= 1; $score -= 1): ?>
						<option value="<?= e((string) $score) ?>"<?= $values['rating'] === (string) $score ? ' selected' : '' ?>>
							<?= e((string) $score) ?> из 5
						</option>
<?php endfor; ?>
					</select>
					<p class="form__error" id="review-rating-error" aria-live="polite"><?= e((string) ($errors['rating'] ?? '')) ?></p>
				</div>

				<div class="form__field admin-card__field--full">
					<label class="form__label" for="review-text">Текст отзыва</label>
					<textarea
						class="form__textarea"
						id="review-text"
						name="text"
						rows="5"
						maxlength="500"
						required
						aria-describedby="review-text-hint review-text-error"<?= isset($errors['text']) ? ' aria-invalid="true"' : '' ?>
					><?= e($values['text']) ?></textarea>
					<p class="form__hint" id="review-text-hint">От 1 до 500 символов. Кавычки-ёлочки шаблон добавит автоматически.</p>
					<p class="form__error" id="review-text-error" aria-live="polite"><?= e((string) ($errors['text'] ?? '')) ?></p>
				</div>

				<div class="form__field admin-card__field--full">
					<label class="admin-card__checkbox" for="review-is-published">
						<input
							class="admin-card__checkbox-input"
							type="checkbox"
							id="review-is-published"
							name="is_published"
							value="1"<?= $values['is_published'] === '1' ? ' checked' : '' ?>
						/>
						<span>Показывать на сайте</span>
					</label>
				</div>
			</div>
		</fieldset>

		<fieldset class="admin-card admin-card--fieldset">
			<legend class="admin-card__legend">Фотография</legend>
			<div class="admin-card__fields">
<?php if ($isEdit && is_array($review)): ?>
				<div class="admin-card__preview admin-card__field--full">
					<img
						class="admin-card__preview-img"
						src="/<?= e(ltrim((string) $review['photo_path'], '/')) ?>"
						alt="<?= e((string) $review['photo_alt']) ?>"
						width="<?= e((string) $review['photo_width']) ?>"
						height="<?= e((string) $review['photo_height']) ?>"
					/>
					<p class="form__hint">
						Текущее фото: <?= e((string) $review['photo_width']) ?>×<?= e((string) $review['photo_height']) ?> px
					</p>
				</div>
<?php endif; ?>

				<div class="form__field">
					<label class="form__label" for="review-photo">
						<?= $isEdit ? 'Новое фото (если нужно заменить)' : 'Фото отзыва' ?>
					</label>
					<input
						class="form__input"
						type="file"
						id="review-photo"
						name="photo"
						accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"<?= $isEdit ? '' : ' required' ?>
						aria-describedby="review-photo-hint review-photo-error"<?= isset($errors['photo']) ? ' aria-invalid="true"' : '' ?>
					/>
					<p class="form__hint" id="review-photo-hint">
						JPG, PNG или WebP до 5 МБ. Автоматически сохраняется в WebP (ширина до 940 px).
					</p>
					<p class="form__error" id="review-photo-error" aria-live="polite"><?= e((string) ($errors['photo'] ?? '')) ?></p>
				</div>

				<div class="form__field">
					<label class="form__label" for="review-photo-alt">Описание фото (alt)</label>
					<input
						class="form__input"
						type="text"
						id="review-photo-alt"
						name="photo_alt"
						value="<?= e($values['photo_alt']) ?>"
						maxlength="150"
						required
						aria-describedby="review-photo-alt-hint review-photo-alt-error"<?= isset($errors['photo_alt']) ? ' aria-invalid="true"' : '' ?>
					/>
					<p class="form__hint" id="review-photo-alt-hint">От 1 до 150 символов.</p>
					<p class="form__error" id="review-photo-alt-error" aria-live="polite"><?= e((string) ($errors['photo_alt'] ?? '')) ?></p>
				</div>
			</div>
		</fieldset>

		<div class="admin-toolbar__actions">
			<a class="btn btn--secondary" href="/admin/reviews">Отмена</a>
			<button class="btn btn--primary" type="submit">
				<?= $isEdit ? 'Сохранить изменения' : 'Добавить отзыв' ?>
			</button>
		</div>
	</form>
</section>
