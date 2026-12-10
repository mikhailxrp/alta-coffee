<section class="admin-section" aria-labelledby="settings-title">
	<div class="admin-toolbar">
		<div>
			<h1 class="admin-toolbar__title" id="settings-title">Настройки</h1>
			<p class="admin-toolbar__subtitle">Изменения сразу применяются на лендинге, в модалке заказа и в JSON-LD.</p>
		</div>
	</div>

<?php if ($errors !== []): ?>
	<p class="notify notify--error" role="alert">Проверь выделенные поля и сохрани форму ещё раз.</p>
<?php endif; ?>

	<form class="form" action="/admin/settings" method="post" novalidate>
		<input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>" />

		<fieldset class="admin-card admin-card--fieldset">
			<legend class="admin-card__legend">Адрес</legend>
			<div class="admin-card__fields">
				<div class="form__field">
					<label class="form__label" for="settings-address-street">Улица и дом</label>
					<input
						class="form__input"
						type="text"
						id="settings-address-street"
						name="address_street"
						value="<?= e($values['address_street']) ?>"
						maxlength="120"
						required
						aria-describedby="settings-address-street-error"<?= isset($errors['address_street']) ? ' aria-invalid="true"' : '' ?>
					/>
					<p class="form__error" id="settings-address-street-error" aria-live="polite"><?= e((string) ($errors['address_street'] ?? '')) ?></p>
				</div>

				<div class="form__field">
					<label class="form__label" for="settings-address-note">Пояснение к адресу</label>
					<input
						class="form__input"
						type="text"
						id="settings-address-note"
						name="address_note"
						value="<?= e($values['address_note']) ?>"
						maxlength="120"
						required
						aria-describedby="settings-address-note-error"<?= isset($errors['address_note']) ? ' aria-invalid="true"' : '' ?>
					/>
					<p class="form__error" id="settings-address-note-error" aria-live="polite"><?= e((string) ($errors['address_note'] ?? '')) ?></p>
				</div>

				<div class="form__field">
					<label class="form__label" for="settings-address-area">Район (в предложном падеже)</label>
					<input
						class="form__input"
						type="text"
						id="settings-address-area"
						name="address_area"
						value="<?= e($values['address_area']) ?>"
						maxlength="120"
						required
						aria-describedby="settings-address-area-error"<?= isset($errors['address_area']) ? ' aria-invalid="true"' : '' ?>
					/>
					<p class="form__error" id="settings-address-area-error" aria-live="polite"><?= e((string) ($errors['address_area'] ?? '')) ?></p>
				</div>

				<div class="form__field">
					<label class="form__label" for="settings-address-city">Город</label>
					<input
						class="form__input"
						type="text"
						id="settings-address-city"
						name="address_city"
						value="<?= e($values['address_city']) ?>"
						maxlength="120"
						required
						aria-describedby="settings-address-city-error"<?= isset($errors['address_city']) ? ' aria-invalid="true"' : '' ?>
					/>
					<p class="form__error" id="settings-address-city-error" aria-live="polite"><?= e((string) ($errors['address_city'] ?? '')) ?></p>
				</div>
			</div>
		</fieldset>

		<fieldset class="admin-card admin-card--fieldset">
			<legend class="admin-card__legend">Часы работы</legend>
			<div class="admin-card__fields">
				<div class="form__field">
					<label class="form__label" for="settings-opens-at">Открытие</label>
					<input
						class="form__input"
						type="time"
						id="settings-opens-at"
						name="opens_at"
						value="<?= e($values['opens_at']) ?>"
						step="900"
						required
						aria-describedby="settings-opens-at-hint settings-opens-at-error"<?= isset($errors['opens_at']) ? ' aria-invalid="true"' : '' ?>
					/>
					<p class="form__hint" id="settings-opens-at-hint">Формат ЧЧ:ММ, кратно 15 минутам.</p>
					<p class="form__error" id="settings-opens-at-error" aria-live="polite"><?= e((string) ($errors['opens_at'] ?? '')) ?></p>
				</div>

				<div class="form__field">
					<label class="form__label" for="settings-closes-at">Закрытие</label>
					<input
						class="form__input"
						type="time"
						id="settings-closes-at"
						name="closes_at"
						value="<?= e($values['closes_at']) ?>"
						step="900"
						required
						aria-describedby="settings-closes-at-hint settings-closes-at-error"<?= isset($errors['closes_at']) ? ' aria-invalid="true"' : '' ?>
					/>
					<p class="form__hint" id="settings-closes-at-hint">Позже времени открытия, кратно 15 минутам.</p>
					<p class="form__error" id="settings-closes-at-error" aria-live="polite"><?= e((string) ($errors['closes_at'] ?? '')) ?></p>
				</div>
			</div>
		</fieldset>

		<fieldset class="admin-card admin-card--fieldset">
			<legend class="admin-card__legend">Контакты</legend>
			<div class="admin-card__fields">
				<div class="form__field">
					<label class="form__label" for="settings-phone">Телефон</label>
					<input
						class="form__input"
						type="tel"
						id="settings-phone"
						name="phone"
						value="<?= e($values['phone']) ?>"
						autocomplete="tel"
						maxlength="30"
						required
						aria-describedby="settings-phone-error"<?= isset($errors['phone']) ? ' aria-invalid="true"' : '' ?>
					/>
					<p class="form__error" id="settings-phone-error" aria-live="polite"><?= e((string) ($errors['phone'] ?? '')) ?></p>
				</div>

				<div class="form__field">
					<label class="form__label" for="settings-email">Электронная почта</label>
					<input
						class="form__input"
						type="email"
						id="settings-email"
						name="email"
						value="<?= e($values['email']) ?>"
						autocomplete="email"
						maxlength="254"
						required
						aria-describedby="settings-email-error"<?= isset($errors['email']) ? ' aria-invalid="true"' : '' ?>
					/>
					<p class="form__error" id="settings-email-error" aria-live="polite"><?= e((string) ($errors['email'] ?? '')) ?></p>
				</div>

				<div class="form__field">
					<label class="form__label" for="settings-telegram-url">Telegram</label>
					<input
						class="form__input"
						type="url"
						id="settings-telegram-url"
						name="telegram_url"
						value="<?= e($values['telegram_url']) ?>"
						required
						aria-describedby="settings-telegram-url-error"<?= isset($errors['telegram_url']) ? ' aria-invalid="true"' : '' ?>
					/>
					<p class="form__error" id="settings-telegram-url-error" aria-live="polite"><?= e((string) ($errors['telegram_url'] ?? '')) ?></p>
				</div>

				<div class="form__field">
					<label class="form__label" for="settings-vk-url">ВКонтакте</label>
					<input
						class="form__input"
						type="url"
						id="settings-vk-url"
						name="vk_url"
						value="<?= e($values['vk_url']) ?>"
						required
						aria-describedby="settings-vk-url-error"<?= isset($errors['vk_url']) ? ' aria-invalid="true"' : '' ?>
					/>
					<p class="form__error" id="settings-vk-url-error" aria-live="polite"><?= e((string) ($errors['vk_url'] ?? '')) ?></p>
				</div>
			</div>
		</fieldset>

		<fieldset class="admin-card admin-card--fieldset">
			<legend class="admin-card__legend">Акция</legend>
			<div class="admin-card__fields">
				<div class="form__field">
					<label class="form__label" for="settings-discount">Скидка на первый кофе (%)</label>
					<input
						class="form__input"
						type="number"
						id="settings-discount"
						name="subscribe_discount_percent"
						value="<?= e($values['subscribe_discount_percent']) ?>"
						min="1"
						max="90"
						step="1"
						required
						aria-describedby="settings-discount-hint settings-discount-error"<?= isset($errors['subscribe_discount_percent']) ? ' aria-invalid="true"' : '' ?>
					/>
					<p class="form__hint" id="settings-discount-hint">Целое число от 1 до 90.</p>
					<p class="form__error" id="settings-discount-error" aria-live="polite"><?= e((string) ($errors['subscribe_discount_percent'] ?? '')) ?></p>
				</div>

				<div class="form__field">
					<label class="form__label" for="settings-promo-code">Промокод</label>
					<input
						class="form__input"
						type="text"
						id="settings-promo-code"
						name="promo_code"
						value="<?= e($values['promo_code']) ?>"
						maxlength="20"
						autocapitalize="characters"
						required
						aria-describedby="settings-promo-code-hint settings-promo-code-error"<?= isset($errors['promo_code']) ? ' aria-invalid="true"' : '' ?>
					/>
					<p class="form__hint" id="settings-promo-code-hint">От 3 до 20 латинских букв и цифр.</p>
					<p class="form__error" id="settings-promo-code-error" aria-live="polite"><?= e((string) ($errors['promo_code'] ?? '')) ?></p>
				</div>
			</div>
		</fieldset>

		<fieldset class="admin-card admin-card--fieldset">
			<legend class="admin-card__legend">Рейтинг</legend>
			<div class="admin-card__fields">
				<div class="form__field">
					<label class="form__label" for="settings-rating-value">Средняя оценка</label>
					<input
						class="form__input"
						type="number"
						id="settings-rating-value"
						name="rating_value"
						value="<?= e($values['rating_value']) ?>"
						min="1.0"
						max="5.0"
						step="0.1"
						required
						aria-describedby="settings-rating-value-hint settings-rating-value-error"<?= isset($errors['rating_value']) ? ' aria-invalid="true"' : '' ?>
					/>
					<p class="form__hint" id="settings-rating-value-hint">От 1.0 до 5.0 с шагом 0.1.</p>
					<p class="form__error" id="settings-rating-value-error" aria-live="polite"><?= e((string) ($errors['rating_value'] ?? '')) ?></p>
				</div>

				<div class="form__field">
					<label class="form__label" for="settings-rating-count">Число отзывов</label>
					<input
						class="form__input"
						type="number"
						id="settings-rating-count"
						name="rating_count"
						value="<?= e($values['rating_count']) ?>"
						min="0"
						max="100000"
						step="1"
						required
						aria-describedby="settings-rating-count-hint settings-rating-count-error"<?= isset($errors['rating_count']) ? ' aria-invalid="true"' : '' ?>
					/>
					<p class="form__hint" id="settings-rating-count-hint">От 0 до 100000.</p>
					<p class="form__error" id="settings-rating-count-error" aria-live="polite"><?= e((string) ($errors['rating_count'] ?? '')) ?></p>
				</div>
			</div>
		</fieldset>

		<div class="admin-toolbar__actions">
			<button class="btn btn--primary" type="submit">Сохранить настройки</button>
		</div>
	</form>
</section>
