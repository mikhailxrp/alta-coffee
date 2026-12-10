<!-- 6. Закрываем возражения (FAQ на нативном <details>) -->
			<section class="faq" id="faq" aria-labelledby="faq-title">
				<img
					class="section-decor faq__decor"
					src="/assets/img/blur-left-bg.png"
					alt=""
					aria-hidden="true"
					width="453"
					height="690"
					loading="lazy"
					decoding="async"
				/>
				<div class="container faq__inner">
					<div class="section-heading section-heading--center">
						<h2 class="section-heading__title" id="faq-title">
							Отвечаем на вопросы
						</h2>
						<p class="section-heading__lead">
							Отвечаем честно и простыми словами — чтобы выбрать кофе было
							легко.
						</p>
					</div>

					<div class="faq__list">
<?php foreach ($faqItems as $item): ?>
						<?= renderTemplate('components/faq-item', ['item' => $item]) ?>
<?php endforeach; ?>
					</div>
				</div>
			</section>
