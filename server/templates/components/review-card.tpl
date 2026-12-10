<article class="card card--review">
	<img
		class="card__review-photo"
		src="<?= e($review['photo_url']) ?>"
		alt="<?= e($review['photo_alt']) ?>"
		width="<?= e((string) $review['photo_width']) ?>"
		height="<?= e((string) $review['photo_height']) ?>"
		loading="lazy"
		decoding="async"
	/>
	<figure class="card__review-body">
		<figcaption class="card__review-head">
			<span class="card__review-author"><?= e($review['author_name']) ?></span>
			<?= renderTemplate('components/stars', [
				'rating' => $review['rating'],
				'srLabel' => 'Оценка: ' . $review['rating'] . ' из 5',
			]) ?>
		</figcaption>
		<blockquote class="card__review-quote">
			<p>«<?= e($review['text']) ?>»</p>
		</blockquote>
	</figure>
</article>
