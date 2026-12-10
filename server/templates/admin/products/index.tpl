<?php
$lastIndex = count($products) - 1;
$activeLabel = $categoryLabels[$activeCategory] ?? 'Товары';
?>
<section class="admin-section" aria-labelledby="products-title">
	<div class="admin-toolbar">
		<div>
			<h1 class="admin-toolbar__title" id="products-title">Товары</h1>
			<p class="admin-toolbar__subtitle">Меню напитков, свежее зерно и фирменный мерч витрины.</p>
		</div>
		<div class="admin-toolbar__actions">
			<a class="btn btn--primary" href="/admin/products/new?category=<?= e($activeCategory) ?>">
				Добавить товар
			</a>
		</div>
	</div>

	<nav class="admin-toolbar__tabs" aria-label="Категории товаров">
		<ul class="admin-toolbar__tab-list">
<?php foreach ($categoryLabels as $categoryKey => $categoryName): ?>
			<li>
				<a
					class="admin-nav__link<?= $activeCategory === $categoryKey ? ' is-active' : '' ?>"
					href="/admin/products?category=<?= e($categoryKey) ?>"<?= $activeCategory === $categoryKey ? ' aria-current="page"' : '' ?>
				>
					<?= e($categoryName) ?> (<?= e((string) ($categoryCounts[$categoryKey] ?? 0)) ?>)
				</a>
			</li>
<?php endforeach; ?>
		</ul>
	</nav>

<?php if ($products === []): ?>
	<div class="admin-card">
		<p class="admin-card__label">В категории «<?= e($activeLabel) ?>» пока нет товаров.</p>
	</div>
<?php else: ?>
	<div class="admin-table__wrap">
		<table class="admin-table">
			<caption class="admin-table__caption">
				Категория «<?= e($activeLabel) ?>» — всего <?= e((string) count($products)) ?>
			</caption>
			<thead class="admin-table__head">
				<tr>
					<th class="admin-table__cell admin-table__cell--head" scope="col">Фото</th>
					<th class="admin-table__cell admin-table__cell--head" scope="col">Название</th>
					<th class="admin-table__cell admin-table__cell--head" scope="col">Цена</th>
					<th class="admin-table__cell admin-table__cell--head" scope="col">Статус</th>
					<th class="admin-table__cell admin-table__cell--head" scope="col">Действия</th>
				</tr>
			</thead>
			<tbody>
<?php foreach ($products as $index => $product): ?>
				<tr class="admin-table__row">
					<td class="admin-table__cell">
						<img
							class="admin-table__thumb"
							src="/<?= e(ltrim((string) $product['image_path'], '/')) ?>"
							alt="<?= e((string) $product['image_alt']) ?>"
							width="<?= e((string) $product['image_width']) ?>"
							height="<?= e((string) $product['image_height']) ?>"
							loading="lazy"
							decoding="async"
						/>
					</td>
					<th class="admin-table__cell" scope="row">
						<span class="admin-table__primary"><?= e((string) $product['title']) ?></span>
<?php if ((string) $product['badge'] !== '' || (string) $product['variant'] !== ''): ?>
						<span class="admin-table__meta">
							<?= e(implode(' · ', array_filter([(string) $product['variant'], (string) $product['badge']], static fn (string $part): bool => $part !== ''))) ?>
						</span>
<?php endif; ?>
					</th>
					<td class="admin-table__cell admin-table__cell--nowrap">
						<?= e(formatPrice((int) $product['price'])) ?>
					</td>
					<td class="admin-table__cell admin-table__cell--nowrap">
<?php if ((int) $product['is_published'] === 1): ?>
						<span class="admin-table__badge admin-table__badge--published">Показан</span>
<?php else: ?>
						<span class="admin-table__badge admin-table__badge--hidden">Скрыт</span>
<?php endif; ?>
					</td>
					<td class="admin-table__cell">
						<div class="admin-table__actions">
							<a
								class="btn btn--secondary admin-table__btn"
								href="/admin/products/<?= e((string) $product['id']) ?>/edit"
							>
								Изменить
							</a>

							<form class="admin-table__inline-form" action="/admin/products/<?= e((string) $product['id']) ?>/move" method="post">
								<input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>" />
								<input type="hidden" name="direction" value="up" />
								<button
									class="btn btn--secondary admin-table__btn"
									type="submit"
									aria-label="Поднять «<?= e((string) $product['title']) ?>» выше"<?= $index === 0 ? ' disabled' : '' ?>
								>
									↑
								</button>
							</form>

							<form class="admin-table__inline-form" action="/admin/products/<?= e((string) $product['id']) ?>/move" method="post">
								<input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>" />
								<input type="hidden" name="direction" value="down" />
								<button
									class="btn btn--secondary admin-table__btn"
									type="submit"
									aria-label="Опустить «<?= e((string) $product['title']) ?>» ниже"<?= $index === $lastIndex ? ' disabled' : '' ?>
								>
									↓
								</button>
							</form>

							<form class="admin-table__inline-form" action="/admin/products/<?= e((string) $product['id']) ?>/toggle" method="post">
								<input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>" />
								<button class="btn btn--secondary admin-table__btn" type="submit">
									<?= (int) $product['is_published'] === 1 ? 'Скрыть' : 'Показать' ?>
								</button>
							</form>

							<form
								class="admin-table__inline-form"
								action="/admin/products/<?= e((string) $product['id']) ?>/delete"
								method="post"
								data-confirm-message="Удалить товар «<?= e((string) $product['title']) ?>»? Это действие нельзя отменить."
							>
								<input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>" />
								<button class="btn btn--secondary admin-table__btn admin-table__btn--danger" type="submit">
									Удалить
								</button>
							</form>
						</div>
					</td>
				</tr>
<?php endforeach; ?>
			</tbody>
		</table>
	</div>
<?php endif; ?>
</section>
