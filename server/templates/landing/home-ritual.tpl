<!-- 5. Кофе дома, как в кофейне -->
			<section
				class="home-ritual"
				id="home-coffee"
				aria-labelledby="home-ritual-title"
			>
				<img
					class="section-decor home-ritual__decor"
					src="/assets/img/asside-bottom-bg.png"
					alt=""
					width="308"
					height="641"
					loading="lazy"
					decoding="async"
				/>

				<div class="container home-ritual__grid">
					<div class="home-ritual__content">
						<h2 class="section-heading__title" id="home-ritual-title"<?= getContentBlock($contentBlocks, 'home_ritual.title')['attributes'] ?>>
							<?= getContentBlock($contentBlocks, 'home_ritual.title')['html'] ?>
						</h2>
						<p class="home-ritual__text"<?= getContentBlock($contentBlocks, 'home_ritual.text')['attributes'] ?>>
							<?= getContentBlock($contentBlocks, 'home_ritual.text')['html'] ?>
						</p>
						<ul
							class="home-ritual__methods"
							aria-label="Доступные способы помола"
						>
							<li class="home-ritual__method">Турка</li>
							<li class="home-ritual__method">Гейзерка</li>
							<li class="home-ritual__method">Френч-пресс</li>
							<li class="home-ritual__method">Фильтр</li>
							<li class="home-ritual__method">Эспрессо</li>
							<li class="home-ritual__method">В зерне</li>
						</ul>
						<div class="home-ritual__actions">
							<a class="btn btn--primary" href="#first-cup">
								Получить скидку <?= e((string) $settings['subscribe_discount_percent']) ?>%
							</a>
						</div>
					</div>

					<div class="home-ritual__visual">
						<div class="home-ritual__art">
							<svg class="home-ritual__orbit home-ritual__orbit--back" viewBox="0 0 1448 1086" aria-hidden="true" focusable="false">
								<ellipse cx="724" cy="735" rx="650" ry="170" transform="rotate(-26 724 735)"></ellipse>
								<ellipse cx="724" cy="735" rx="625" ry="145" transform="rotate(-26 724 735)"></ellipse>
							</svg>
						<img
							class="home-ritual__image"
							src="/assets/img/favorite_coffee.webp"
							alt="Пачка кофе, кофейные зёрна и молотый кофе"
							width="1448"
							height="1086"
							loading="lazy"
							decoding="async"
						/>
							<svg class="home-ritual__orbit home-ritual__orbit--front" viewBox="0 0 1448 1086" aria-hidden="true" focusable="false">
								<path d="M74 735a650 170 0 0 0 1300 0" transform="rotate(-26 724 735)"></path>
								<path d="M99 735a625 145 0 0 0 1250 0" transform="rotate(-26 724 735)"></path>
							</svg>
						</div>
					</div>
				</div>
			</section>
