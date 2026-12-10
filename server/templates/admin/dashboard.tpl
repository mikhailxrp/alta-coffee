<section class="admin-section" aria-labelledby="dashboard-title">
	<div class="admin-toolbar">
		<div>
			<h1 class="admin-toolbar__title" id="dashboard-title">Сводка</h1>
			<p class="admin-toolbar__subtitle">Актуальные показатели на <?= e($todayLabel) ?></p>
		</div>
	</div>

	<ul class="admin-card__grid">
		<li>
			<article class="admin-card admin-card--stat">
				<h2 class="admin-card__label">Новые заказы на сегодня</h2>
				<p class="admin-card__metric"><?= e((string) $newOrdersTodayCount) ?></p>
				<a class="btn btn--link" href="/admin/orders">Перейти к заказам</a>
			</article>
		</li>

		<li>
			<article class="admin-card admin-card--stat">
				<h2 class="admin-card__label">Новые вопросы</h2>
				<p class="admin-card__metric"><?= e((string) $newQuestionsCount) ?></p>
				<a class="btn btn--link" href="/admin/questions">Перейти к вопросам</a>
			</article>
		</li>

		<li>
			<article class="admin-card admin-card--stat">
				<h2 class="admin-card__label">Подписчики</h2>
				<p class="admin-card__metric"><?= e((string) $subscribersCount) ?></p>
				<a class="btn btn--link" href="/admin/subscribers">Перейти к подписчикам</a>
			</article>
		</li>
	</ul>
</section>
