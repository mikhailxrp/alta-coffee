<?php
$lastIndex = count($reviews) - 1;
?>
<section class="admin-section" aria-labelledby="reviews-admin-title">
	<div class="admin-toolbar">
		<div>
			<h1 class="admin-toolbar__title" id="reviews-admin-title">Отзывы</h1>
			<p class="admin-toolbar__subtitle">Отзывы гостей в слайдере на главной странице.</p>
		</div>
		<div class="admin-toolbar__actions">
			<a class="btn btn--primary" href="/admin/reviews/new">Добавить отзыв</a>
		</div>
	</div>

<?php if ($reviews === []): ?>
	<div class="admin-card">
		<p class="admin-card__label">Отзывов пока нет.</p>
	</div>
<?php else: ?>
	<div class="admin-table__wrap">
		<table class="admin-table">
			<caption class="admin-table__caption">
				Список отзывов — всего <?= e((string) count($reviews)) ?>
			</caption>
			<thead class="admin-table__head">
				<tr>
					<th class="admin-table__cell admin-table__cell--head" scope="col">Фото</th>
					<th class="admin-table__cell admin-table__cell--head" scope="col">Автор</th>
					<th class="admin-table__cell admin-table__cell--head" scope="col">Оценка</th>
					<th class="admin-table__cell admin-table__cell--head" scope="col">Статус</th>
					<th class="admin-table__cell admin-table__cell--head" scope="col">Действия</th>
				</tr>
			</thead>
			<tbody>
<?php foreach ($reviews as $index => $review): ?>
				<tr class="admin-table__row">
					<td class="admin-table__cell">
						<img
							class="admin-table__thumb"
							src="/<?= e(ltrim((string) $review['photo_path'], '/')) ?>"
							alt="<?= e((string) $review['photo_alt']) ?>"
							width="<?= e((string) $review['photo_width']) ?>"
							height="<?= e((string) $review['photo_height']) ?>"
							loading="lazy"
							decoding="async"
						/>
					</td>
					<th class="admin-table__cell" scope="row">
						<span class="admin-table__primary"><?= e((string) $review['author_name']) ?></span>
						<span class="admin-table__meta"><?= e((string) $review['text']) ?></span>
					</th>
					<td class="admin-table__cell admin-table__cell--nowrap">
						<?= e((string) $review['rating']) ?> из 5
					</td>
					<td class="admin-table__cell admin-table__cell--nowrap">
<?php if ((int) $review['is_published'] === 1): ?>
						<span class="admin-table__badge admin-table__badge--published">Показан</span>
<?php else: ?>
						<span class="admin-table__badge admin-table__badge--hidden">Скрыт</span>
<?php endif; ?>
					</td>
					<td class="admin-table__cell">
						<div class="admin-table__actions">
							<a
								class="btn btn--secondary admin-table__btn"
								href="/admin/reviews/<?= e((string) $review['id']) ?>/edit"
							>
								Изменить
							</a>

							<form class="admin-table__inline-form" action="/admin/reviews/<?= e((string) $review['id']) ?>/move" method="post">
								<input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>" />
								<input type="hidden" name="direction" value="up" />
								<button
									class="btn btn--secondary admin-table__btn"
									type="submit"
									aria-label="Поднять отзыв «<?= e((string) $review['author_name']) ?>» выше"<?= $index === 0 ? ' disabled' : '' ?>
								>
									↑
								</button>
							</form>

							<form class="admin-table__inline-form" action="/admin/reviews/<?= e((string) $review['id']) ?>/move" method="post">
								<input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>" />
								<input type="hidden" name="direction" value="down" />
								<button
									class="btn btn--secondary admin-table__btn"
									type="submit"
									aria-label="Опустить отзыв «<?= e((string) $review['author_name']) ?>» ниже"<?= $index === $lastIndex ? ' disabled' : '' ?>
								>
									↓
								</button>
							</form>

							<form class="admin-table__inline-form" action="/admin/reviews/<?= e((string) $review['id']) ?>/toggle" method="post">
								<input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>" />
								<button class="btn btn--secondary admin-table__btn" type="submit">
									<?= (int) $review['is_published'] === 1 ? 'Скрыть' : 'Показать' ?>
								</button>
							</form>

							<form
								class="admin-table__inline-form"
								action="/admin/reviews/<?= e((string) $review['id']) ?>/delete"
								method="post"
								data-confirm-message="Удалить отзыв от «<?= e((string) $review['author_name']) ?>»? Это действие нельзя отменить."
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
