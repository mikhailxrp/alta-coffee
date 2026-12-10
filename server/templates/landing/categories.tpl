<!-- 2. Категории ассортимента -->
			<section
				class="categories"
				id="assortment"
				aria-labelledby="categories-title"
			>
				<img
					class="section-decor categories__decor"
					src="/assets/img/aside-left-bg.png"
					alt=""
					width="405"
					height="690"
					loading="lazy"
					decoding="async"
				/>

				<div class="container categories__inner">
					<div class="section-heading section-heading--center">
						<h2 class="section-heading__title" id="categories-title"<?= getContentBlock($contentBlocks, 'categories.title')['attributes'] ?>>
							<?= getContentBlock($contentBlocks, 'categories.title')['html'] ?>
						</h2>
						<p class="section-heading__lead"<?= getContentBlock($contentBlocks, 'categories.lead')['attributes'] ?>>
							<?= getContentBlock($contentBlocks, 'categories.lead')['html'] ?>
						</p>
					</div>

					<ul class="categories__list">
						<li class="categories__item">
							<article class="card card--category">
								<div class="card__head">
									<h3 class="card__title"<?= getContentBlock($contentBlocks, 'categories.drinks_title')['attributes'] ?>><?= getContentBlock($contentBlocks, 'categories.drinks_title')['html'] ?></h3>
									<p class="card__desc"<?= getContentBlock($contentBlocks, 'categories.drinks_text')['attributes'] ?>>
										<?= getContentBlock($contentBlocks, 'categories.drinks_text')['html'] ?>
									</p>
								</div>
								<div class="card__illustration" aria-hidden="true">
									<svg
										class="card__svg"
										focusable="false"
										width="96"
										height="96"
										viewBox="0 0 96 96"
										fill="none"
										stroke="currentColor"
										stroke-width="1.6"
										stroke-linecap="round"
										stroke-linejoin="round"
									>
										<ellipse cx="48" cy="83" rx="29" ry="3"></ellipse>
										<path d="M25 34h46l-4 40a6 6 0 0 1-6 5H35a6 6 0 0 1-6-5l-4-40ZM23 29h50v5H23zM28 24h40l3 5H25l3-5Z"></path>
										<path d="M27 46h42M29 68h38M43 64l5-14 5 14m-8-5h6"></path>
										<path d="M41 18c-4-4 4-5 0-9M53 18c-4-4 4-5 0-9"></path>
										<path d="M15 50h5M17 45v10M76 57h5M78.5 54.5v5"></path>
									</svg>
								</div>
								<a
									class="btn btn--primary"
									href="#hits"
									data-tab-jump="tab-drinks"<?= getContentBlock($contentBlocks, 'categories.drinks_link')['attributes'] ?>
								>
									<?= getContentBlock($contentBlocks, 'categories.drinks_link')['html'] ?>
								</a>
							</article>
						</li>

						<li class="categories__item">
							<article class="card card--category">
								<div class="card__head">
									<h3 class="card__title"<?= getContentBlock($contentBlocks, 'categories.beans_title')['attributes'] ?>><?= getContentBlock($contentBlocks, 'categories.beans_title')['html'] ?></h3>
									<p class="card__desc"<?= getContentBlock($contentBlocks, 'categories.beans_text')['attributes'] ?>>
										<?= getContentBlock($contentBlocks, 'categories.beans_text')['html'] ?>
									</p>
								</div>
								<div class="card__illustration" aria-hidden="true">
									<svg
										class="card__svg"
										focusable="false"
										width="96"
										height="96"
										viewBox="0 0 96 96"
										fill="none"
										stroke="currentColor"
										stroke-width="1.6"
										stroke-linecap="round"
										stroke-linejoin="round"
									>
										<ellipse cx="48" cy="83" rx="29" ry="3"></ellipse>
										<path d="M30 23h36l4 50a6 6 0 0 1-6 6H32a6 6 0 0 1-6-6l4-50ZM30 23l4-10h28l4 10M34 13l3 5h22l3-5M32 28h32"></path>
										<rect x="35" y="37" width="26" height="31" rx="13" transform="rotate(25 48 52.5)"></rect>
										<path d="M54 39c-2 7-12 11-12 18 0 3 1 5 0 8M33 72h30"></path>
										<path d="M16 38h5M18.5 35.5v5M75 48h5M77.5 45.5v5"></path>
									</svg>
								</div>
								<a
									class="btn btn--primary"
									href="#hits"
									data-tab-jump="tab-beans"<?= getContentBlock($contentBlocks, 'categories.beans_link')['attributes'] ?>
								>
									<?= getContentBlock($contentBlocks, 'categories.beans_link')['html'] ?>
								</a>
							</article>
						</li>

						<li class="categories__item">
							<article class="card card--category">
								<div class="card__head">
									<h3 class="card__title"<?= getContentBlock($contentBlocks, 'categories.merch_title')['attributes'] ?>><?= getContentBlock($contentBlocks, 'categories.merch_title')['html'] ?></h3>
									<p class="card__desc"<?= getContentBlock($contentBlocks, 'categories.merch_text')['attributes'] ?>>
										<?= getContentBlock($contentBlocks, 'categories.merch_text')['html'] ?>
									</p>
								</div>
								<div class="card__illustration" aria-hidden="true">
									<svg
										class="card__svg"
										focusable="false"
										width="96"
										height="96"
										viewBox="0 0 96 96"
										fill="none"
										stroke="currentColor"
										stroke-width="1.6"
										stroke-linecap="round"
										stroke-linejoin="round"
									>
										<ellipse cx="48" cy="83" rx="31" ry="3"></ellipse>
										<path d="M24 49h33v15a12 12 0 0 1-12 12h-9a12 12 0 0 1-12-12V49ZM57 53h3a7 7 0 0 1 0 14h-4M22 79h38"></path>
										<path d="M31 49v-2a7 7 0 0 1 7-7h8a7 7 0 0 1 7 7v2M38 62l3-8 3 8m-5-3h4"></path>
										<rect x="58" y="25" width="19" height="52" rx="5"></rect>
										<path d="M61 25v-7h13v7M58 32h19M58 69h19M64 41h7M67.5 37.5v7M18 35h5M20.5 32.5v5"></path>
									</svg>
								</div>
								<a
									class="btn btn--primary"
									href="#hits"
									data-tab-jump="tab-merch"<?= getContentBlock($contentBlocks, 'categories.merch_link')['attributes'] ?>
								>
									<?= getContentBlock($contentBlocks, 'categories.merch_link')['html'] ?>
								</a>
							</article>
						</li>
					</ul>
				</div>
			</section>
