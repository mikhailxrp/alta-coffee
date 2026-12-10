<!-- 4. Витрина хитов с ценами и вкладками -->
			<section class="showcase" id="hits" aria-labelledby="showcase-title">
				<img
					class="section-decor showcase__decor"
					src="/assets/img/aside-right-blur-bg.png"
					alt=""
					width="268"
					height="453"
					loading="lazy"
					decoding="async"
				/>

				<div class="container showcase__inner">
					<div class="section-heading section-heading--center">
						<h2 class="section-heading__title" id="showcase-title"<?= getContentBlock($contentBlocks, 'showcase.title')['attributes'] ?>>
							<?= getContentBlock($contentBlocks, 'showcase.title')['html'] ?>
						</h2>
						<p class="section-heading__lead"<?= getContentBlock($contentBlocks, 'showcase.lead')['attributes'] ?>>
							<?= getContentBlock($contentBlocks, 'showcase.lead')['html'] ?>
						</p>
					</div>

					<div class="tabs" data-tabs>
						<div
							class="tabs__list"
							role="tablist"
							aria-label="Категории витрины"
						>
							<button
								class="tabs__tab is-active"
								type="button"
								role="tab"
								id="tab-drinks"
								aria-selected="true"
								aria-controls="panel-drinks"
							>
								Напитки
							</button>
							<button
								class="tabs__tab"
								type="button"
								role="tab"
								id="tab-beans"
								aria-selected="false"
								aria-controls="panel-beans"
								tabindex="-1"
							>
								Зерно для дома
							</button>
							<button
								class="tabs__tab"
								type="button"
								role="tab"
								id="tab-merch"
								aria-selected="false"
								aria-controls="panel-merch"
								tabindex="-1"
							>
								Мерч
							</button>
						</div>

						<!-- Вкладка 1: Напитки -->
						<div
							class="tabs__panel"
							role="tabpanel"
							id="panel-drinks"
							aria-labelledby="tab-drinks"
							tabindex="0"
						>
							<ul class="showcase__list" id="drinks-list">
<?php foreach ($productsByCategory['drinks'] as $product): ?>
								<li class="showcase__item"<?= $product['is_hidden'] ? ' hidden data-expandable-item' : '' ?>>
									<?= renderTemplate('components/product-card', ['product' => $product]) ?>
								</li>
<?php endforeach; ?>
							</ul>

<?php if ($hasMoreDrinks): ?>
							<div class="showcase__more">
								<button
									class="btn btn--secondary"
									type="button"
									aria-expanded="false"
									aria-controls="drinks-list"
									data-expandable-toggle
									data-expand-label="Показать все напитки"
									data-collapse-label="Свернуть список"
								>
									Показать все напитки
								</button>
							</div>
<?php endif; ?>
						</div>

						<!-- Вкладка 2: Зерно для дома -->
						<div
							class="tabs__panel"
							role="tabpanel"
							id="panel-beans"
							aria-labelledby="tab-beans"
							tabindex="0"
							hidden
						>
							<ul class="showcase__list">
<?php foreach ($productsByCategory['beans'] as $product): ?>
								<li class="showcase__item">
									<?= renderTemplate('components/product-card', ['product' => $product]) ?>
								</li>
<?php endforeach; ?>
							</ul>
						</div>

						<!-- Вкладка 3: Чашки и термосы -->
						<div
							class="tabs__panel"
							role="tabpanel"
							id="panel-merch"
							aria-labelledby="tab-merch"
							tabindex="0"
							hidden
						>
							<ul class="showcase__list">
<?php foreach ($productsByCategory['merch'] as $product): ?>
								<li class="showcase__item">
									<?= renderTemplate('components/product-card', ['product' => $product]) ?>
								</li>
<?php endforeach; ?>
							</ul>
						</div>
					</div>
				</div>
			</section>
