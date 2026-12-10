<!-- 1. Первый экран (Hero) -->
			<section class="hero" aria-labelledby="hero-title">
				<div class="container hero__grid">
					<div class="hero__content">
						<p class="hero__eyebrow">
							Альта-Кофе · кофейня <?= e($settings['address_area']) ?>
						</p>
						<h1 class="hero__title" id="hero-title">
							Кофе, к которому
							<br />
							хочется вернуться.
						</h1>
						<p class="hero__lead">
							Обжариваем зерно каждую неделю и помогаем найти свой вкус: от мягкого
							шоколадно-орехового до яркого ягодного. Выпей чашку у нас или забери
							свежее зерно с помолом для дома.
						</p>
						<div class="hero__actions">
							<a class="btn btn--primary" href="#hits">Выбрать кофе</a>
							<a class="btn btn--link" href="#first-cup">
								Получить скидку на первый кофе
							</a>
						</div>
						<ul class="hero__meta" aria-label="Главные факты о кофейне">
							<li class="hero__meta-item"><?= e($settings['address_street']) ?></li>
							<li class="hero__meta-item">Ежедневно <?= e($settings['opens_at']) ?>–<?= e($settings['closes_at']) ?></li>
							<li class="hero__meta-item">Свежая обжарка каждую неделю</li>
						</ul>
					</div>

					<div class="hero__visual">
						<div class="hero__art">
							<svg class="hero__orbit hero__orbit--back" viewBox="0 0 1243 1265" aria-hidden="true" focusable="false">
								<ellipse cx="630" cy="750" rx="530" ry="180" transform="rotate(-26 630 750)"></ellipse>
								<ellipse cx="630" cy="750" rx="510" ry="160" transform="rotate(-26 630 750)"></ellipse>
							</svg>
						<img
							class="hero__image"
							src="/assets/img/hero-img.webp"
							alt="Белый фирменный стаканчик кофе «Альта-Кофе» с монограммой A и ботаническим узором"
							width="1243"
							height="1265"
							fetchpriority="high"
						/>
							<svg class="hero__orbit hero__orbit--front" viewBox="0 0 1243 1265" aria-hidden="true" focusable="false">
								<path d="M100 750a530 180 0 0 0 1060 0" transform="rotate(-26 630 750)"></path>
								<path d="M120 750a510 160 0 0 0 1020 0" transform="rotate(-26 630 750)"></path>
							</svg>
						</div>
					</div>
				</div>
			</section>
