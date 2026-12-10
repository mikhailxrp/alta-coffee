<article class="card card--product">
	<div class="card__product-top">
		<img
			class="card__product-img"
			src="<?= e($product['image_url']) ?>"
			alt="<?= e($product['image_alt']) ?>"
			width="<?= e((string) $product['image_width']) ?>"
			height="<?= e((string) $product['image_height']) ?>"
			loading="lazy"
			decoding="async"
		/>
		<div class="card__product-heading">
<?php if ($product['badge'] !== ''): ?>
			<p class="card__meta"><?= e($product['badge']) ?></p>
<?php endif; ?>
			<h3 class="card__title"><?= e($product['title']) ?></h3>
		</div>
	</div>
	<p class="card__desc"><?= e($product['description']) ?></p>
	<div class="card__footer">
		<p class="card__price"><?= e($product['formatted_price']) ?></p>
		<button
			class="btn btn--primary"
			type="button"
			data-modal-open="order-modal"
			data-order-product-id="<?= e((string) $product['id']) ?>"
			data-order-category="<?= e($product['category']) ?>"
			data-order-item="<?= e($product['order_item']) ?>"
		>
			<?= e($product['button_label']) ?>
		</button>
	</div>
</article>
