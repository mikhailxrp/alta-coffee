<section
	class="admin-section"
	aria-labelledby="dashboard-title"
	data-live-dashboard
	data-live-url="/admin/live/dashboard"
	data-live-interval="<?= e((string) $liveIntervalMs) ?>"
>
	<div class="admin-toolbar">
		<div>
			<h1 class="admin-toolbar__title" id="dashboard-title">Сводка</h1>
			<p class="admin-toolbar__subtitle">
				Актуальные показатели на <span data-live-today><?= e($todayLabel) ?></span>
			</p>
			<p class="admin-live-status" data-live-status aria-live="polite">
				Обновляется автоматически
			</p>
		</div>
	</div>

	<ul class="admin-card__grid">
		<li>
			<article class="admin-card admin-card--stat">
				<h2 class="admin-card__label">Новые заказы на сегодня</h2>
				<p class="admin-card__metric" data-live-metric="newOrdersTodayCount"><?= e((string) $newOrdersTodayCount) ?></p>
				<a class="btn btn--link" href="/admin/orders">Перейти к заказам</a>
			</article>
		</li>

		<li>
			<article class="admin-card admin-card--stat">
				<h2 class="admin-card__label">Новые вопросы</h2>
				<p class="admin-card__metric" data-live-metric="newQuestionsCount"><?= e((string) $newQuestionsCount) ?></p>
				<a class="btn btn--link" href="/admin/questions">Перейти к вопросам</a>
			</article>
		</li>

		<li>
			<article class="admin-card admin-card--stat">
				<h2 class="admin-card__label">Подписчики</h2>
				<p class="admin-card__metric" data-live-metric="subscribersCount"><?= e((string) $subscribersCount) ?></p>
				<a class="btn btn--link" href="/admin/subscribers">Перейти к подписчикам</a>
			</article>
		</li>
	</ul>
</section>
