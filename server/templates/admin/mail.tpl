<section class="admin-section" aria-labelledby="mail-settings-title">
	<div class="admin-toolbar">
		<div>
			<h1 class="admin-toolbar__title" id="mail-settings-title">Почта</h1>
			<p class="admin-toolbar__subtitle">Настройки SMTP для уведомлений о заявках и рассылок подписчикам.</p>
		</div>
		<div class="admin-toolbar__actions">
			<form class="admin-table__inline-form" action="/admin/mail/test" method="post">
				<input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>" />
				<button class="btn btn--secondary" type="submit">Отправить тестовое письмо</button>
			</form>
		</div>
	</div>

<?php if ($isPasswordUnreadable): ?>
	<p class="notify notify--error" role="alert">Пароль не удаётся прочитать — введите его заново.</p>
<?php endif; ?>

<?php if ($errors !== []): ?>
	<p class="notify notify--error" role="alert">Проверь выделенные поля и сохрани форму ещё раз.</p>
<?php endif; ?>

	<form class="form" action="/admin/mail" method="post" novalidate>
		<input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>" />

		<fieldset class="admin-card admin-card--fieldset">
			<legend class="admin-card__legend">Уведомления</legend>
			<div class="admin-card__fields">
				<div class="form__field admin-card__field--full">
					<label class="admin-card__checkbox" for="mail-is-enabled">
						<input
							class="admin-card__checkbox-input"
							type="checkbox"
							id="mail-is-enabled"
							name="is_enabled"
							value="1"<?= $values['is_enabled'] === '1' ? ' checked' : '' ?>
						/>
						<span>Отправлять письма</span>
					</label>
				</div>

				<div class="form__field">
					<label class="admin-card__checkbox" for="mail-notify-orders">
						<input
							class="admin-card__checkbox-input"
							type="checkbox"
							id="mail-notify-orders"
							name="notify_orders"
							value="1"<?= $values['notify_orders'] === '1' ? ' checked' : '' ?>
						/>
						<span>О новых заказах</span>
					</label>
				</div>

				<div class="form__field">
					<label class="admin-card__checkbox" for="mail-notify-questions">
						<input
							class="admin-card__checkbox-input"
							type="checkbox"
							id="mail-notify-questions"
							name="notify_questions"
							value="1"<?= $values['notify_questions'] === '1' ? ' checked' : '' ?>
						/>
						<span>О новых вопросах</span>
					</label>
				</div>
			</div>
		</fieldset>

		<fieldset class="admin-card admin-card--fieldset">
			<legend class="admin-card__legend">Сервер</legend>
			<div class="admin-card__fields">
				<div class="form__field">
					<label class="form__label" for="mail-host">SMTP-сервер</label>
					<input
						class="form__input"
						type="text"
						id="mail-host"
						name="host"
						value="<?= e($values['host']) ?>"
						maxlength="255"
						autocomplete="off"
						aria-describedby="mail-host-error"<?= isset($errors['host']) ? ' aria-invalid="true"' : '' ?>
					/>
					<p class="form__error" id="mail-host-error" aria-live="polite"><?= e((string) ($errors['host'] ?? '')) ?></p>
				</div>

				<div class="form__field">
					<label class="form__label" for="mail-port">Порт</label>
					<input
						class="form__input"
						type="number"
						id="mail-port"
						name="port"
						value="<?= e($values['port']) ?>"
						min="1"
						max="65535"
						step="1"
						required
						aria-describedby="mail-port-error"<?= isset($errors['port']) ? ' aria-invalid="true"' : '' ?>
					/>
					<p class="form__error" id="mail-port-error" aria-live="polite"><?= e((string) ($errors['port'] ?? '')) ?></p>
				</div>

				<div class="form__field admin-card__field--full">
					<label class="form__label" for="mail-encryption">Шифрование</label>
					<select
						class="form__select"
						id="mail-encryption"
						name="encryption"
						aria-describedby="mail-encryption-error"<?= isset($errors['encryption']) ? ' aria-invalid="true"' : '' ?>
					>
<?php foreach ($encryptionOptions as $encryptionKey => $encryptionLabel): ?>
						<option value="<?= e($encryptionKey) ?>"<?= $values['encryption'] === $encryptionKey ? ' selected' : '' ?>>
							<?= e($encryptionLabel) ?>
						</option>
<?php endforeach; ?>
					</select>
					<p class="form__error" id="mail-encryption-error" aria-live="polite"><?= e((string) ($errors['encryption'] ?? '')) ?></p>
				</div>

				<div class="form__field">
					<label class="form__label" for="mail-username">Логин</label>
					<input
						class="form__input"
						type="text"
						id="mail-username"
						name="username"
						value="<?= e($values['username']) ?>"
						maxlength="255"
						autocomplete="username"
						aria-describedby="mail-username-error"<?= isset($errors['username']) ? ' aria-invalid="true"' : '' ?>
					/>
					<p class="form__error" id="mail-username-error" aria-live="polite"><?= e((string) ($errors['username'] ?? '')) ?></p>
				</div>

				<div class="form__field">
					<label class="form__label" for="mail-password">Пароль SMTP</label>
					<input
						class="form__input"
						type="password"
						id="mail-password"
						name="password"
						value=""
						maxlength="255"
						autocomplete="new-password"
						aria-describedby="mail-password-status mail-password-hint mail-password-error"<?= isset($errors['password']) ? ' aria-invalid="true"' : '' ?>
					/>
					<p class="form__hint" id="mail-password-status">
						<?= $hasSavedPassword ? 'Пароль сохранён. Оставьте поле пустым, чтобы не менять.' : 'Пароль не задан.' ?>
					</p>
					<p class="form__hint" id="mail-password-hint">
						Яндекс, Mail.ru и Gmail требуют отдельный пароль приложения, а не пароль от почты.
					</p>
					<p class="form__error" id="mail-password-error" aria-live="polite"><?= e((string) ($errors['password'] ?? '')) ?></p>
				</div>

<?php if ($hasSavedPassword): ?>
				<div class="form__field admin-card__field--full">
					<label class="admin-card__checkbox" for="mail-delete-password">
						<input
							class="admin-card__checkbox-input"
							type="checkbox"
							id="mail-delete-password"
							name="delete_password"
							value="1"<?= $values['delete_password'] === '1' ? ' checked' : '' ?>
						/>
						<span>Удалить сохранённый пароль</span>
					</label>
				</div>
<?php endif; ?>
			</div>
		</fieldset>

		<fieldset class="admin-card admin-card--fieldset">
			<legend class="admin-card__legend">Письма</legend>
			<div class="admin-card__fields">
				<div class="form__field">
					<label class="form__label" for="mail-from-email">Адрес отправителя</label>
					<input
						class="form__input"
						type="email"
						id="mail-from-email"
						name="from_email"
						value="<?= e($values['from_email']) ?>"
						maxlength="254"
						autocomplete="email"
						aria-describedby="mail-from-email-hint mail-from-email-error"<?= isset($errors['from_email']) ? ' aria-invalid="true"' : '' ?>
					/>
					<p class="form__hint" id="mail-from-email-hint">Используется для уведомлений и рассылок.</p>
					<p class="form__error" id="mail-from-email-error" aria-live="polite"><?= e((string) ($errors['from_email'] ?? '')) ?></p>
				</div>

				<div class="form__field">
					<label class="form__label" for="mail-from-name">Имя отправителя</label>
					<input
						class="form__input"
						type="text"
						id="mail-from-name"
						name="from_name"
						value="<?= e($values['from_name']) ?>"
						maxlength="100"
						aria-describedby="mail-from-name-error"<?= isset($errors['from_name']) ? ' aria-invalid="true"' : '' ?>
					/>
					<p class="form__error" id="mail-from-name-error" aria-live="polite"><?= e((string) ($errors['from_name'] ?? '')) ?></p>
				</div>

				<div class="form__field admin-card__field--full">
					<label class="form__label" for="mail-recipients">Получатели уведомлений</label>
					<textarea
						class="form__textarea"
						id="mail-recipients"
						name="recipients"
						rows="4"
						aria-describedby="mail-recipients-hint mail-recipients-error"<?= isset($errors['recipients']) ? ' aria-invalid="true"' : '' ?>
					><?= e($values['recipients']) ?></textarea>
					<p class="form__hint" id="mail-recipients-hint">От 1 до 5 адресов, по одному на строку. Сюда же приходят тестовые письма.</p>
					<p class="form__error" id="mail-recipients-error" aria-live="polite"><?= e((string) ($errors['recipients'] ?? '')) ?></p>
				</div>
			</div>
		</fieldset>

		<div class="admin-toolbar__actions">
			<button class="btn btn--primary" type="submit">Сохранить настройки</button>
		</div>
	</form>
</section>

<section class="admin-section" aria-labelledby="mail-log-title">
	<div class="admin-toolbar">
		<div>
			<h2 class="admin-toolbar__title" id="mail-log-title">Журнал отправок</h2>
			<p class="admin-toolbar__subtitle">Последние 20 писем: уведомления о заказах и вопросах, тестовые отправки.</p>
		</div>
	</div>

<?php if ($logEntries === []): ?>
	<div class="admin-card">
		<p class="admin-card__label">Писем ещё не было.</p>
	</div>
<?php else: ?>
	<div class="admin-table__wrap">
		<table class="admin-table">
			<caption class="admin-table__caption">
				Показано записей: <?= e((string) count($logEntries)) ?>
			</caption>
			<thead class="admin-table__head">
				<tr>
					<th class="admin-table__cell admin-table__cell--head" scope="col">Дата</th>
					<th class="admin-table__cell admin-table__cell--head" scope="col">Тип</th>
					<th class="admin-table__cell admin-table__cell--head" scope="col">Получатели</th>
					<th class="admin-table__cell admin-table__cell--head" scope="col">Тема</th>
					<th class="admin-table__cell admin-table__cell--head" scope="col">Статус</th>
					<th class="admin-table__cell admin-table__cell--head" scope="col">Ошибка</th>
				</tr>
			</thead>
			<tbody>
<?php foreach ($logEntries as $entry): ?>
				<tr class="admin-table__row">
					<td class="admin-table__cell admin-table__cell--nowrap">
						<?= e((string) $entry['created_label']) ?>
					</td>
					<td class="admin-table__cell admin-table__cell--nowrap">
						<?= e((string) $entry['kind_label']) ?>
					</td>
					<td class="admin-table__cell">
						<?= e((string) $entry['recipients']) ?>
					</td>
					<th class="admin-table__cell" scope="row">
						<?= e((string) $entry['subject']) ?>
					</th>
					<td class="admin-table__cell admin-table__cell--nowrap">
<?php if ((string) $entry['status'] === 'sent'): ?>
						<span class="admin-table__badge admin-table__badge--published">Отправлено</span>
<?php else: ?>
						<span class="admin-table__badge admin-table__badge--danger">Ошибка</span>
<?php endif; ?>
					</td>
					<td class="admin-table__cell">
<?php if ((string) $entry['error'] !== ''): ?>
						<span class="admin-table__text"><?= e((string) $entry['error']) ?></span>
<?php else: ?>
						<span class="admin-table__meta">—</span>
<?php endif; ?>
					</td>
				</tr>
<?php endforeach; ?>
			</tbody>
		</table>
	</div>
<?php endif; ?>
</section>
