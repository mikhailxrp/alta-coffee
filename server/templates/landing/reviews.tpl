<!-- 7. Отзывы гостей и рейтинг -->
			<section class="reviews" id="reviews" aria-labelledby="reviews-title">
				<img
					class="section-decor reviews__decor"
					src="/assets/img/bottom-right-bg.png"
					alt=""
					width="356"
					height="740"
					loading="lazy"
					decoding="async"
				/>

				<div class="container reviews__grid">
					<div class="reviews__track-wrap">
						<ul class="reviews__list" data-slider-track>
<?php foreach ($reviews as $review): ?>
							<li class="reviews__item">
								<?= renderTemplate('components/review-card', ['review' => $review]) ?>
							</li>
<?php endforeach; ?>
						</ul>
					</div>

					<div class="reviews__summary">
						<h2 class="section-heading__title" id="reviews-title"<?= getContentBlock($contentBlocks, 'reviews.title')['attributes'] ?>>
							<?= getContentBlock($contentBlocks, 'reviews.title')['html'] ?>
						</h2>

						<div class="reviews__rating">
							<p class="reviews__score"><?= e($ratingFormatted) ?></p>
							<div class="reviews__rating-info">
								<?= renderTemplate('components/stars', [
									'rating' => $ratingStars,
									'srLabel' => '',
								]) ?>
								<p class="reviews__count">на основе <?= e($ratingCountLabel) ?> отзывов</p>
							</div>
						</div>

						<div class="reviews__controls">
							<button
								class="btn btn--circle"
								type="button"
								aria-label="Предыдущий отзыв"
								data-slider-prev
							>
								<svg
									aria-hidden="true"
									focusable="false"
									width="20"
									height="20"
									viewBox="0 0 24 24"
									fill="none"
									stroke="currentColor"
									stroke-width="2"
									stroke-linecap="round"
									stroke-linejoin="round"
								>
									<path d="M19 12H5M12 19l-7-7 7-7"></path>
								</svg>
							</button>
							<button
								class="btn btn--circle"
								type="button"
								aria-label="Следующий отзыв"
								data-slider-next
							>
								<svg
									aria-hidden="true"
									focusable="false"
									width="20"
									height="20"
									viewBox="0 0 24 24"
									fill="none"
									stroke="currentColor"
									stroke-width="2"
									stroke-linecap="round"
									stroke-linejoin="round"
								>
									<path d="M5 12h14M12 5l7 7-7 7"></path>
								</svg>
							</button>
						</div>
					</div>
				</div>
			</section>
