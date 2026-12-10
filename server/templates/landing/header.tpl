		<header class="site-header">
			<div class="container site-header__inner">
				<a class="logo" href="#top" aria-label="Кофейня «Альта-Кофе» — наверх">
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
							<a
								class="site-nav__link"
								href="#assortment"
								data-mobile-menu-link
							>
								Ассортимент
							</a>
						</li>
						<li class="site-nav__item">
							<a class="site-nav__link" href="#roast" data-mobile-menu-link>
								Обжарка
							</a>
						</li>
						<li class="site-nav__item">
							<a class="site-nav__link" href="#hits" data-mobile-menu-link>
								Хиты
							</a>
						</li>
						<li class="site-nav__item">
							<a class="site-nav__link" href="#faq" data-mobile-menu-link>
								Вопросы
							</a>
						</li>
						<li class="site-nav__item">
							<a class="site-nav__link" href="#reviews" data-mobile-menu-link>
								Отзывы
							</a>
						</li>
						<li class="site-nav__item">
							<a class="site-nav__link" href="#contacts" data-mobile-menu-link>
								Кофейня
							</a>
						</li>
					</ul>
					<div class="site-nav__mobile-action">
						<button
							class="btn btn--primary"
							type="button"
							data-modal-open="question-modal"
							data-mobile-menu-link
						>
							Задать вопрос
						</button>
					</div>
				</nav>

				<div class="site-header__actions">
					<button
						class="btn btn--primary site-header__cta"
						type="button"
						data-modal-open="question-modal"
					>
						Задать вопрос
					</button>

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
