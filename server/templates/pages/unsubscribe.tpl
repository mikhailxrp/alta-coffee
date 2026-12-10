<?php
$pageTitle = $state === 'invalid'
	? 'Ссылка недействительна — Альта-Кофе'
	: 'Отписка от рассылки — Альта-Кофе';
$pageDescription = 'Управление подпиской на рассылку кофейни «Альта-Кофе».';
?>
<!doctype html>
<html lang="ru">
	<head>
		<meta charset="UTF-8" />
		<meta name="viewport" content="width=device-width, initial-scale=1" />
		<meta name="description" content="<?= e($pageDescription) ?>" />
		<meta name="robots" content="noindex, nofollow" />
		<meta name="theme-color" content="#eeeff1" />
		<title><?= e($pageTitle) ?></title>
		<link rel="icon" type="image/svg+xml" href="/assets/img/favicon.svg" />
		<link rel="apple-touch-icon" sizes="180x180" href="/assets/img/apple-touch-icon.png" />
		<link rel="stylesheet" href="<?= e(asset('assets/css/main.css')) ?>" />
		<script type="module" src="<?= e(asset('assets/js/main.js')) ?>"></script>
	</head>
	<body class="error-page" id="top">
		<a class="skip-link" href="#main">Перейти к основному содержимому</a>

		<header class="site-header">
			<div class="container site-header__inner">
				<a class="logo" href="/" aria-label="Кофейня «Альта-Кофе» — на главную">
					<span class="logo__mark" aria-hidden="true">A</span>
					<span class="logo__text">
						<span class="logo__name">Альта-Кофе</span>
						<span class="logo__sub">specialty coffee</span>
					</span>
				</a>

				<nav
					class="site-nav"
					id="site-nav"
					aria-label="Основная навигация"
					data-mobile-menu
				>
					<ul class="site-nav__list">
						<li class="site-nav__item">
							<a class="site-nav__link" href="/#assortment" data-mobile-menu-link>
								Ассортимент
							</a>
						</li>
						<li class="site-nav__item">
							<a class="site-nav__link" href="/#roast" data-mobile-menu-link>
								Обжарка
							</a>
						</li>
						<li class="site-nav__item">
							<a class="site-nav__link" href="/#hits" data-mobile-menu-link>
								Хиты
							</a>
						</li>
						<li class="site-nav__item">
							<a class="site-nav__link" href="/#faq" data-mobile-menu-link>
								Вопросы
							</a>
						</li>
						<li class="site-nav__item">
							<a class="site-nav__link" href="/#reviews" data-mobile-menu-link>
								Отзывы
							</a>
						</li>
						<li class="site-nav__item">
							<a class="site-nav__link" href="/#contacts" data-mobile-menu-link>
								Кофейня
							</a>
						</li>
					</ul>
					<div class="site-nav__mobile-action">
						<a class="btn btn--primary" href="/#hits" data-mobile-menu-link>
							Выбрать кофе
						</a>
					</div>
				</nav>

				<div class="site-header__actions">
					<a class="btn btn--primary site-header__cta" href="/#hits">
						Выбрать кофе
					</a>

					<button
						class="btn btn--circle site-header__burger"
						type="button"
						aria-label="Открыть меню навигации"
						aria-expanded="false"
						aria-controls="site-nav"
						data-mobile-menu-toggle
					>
						<svg
							class="site-header__burger-icon"
							aria-hidden="true"
							focusable="false"
							width="22"
							height="22"
							viewBox="0 0 24 24"
							fill="none"
							stroke="currentColor"
							stroke-width="2"
							stroke-linecap="round"
						>
							<path d="M4 7h16M4 12h16M4 17h16"></path>
						</svg>
					</button>
				</div>
			</div>
		</header>

		<main class="error-page__main" id="main">
			<section class="hero" aria-labelledby="unsubscribe-title">
				<div class="container">
					<div class="hero__content">
<?php if ($state === 'confirm'): ?>
						<p class="hero__eyebrow">Рассылка Альта-Кофе</p>
						<h1 class="hero__title" id="unsubscribe-title">Отписаться от рассылки Альта-Кофе?</h1>
						<p class="hero__lead">
							После подтверждения мы больше не будем присылать письма об акциях и новых лотах.
							Если передумаешь, всегда можно подписаться заново на сайте.
						</p>
						<div class="hero__actions">
							<form action="/unsubscribe/<?= e($token) ?>" method="post">
								<input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>" />
								<button class="btn btn--primary" type="submit">Отписаться</button>
							</form>
							<a class="btn btn--link" href="/">Остаться и вернуться на сайт</a>
						</div>
<?php elseif ($state === 'done'): ?>
						<p class="hero__eyebrow">Подписка отключена</p>
						<h1 class="hero__title" id="unsubscribe-title">Готово, ты отписан(а) от рассылки</h1>
						<p class="hero__lead">
							Мы больше не будем присылать письма на твой адрес. Заглядывай за кофе на Покровку — мы всегда рады.
						</p>
						<div class="hero__actions">
							<a class="btn btn--primary" href="/">На главную</a>
							<a class="btn btn--link" href="/#hits">Посмотреть меню</a>
						</div>
<?php else: ?>
						<p class="hero__eyebrow">Ошибка 404</p>
						<h1 class="hero__title" id="unsubscribe-title">Ссылка недействительна</h1>
						<p class="hero__lead">
							Проверь, что ссылка из письма скопирована полностью, или вернись на главную страницу кофейни.
						</p>
						<div class="hero__actions">
							<a class="btn btn--primary" href="/">На главную</a>
							<a class="btn btn--link" href="/#contacts">Контакты кофейни</a>
						</div>
<?php endif; ?>
					</div>
				</div>
			</section>
		</main>

		<footer class="site-footer" id="contacts">
			<div class="container">
				<div class="site-footer__bottom">
					<p class="site-footer__copy">
						<small>© 2026 Кофейня «Альта-Кофе».</small>
					</p>
					<nav class="site-footer__legal" aria-label="Навигация в подвале">
						<a class="site-footer__legal-link" href="/">Главная</a>
						<a class="site-footer__legal-link" href="/#contacts">Контакты</a>
					</nav>
				</div>
			</div>
		</footer>
	</body>
</html>
