<!-- 3. Проблема -> Решение + УТП -->
			<section class="story" id="roast" aria-labelledby="story-title">
				<div class="container story__grid">
					<div class="story__visual">
						<img
							class="story__image"
							src="/assets/img/favorite-block-img.png"
							alt="Три фирменных стакана «Альта-Кофе» с кофе с собой"
							width="807"
							height="576"
							loading="lazy"
							decoding="async"
						/>
					</div>

					<div class="story__content">
						<h2 class="section-heading__title" id="story-title"<?= getContentBlock($contentBlocks, 'story.title')['attributes'] ?>>
							<?= getContentBlock($contentBlocks, 'story.title')['html'] ?>
						</h2>
						<p class="story__text"<?= getContentBlock($contentBlocks, 'story.text')['attributes'] ?>>
							<?= getContentBlock($contentBlocks, 'story.text')['html'] ?>
						</p>
						<ul class="story__facts">
							<li class="story__fact">
								<strong<?= getContentBlock($contentBlocks, 'story.fact_roast_title')['attributes'] ?>><?= getContentBlock($contentBlocks, 'story.fact_roast_title')['html'] ?></strong>
								— <span<?= getContentBlock($contentBlocks, 'story.fact_roast_text')['attributes'] ?>><?= getContentBlock($contentBlocks, 'story.fact_roast_text')['html'] ?></span>
							</li>
							<li class="story__fact">
								<strong<?= getContentBlock($contentBlocks, 'story.fact_grind_title')['attributes'] ?>><?= getContentBlock($contentBlocks, 'story.fact_grind_title')['html'] ?></strong>
								— <span<?= getContentBlock($contentBlocks, 'story.fact_grind_text')['attributes'] ?>><?= getContentBlock($contentBlocks, 'story.fact_grind_text')['html'] ?></span>
							</li>
							<li class="story__fact">
								<strong<?= getContentBlock($contentBlocks, 'story.fact_taste_title')['attributes'] ?>><?= getContentBlock($contentBlocks, 'story.fact_taste_title')['html'] ?></strong>
								— <span<?= getContentBlock($contentBlocks, 'story.fact_taste_text')['attributes'] ?>><?= getContentBlock($contentBlocks, 'story.fact_taste_text')['html'] ?></span>
							</li>
						</ul>
						<div class="story__actions">
							<button
								class="btn btn--primary"
								type="button"
								data-modal-open="question-modal"<?= getContentBlock($contentBlocks, 'story.cta')['attributes'] ?>
							>
								<?= getContentBlock($contentBlocks, 'story.cta')['html'] ?>
							</button>
						</div>
					</div>
				</div>
			</section>
