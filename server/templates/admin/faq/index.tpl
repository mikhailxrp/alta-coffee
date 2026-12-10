<?php
$lastIndex = count($items) - 1;
?>
<section class="admin-section" aria-labelledby="faq-admin-title">
	<div class="admin-toolbar">
		<div>
			<h1 class="admin-toolbar__title" id="faq-admin-title">FAQ</h1>
			<p class="admin-toolbar__subtitle">Вопросы и ответы в секции FAQ и в разметке FAQPage JSON-LD.</p>
		</div>
		<div class="admin-toolbar__actions">
			<a class="btn btn--primary" href="/admin/faq/new">Добавить вопрос</a>
		</div>
	</div>

<?php if ($items === []): ?>
	<div class="admin-card">
		<p class="admin-card__label">Вопросов пока нет.</p>
	</div>
<?php else: ?>
	<div class="admin-table__wrap">
		<table class="admin-table">
			<caption class="admin-table__caption">
				Список вопросов FAQ — всего <?= e((string) count($items)) ?>
			</caption>
			<thead class="admin-table__head">
				<tr>
					<th class="admin-table__cell admin-table__cell--head" scope="col">Вопрос</th>
					<th class="admin-table__cell admin-table__cell--head" scope="col">Статус</th>
					<th class="admin-table__cell admin-table__cell--head" scope="col">Действия</th>
				</tr>
			</thead>
			<tbody>
<?php foreach ($items as $index => $item): ?>
				<tr class="admin-table__row">
					<th class="admin-table__cell" scope="row">
						<span class="admin-table__primary"><?= e((string) $item['question']) ?></span>
					</th>
					<td class="admin-table__cell admin-table__cell--nowrap">
<?php if ((int) $item['is_published'] === 1): ?>
						<span class="admin-table__badge admin-table__badge--published">Показан</span>
<?php else: ?>
						<span class="admin-table__badge admin-table__badge--hidden">Скрыт</span>
<?php endif; ?>
					</td>
					<td class="admin-table__cell">
						<div class="admin-table__actions">
							<a
								class="btn btn--secondary admin-table__btn"
								href="/admin/faq/<?= e((string) $item['id']) ?>/edit"
							>
								Изменить
							</a>

							<form class="admin-table__inline-form" action="/admin/faq/<?= e((string) $item['id']) ?>/move" method="post">
								<input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>" />
								<input type="hidden" name="direction" value="up" />
								<button
									class="btn btn--secondary admin-table__btn"
									type="submit"
									aria-label="Поднять вопрос выше"<?= $index === 0 ? ' disabled' : '' ?>
								>
									↑
								</button>
							</form>

							<form class="admin-table__inline-form" action="/admin/faq/<?= e((string) $item['id']) ?>/move" method="post">
								<input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>" />
								<input type="hidden" name="direction" value="down" />
								<button
									class="btn btn--secondary admin-table__btn"
									type="submit"
									aria-label="Опустить вопрос ниже"<?= $index === $lastIndex ? ' disabled' : '' ?>
								>
									↓
								</button>
							</form>

							<form class="admin-table__inline-form" action="/admin/faq/<?= e((string) $item['id']) ?>/toggle" method="post">
								<input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>" />
								<button class="btn btn--secondary admin-table__btn" type="submit">
									<?= (int) $item['is_published'] === 1 ? 'Скрыть' : 'Показать' ?>
								</button>
							</form>

							<form
								class="admin-table__inline-form"
								action="/admin/faq/<?= e((string) $item['id']) ?>/delete"
								method="post"
								data-confirm-message="Удалить вопрос «<?= e((string) $item['question']) ?>»? Это действие нельзя отменить."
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
