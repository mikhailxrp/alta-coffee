<!DOCTYPE html>
<html lang="ru">
	<head>
		<meta charset="UTF-8" />
		<meta name="viewport" content="width=device-width, initial-scale=1" />
		<meta name="description" content="Панель управления кофейни «Альта-Кофе»." />
		<meta name="robots" content="noindex, nofollow" />
		<title><?= e($pageTitle) ?></title>
		<link rel="icon" type="image/svg+xml" href="/assets/img/favicon.svg" />
		<link rel="stylesheet" href="<?= e(asset('assets/css/admin.css')) ?>" />
		<script type="module" src="<?= e(asset('assets/js/admin.js')) ?>"></script>
	</head>
	<body class="admin-layout">
		<a class="skip-link" href="#main">Перейти к основному содержимому</a>

		<header class="admin-layout__header">
			<div class="container admin-layout__header-inner">
				<a class="logo" href="/admin">
					<span class="logo__mark" aria-hidden="true">A</span>
					<span class="logo__text">
						<span class="logo__name">Альта-Кофе</span>
						<span class="logo__sub">админ-панель</span>
					</span>
				</a>

				<div class="admin-layout__user">
					<a class="admin-layout__site-link" href="/" target="_blank" rel="noopener noreferrer">
						Открыть сайт <span class="sr-only">(откроется в новой вкладке)</span>
					</a>
					<span class="admin-layout__login"><?= e($adminLogin) ?></span>
					<form class="admin-layout__logout-form" action="/admin/logout" method="post">
						<input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>" />
						<button class="btn btn--secondary admin-layout__logout-btn" type="submit">
							Выход
						</button>
					</form>
				</div>
			</div>

			<nav class="admin-nav" aria-label="Разделы админ-панели">
				<div class="container">
					<ul class="admin-nav__list">
<?php foreach ($navItems as $item): ?>
						<li class="admin-nav__item">
							<a
								class="admin-nav__link<?= $activeNav === $item['key'] ? ' is-active' : '' ?>"
								href="<?= e($item['href']) ?>"<?= $activeNav === $item['key'] ? ' aria-current="page"' : '' ?>
							>
								<?= e($item['label']) ?>
							</a>
						</li>
<?php endforeach; ?>
					</ul>
				</div>
			</nav>
		</header>

		<main class="admin-layout__main" id="main">
			<div class="container admin-layout__content">
				<?= $flashHtml ?>
				<?= $content ?>
			</div>
		</main>

		<footer class="admin-layout__footer">
			<div class="container">
				<p class="admin-layout__footer-text">
					<small>Панель управления «Альта-Кофе»</small>
				</p>
			</div>
		</footer>

		<dialog
			class="modal"
			id="admin-confirm-dialog"
			aria-labelledby="admin-confirm-title"
			data-admin-confirm-dialog
		>
			<div class="modal__box">
				<div class="modal__header">
					<h2 class="modal__title" id="admin-confirm-title">Подтверди действие</h2>
					<button
						class="btn btn--circle modal__close"
						type="button"
						aria-label="Закрыть окно"
						data-admin-confirm-cancel
					>
						<svg
							aria-hidden="true"
							focusable="false"
							width="18"
							height="18"
							viewBox="0 0 24 24"
							fill="none"
							stroke="currentColor"
							stroke-width="2"
							stroke-linecap="round"
						>
							<path d="M18 6 6 18M6 6l12 12"></path>
						</svg>
					</button>
				</div>
				<p class="modal__desc" data-admin-confirm-text>Удалить выбранную запись?</p>
				<div class="admin-toolbar__actions">
					<button
						class="btn btn--secondary"
						type="button"
						data-admin-confirm-cancel
					>
						Отмена
					</button>
					<button
						class="btn btn--primary"
						type="button"
						data-admin-confirm-submit
					>
						Подтвердить
					</button>
				</div>
			</div>
		</dialog>
	</body>
</html>
