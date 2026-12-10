<section class="admin-section" aria-labelledby="product-form-title">
	<div class="admin-toolbar">
		<div>
			<h1 class="admin-toolbar__title" id="product-form-title">
				<?= $isEdit ? 'Редактирование товара' : 'Новый товар' ?>
			</h1>
			<p class="admin-toolbar__subtitle">
				<?= $isEdit ? 'Изменения сразу отобразятся на витрине и в JSON-LD.' : 'Товар добавится в конец выбранной категории.' ?>
			</p>
		</div>
		<div class="admin-toolbar__actions">
			<a class="btn btn--secondary" href="/admin/products?category=<?= e($backCategory) ?>">
				К списку товаров
			</a>
		</div>
	</div>

<?php if ($errors !== []): ?>
	<p class="notify notify--error" role="alert">Проверь выделенные поля и сохрани форму ещё раз.</p>
<?php endif; ?>

	<form class="form" action="<?= e($formAction) ?>" method="post" enctype="multipart/form-data" novalidate>
		<input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>" />

		<fieldset class="admin-card admin-card--fieldset">
			<legend class="admin-card__legend">Основные данные</legend>
			<div class="admin-card__fields">
				<div class="form__field">
					<label class="form__label" for="product-category">Категория</label>
					<select
						class="form__select"
						id="product-category"
						name="category"
						required
						aria-describedby="product-category-error"<?= isset($errors['category']) ? ' aria-invalid="true"' : '' ?>
					>
<?php foreach ($categoryLabels as $categoryKey => $categoryName): ?>
						<option value="<?= e($categoryKey) ?>"<?= $values['category'] === $categoryKey ? ' selected' : '' ?>>
							<?= e($categoryName) ?>
						</option>
<?php endforeach; ?>
					</select>
					<p class="form__error" id="product-category-error" aria-live="polite"><?= e((string) ($errors['category'] ?? '')) ?></p>
				</div>

				<div class="form__field">
					<label class="form__label" for="product-title">Название</label>
					<input
						class="form__input"
						type="text"
						id="product-title"
						name="title"
						value="<?= e($values['title']) ?>"
						maxlength="80"
						required
						aria-describedby="product-title-error"<?= isset($errors['title']) ? ' aria-invalid="true"' : '' ?>
					/>
					<p class="form__error" id="product-title-error" aria-live="polite"><?= e((string) ($errors['title'] ?? '')) ?></p>
				</div>

				<div class="form__field">
					<label class="form__label" for="product-badge">Бейдж (подпись над названием)</label>
					<input
						class="form__input"
						type="text"
						id="product-badge"
						name="badge"
						value="<?= e($values['badge']) ?>"
						maxlength="40"
						aria-describedby="product-badge-hint product-badge-error"<?= isset($errors['badge']) ? ' aria-invalid="true"' : '' ?>
					/>
					<p class="form__hint" id="product-badge-hint">Необязательно, до 40 символов. Например: #1 Хит или 250 г · без кислинки.</p>
					<p class="form__error" id="product-badge-error" aria-live="polite"><?= e((string) ($errors['badge'] ?? '')) ?></p>
				</div>

				<div class="form__field">
					<label class="form__label" for="product-variant">Вариант / объём</label>
					<input
						class="form__input"
						type="text"
						id="product-variant"
						name="variant"
						value="<?= e($values['variant']) ?>"
						maxlength="30"
						aria-describedby="product-variant-hint product-variant-error"<?= isset($errors['variant']) ? ' aria-invalid="true"' : '' ?>
					/>
					<p class="form__hint" id="product-variant-hint">Необязательно, до 30 символов. Например: 250 г или 500 мл (для напитков обычно пусто).</p>
					<p class="form__error" id="product-variant-error" aria-live="polite"><?= e((string) ($errors['variant'] ?? '')) ?></p>
				</div>

				<div class="form__field">
					<label class="form__label" for="product-price">Цена (₽)</label>
					<input
						class="form__input"
						type="number"
						id="product-price"
						name="price"
						value="<?= e($values['price']) ?>"
						min="1"
						max="100000"
						step="1"
						required
						aria-describedby="product-price-hint product-price-error"<?= isset($errors['price']) ? ' aria-invalid="true"' : '' ?>
					/>
					<p class="form__hint" id="product-price-hint">Целое число от 1 до 100000.</p>
					<p class="form__error" id="product-price-error" aria-live="polite"><?= e((string) ($errors['price'] ?? '')) ?></p>
				</div>

				<div class="form__field admin-card__field--full">
					<label class="form__label" for="product-description">Описание</label>
					<textarea
						class="form__textarea"
						id="product-description"
						name="description"
						rows="4"
						maxlength="300"
						required
						aria-describedby="product-description-hint product-description-error"<?= isset($errors['description']) ? ' aria-invalid="true"' : '' ?>
					><?= e($values['description']) ?></textarea>
					<p class="form__hint" id="product-description-hint">От 1 до 300 символов.</p>
					<p class="form__error" id="product-description-error" aria-live="polite"><?= e((string) ($errors['description'] ?? '')) ?></p>
				</div>

				<div class="form__field admin-card__field--full">
					<label class="admin-card__checkbox" for="product-is-published">
						<input
							class="admin-card__checkbox-input"
							type="checkbox"
							id="product-is-published"
							name="is_published"
							value="1"<?= $values['is_published'] === '1' ? ' checked' : '' ?>
						/>
						<span>Показывать на сайте</span>
					</label>
				</div>
			</div>
		</fieldset>

		<fieldset class="admin-card admin-card--fieldset">
			<legend class="admin-card__legend">Изображение</legend>
			<div class="admin-card__fields">
<?php if ($isEdit && is_array($product)): ?>
				<div class="admin-card__preview admin-card__field--full">
					<img
						class="admin-card__preview-img"
						src="/<?= e(ltrim((string) $product['image_path'], '/')) ?>"
						alt="<?= e((string) $product['image_alt']) ?>"
						width="<?= e((string) $product['image_width']) ?>"
						height="<?= e((string) $product['image_height']) ?>"
					/>
					<p class="form__hint">
						Текущее фото: <?= e((string) $product['image_width']) ?>×<?= e((string) $product['image_height']) ?> px
					</p>
				</div>
<?php endif; ?>

				<div class="form__field">
					<label class="form__label" for="product-image">
						<?= $isEdit ? 'Новое фото (если нужно заменить)' : 'Фото товара' ?>
					</label>
					<input
						class="form__input"
						type="file"
						id="product-image"
						name="image"
						accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"<?= $isEdit ? '' : ' required' ?>
						aria-describedby="product-image-hint product-image-error"<?= isset($errors['image']) ? ' aria-invalid="true"' : '' ?>
					/>
					<p class="form__hint" id="product-image-hint">
						JPG, PNG или WebP до 5 МБ. Автоматически сохраняется в WebP (ширина до 640 px).
					</p>
					<p class="form__error" id="product-image-error" aria-live="polite"><?= e((string) ($errors['image'] ?? '')) ?></p>
				</div>

				<div class="form__field">
					<label class="form__label" for="product-image-alt">Описание фото (alt)</label>
					<input
						class="form__input"
						type="text"
						id="product-image-alt"
						name="image_alt"
						value="<?= e($values['image_alt']) ?>"
						maxlength="150"
						required
						aria-describedby="product-image-alt-hint product-image-alt-error"<?= isset($errors['image_alt']) ? ' aria-invalid="true"' : '' ?>
					/>
					<p class="form__hint" id="product-image-alt-hint">От 1 до 150 символов: что изображено на фото.</p>
					<p class="form__error" id="product-image-alt-error" aria-live="polite"><?= e((string) ($errors['image_alt'] ?? '')) ?></p>
				</div>
			</div>
		</fieldset>

		<div class="admin-toolbar__actions">
			<a class="btn btn--secondary" href="/admin/products?category=<?= e($backCategory) ?>">Отмена</a>
			<button class="btn btn--primary" type="submit">
				<?= $isEdit ? 'Сохранить изменения' : 'Добавить товар' ?>
			</button>
		</div>
	</form>
</section>
