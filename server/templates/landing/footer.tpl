<!-- 8. Подвал: локация, контакты и форма скидки на первый кофе -->
		<footer class="site-footer" id="contacts">
			<div class="container">
				<div class="site-footer__grid">
					<div class="site-footer__brand">
						<a
							class="logo logo--lg"
							href="#top"
							aria-label="Кофейня «Альта-Кофе» — наверх"
						>
							<span class="logo__mark" aria-hidden="true">A</span>
							<span class="logo__text">
								<span class="logo__name">Альта-Кофе</span>
								<span class="logo__sub">specialty coffee</span>
							</span>
						</a>
						<p class="site-footer__mission"<?= getContentBlock($contentBlocks, 'footer.mission')['attributes'] ?>>
							<?= getContentBlock($contentBlocks, 'footer.mission')['html'] ?>
						</p>
					</div>

					<div class="site-footer__contacts-block">
						<h2 class="site-footer__heading"<?= getContentBlock($contentBlocks, 'footer.contacts_title')['attributes'] ?>><?= getContentBlock($contentBlocks, 'footer.contacts_title')['html'] ?></h2>
						<address class="site-footer__contacts">
							<a
								class="site-footer__contact-link"
								href="mailto:<?= e($settings['email']) ?>"
							>
								<span
									class="btn btn--circle site-footer__icon-wrap"
									aria-hidden="true"
								>
									<svg
										focusable="false"
										width="18"
										height="18"
										viewBox="0 0 24 24"
										fill="none"
										stroke="currentColor"
										stroke-width="1.8"
										stroke-linecap="round"
										stroke-linejoin="round"
									>
										<rect x="3" y="5" width="18" height="14" rx="2"></rect>
										<path d="m3 7 9 6 9-6"></path>
									</svg>
								</span>
								<span><?= e($settings['email']) ?></span>
							</a>
							<a class="site-footer__contact-link" href="<?= e($phoneHref) ?>">
								<span
									class="btn btn--circle site-footer__icon-wrap"
									aria-hidden="true"
								>
									<svg
										focusable="false"
										width="18"
										height="18"
										viewBox="0 0 24 24"
										fill="none"
										stroke="currentColor"
										stroke-width="1.8"
										stroke-linecap="round"
										stroke-linejoin="round"
									>
										<path
											d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6A19.79 19.79 0 0 1 2.12 4.18 2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.12.9.34 1.78.65 2.62a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.46-1.22a2 2 0 0 1 2.11-.45c.84.31 1.72.53 2.62.65A2 2 0 0 1 22 16.92Z"
										></path>
									</svg>
								</span>
								<span><?= e($settings['phone']) ?></span>
							</a>
						</address>
						<ul class="site-footer__socials" aria-label="Мы в соцсетях">
							<li>
								<a
									class="btn btn--circle"
									href="<?= e($settings['telegram_url']) ?>"
									target="_blank"
									rel="noopener noreferrer"
									aria-label="Telegram кофейни «Альта-Кофе» (откроется в новой вкладке)"
								>
									<svg
										aria-hidden="true"
										focusable="false"
										width="18"
										height="18"
										viewBox="0 0 24 24"
										fill="none"
										stroke="currentColor"
										stroke-width="1.8"
										stroke-linecap="round"
										stroke-linejoin="round"
									>
										<path
											d="M21 5 2 12.5l7 1.5M21 5l-2.5 15L9 14M21 5 9 14v5l3.5-3"
										></path>
									</svg>
								</a>
							</li>
							<li>
								<a
									class="btn btn--circle"
									href="<?= e($settings['vk_url']) ?>"
									target="_blank"
									rel="noopener noreferrer"
									aria-label="ВКонтакте кофейни «Альта-Кофе» (откроется в новой вкладке)"
								>
									<svg
										aria-hidden="true"
										focusable="false"
										width="18"
										height="18"
										viewBox="0 0 24 24"
										fill="none"
										stroke="currentColor"
										stroke-width="1.8"
										stroke-linecap="round"
										stroke-linejoin="round"
									>
										<path
											d="M3 7c.2 6.8 3.6 10.9 9.6 10.9h.4v-3.9c2.2.2 3.9 1.8 4.6 3.9H21c-.8-3-3-4.6-4.4-5.2 1.4-.8 3.3-2.7 3.8-5.7h-3.1c-.6 2.3-2.5 4.4-4.3 4.6V7h-3v8.1C8.3 14.7 6.3 12 6.1 7H3Z"
										></path>
									</svg>
								</a>
							</li>
						</ul>
					</div>

					<div class="site-footer__location">
						<h2 class="site-footer__heading">Встретимся <?= e($settings['address_area']) ?></h2>
						<p class="site-footer__address">
							<strong><?= e($settings['address_street']) ?></strong>
							— <?= e($addressNote) ?>.
							<br />
							Ждём тебя ежедневно с
							<time datetime="<?= e($settings['opens_at']) ?>"><?= e($settings['opens_at']) ?></time>
							до
							<time datetime="<?= e($settings['closes_at']) ?>"><?= e($settings['closes_at']) ?></time>
							.
						</p>
						<button
							class="site-footer__route-link"
							type="button"
							data-modal-open="question-modal"<?= getContentBlock($contentBlocks, 'footer.route_link')['attributes'] ?>
						>
							<?= getContentBlock($contentBlocks, 'footer.route_link')['html'] ?>
							<svg
								aria-hidden="true"
								focusable="false"
								width="16"
								height="16"
								viewBox="0 0 24 24"
								fill="none"
								stroke="currentColor"
								stroke-width="2"
								stroke-linecap="round"
								stroke-linejoin="round"
							>
								<path d="M5 12h14M13 5l7 7-7 7"></path>
							</svg>
						</button>
					</div>

					<div class="site-footer__subscribe" id="first-cup">
						<h2 class="site-footer__heading">Попробуй первый кофе со скидкой <?= e((string) $settings['subscribe_discount_percent']) ?>%</h2>
						<p class="site-footer__subscribe-note"<?= getContentBlock($contentBlocks, 'footer.subscribe_note')['attributes'] ?>>
							<?= getContentBlock($contentBlocks, 'footer.subscribe_note')['html'] ?>
						</p>
						<form
							class="form form--subscribe"
							action="/forms/subscribe"
							method="post"
							novalidate
							data-form
							data-form-kind="subscribe"
						>
							<input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>" />
							<div class="form__field">
								<label class="sr-only" for="subscribe-email">
									Электронная почта
								</label>
								<input
									class="form__input form__input--pill"
									type="email"
									id="subscribe-email"
									name="email"
									autocomplete="email"
									placeholder="Твоя почта"
									required
									aria-describedby="subscribe-email-error"
								/>
								<p
									class="form__error"
									id="subscribe-email-error"
									aria-live="polite"
								></p>
							</div>
							<button class="btn btn--primary" type="submit"<?= getContentBlock($contentBlocks, 'footer.subscribe_button')['attributes'] ?>>
								<?= getContentBlock($contentBlocks, 'footer.subscribe_button')['html'] ?>
							</button>
						</form>
					</div>
				</div>

				<div class="site-footer__bottom">
					<p class="site-footer__copy">
						<small<?= getContentBlock($contentBlocks, 'footer.copyright')['attributes'] ?>><?= getContentBlock($contentBlocks, 'footer.copyright')['html'] ?></small>
					</p>
					<nav class="site-footer__legal" aria-label="Правовая информация">
						<a class="site-footer__legal-link" href="#top">Наверх</a>
						<a class="site-footer__legal-link" href="#faq">Отвечаем на вопросы</a>
					</nav>
				</div>
			</div>
		</footer>
