<!doctype html>
<html lang="ru">
	<head>
		<meta charset="UTF-8" />
		<meta name="viewport" content="width=device-width, initial-scale=1" />
		<meta
			name="description"
			content="Запрошенная страница не найдена. Вернитесь на главную страницу кофейни «Альта-Кофе»."
		/>
		<meta name="robots" content="noindex, follow" />
		<meta name="theme-color" content="#eeeff1" />
		<title>Страница не найдена (404) — Альта-Кофе</title>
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
			<section class="hero" aria-labelledby="error-title">
				<div class="container">
					<div class="hero__content">
						<p class="hero__eyebrow">Ошибка 404 · страница не найдена</p>
						<h1 class="hero__title" id="error-title">
							Этой страницы нет,
							<br />
							но кофе всё ещё здесь.
						</h1>
						<p class="hero__lead">
							Возможно, ссылка устарела или в адресе есть опечатка. Вернись на
							главную страницу, чтобы посмотреть напитки, свежее зерно и адрес
							кофейни.
						</p>
						<div class="hero__actions">
							<a class="btn btn--primary" href="/">На главную</a>
							<a class="btn btn--link" href="/#hits">Перейти к ассортименту</a>
						</div>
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
