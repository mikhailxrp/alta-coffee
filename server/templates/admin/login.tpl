<section class="admin-card admin-card--auth" aria-labelledby="admin-login-title">
	<div class="admin-card__head">
		<a class="logo" href="/">
			<span class="logo__mark" aria-hidden="true">A</span>
			<span class="logo__text">
				<span class="logo__name">Альта-Кофе</span>
				<span class="logo__sub">админ-панель</span>
			</span>
		</a>
		<h1 class="admin-card__title" id="admin-login-title">Вход в панель управления</h1>
	</div>

<?php if ($formError !== ''): ?>
	<p class="notify notify--error" role="alert"><?= e($formError) ?></p>
<?php endif; ?>

	<form class="form" action="/admin/login" method="post" novalidate>
		<input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>" />

		<div class="form__field">
			<label class="form__label" for="admin-login">Логин</label>
			<input
				class="form__input"
				type="text"
				id="admin-login"
				name="login"
				value="<?= e($login) ?>"
				autocomplete="username"
				required
				aria-describedby="admin-login-error"<?= isset($errors['login']) ? ' aria-invalid="true"' : '' ?>
			/>
			<p class="form__error" id="admin-login-error" aria-live="polite"><?= e((string) ($errors['login'] ?? '')) ?></p>
		</div>

		<div class="form__field">
			<label class="form__label" for="admin-password">Пароль</label>
			<input
				class="form__input"
				type="password"
				id="admin-password"
				name="password"
				autocomplete="current-password"
				required
				aria-describedby="admin-password-error"<?= isset($errors['password']) ? ' aria-invalid="true"' : '' ?>
			/>
			<p class="form__error" id="admin-password-error" aria-live="polite"><?= e((string) ($errors['password'] ?? '')) ?></p>
		</div>

		<button class="btn btn--primary" type="submit">Войти</button>
	</form>
</section>
