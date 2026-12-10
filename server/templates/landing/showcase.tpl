<!-- 4. Витрина хитов с ценами и вкладками -->
			<section class="showcase" id="hits" aria-labelledby="showcase-title">
				<img
					class="section-decor showcase__decor"
					src="/assets/img/aside-right-blur-bg.png"
					alt=""
					width="268"
					height="453"
					loading="lazy"
					decoding="async"
				/>

				<div class="container showcase__inner">
					<div class="section-heading section-heading--center">
						<h2 class="section-heading__title" id="showcase-title">
							Что попробовать в Альта-Кофе
						</h2>
						<p class="section-heading__lead">
							То, за чем гости возвращаются чаще всего — выбирай напиток в
							кофейне, пачку свежего зерна или мерч в дорогу.
						</p>
					</div>

					<div class="tabs" data-tabs>
						<div
							class="tabs__list"
							role="tablist"
							aria-label="Категории витрины"
						>
							<button
								class="tabs__tab is-active"
								type="button"
								role="tab"
								id="tab-drinks"
								aria-selected="true"
								aria-controls="panel-drinks"
							>
								Напитки
							</button>
							<button
								class="tabs__tab"
								type="button"
								role="tab"
								id="tab-beans"
								aria-selected="false"
								aria-controls="panel-beans"
								tabindex="-1"
							>
								Зерно для дома
							</button>
							<button
								class="tabs__tab"
								type="button"
								role="tab"
								id="tab-merch"
								aria-selected="false"
								aria-controls="panel-merch"
								tabindex="-1"
							>
								Мерч
							</button>
						</div>

						<!-- Вкладка 1: Напитки -->
						<div
							class="tabs__panel"
							role="tabpanel"
							id="panel-drinks"
							aria-labelledby="tab-drinks"
							tabindex="0"
						>
							<ul class="showcase__list" id="drinks-list">
								<li class="showcase__item">
									<article class="card card--product">
										<div class="card__product-top">
											<img
												class="card__product-img"
												src="/assets/img/menu-11.webp"
												alt="Стакан двойного эспрессо «Альта-Кофе»"
												width="206"
												height="319"
												loading="lazy"
												decoding="async"
											/>
											<div class="card__product-heading">
												<p class="card__meta">#1 Хит</p>
												<h3 class="card__title">Двойной эспрессо</h3>
											</div>
										</div>
										<p class="card__desc">
											Плотный, бархатный вкус с нотами тёмного шоколада и
											жареного фундука. Ровная сладость без резкой горечи.
										</p>
										<div class="card__footer">
											<p class="card__price">210 ₽</p>
											<button
												class="btn btn--primary"
												type="button"
												data-modal-open="order-modal"
												data-order-category="drinks"
												data-order-item="Двойной эспрессо (210 ₽)"
											>
												Забрать с собой
											</button>
										</div>
									</article>
								</li>

								<li class="showcase__item">
									<article class="card card--product">
										<div class="card__product-top">
											<img
												class="card__product-img"
												src="/assets/img/menu-10.webp"
												alt="Стакан карамельного флэта «Альта-Кофе»"
												width="206"
												height="316"
												loading="lazy"
												decoding="async"
											/>
											<div class="card__product-heading">
												<p class="card__meta">#2 Хит</p>
												<h3 class="card__title">Карамельный флэт</h3>
											</div>
										</div>
										<p class="card__desc">
											Сливочная текстура на цельном или овсяном молоке с нашей
											домашней солёной карамелью без готовых сиропов.
										</p>
										<div class="card__footer">
											<p class="card__price">290 ₽</p>
											<button
												class="btn btn--primary"
												type="button"
												data-modal-open="order-modal"
												data-order-category="drinks"
												data-order-item="Карамельный флэт (290 ₽)"
											>
												Забрать с собой
											</button>
										</div>
									</article>
								</li>

								<li class="showcase__item">
									<article class="card card--product">
										<div class="card__product-top">
											<img
												class="card__product-img"
												src="/assets/img/menu-9.webp"
												alt="Стакан айс-латте «Альта-Кофе»"
												width="206"
												height="320"
												loading="lazy"
												decoding="async"
											/>
											<div class="card__product-heading">
												<p class="card__meta">#3 Хит</p>
												<h3 class="card__title">Айс-латте «Альта-Кофе»</h3>
											</div>
										</div>
										<p class="card__desc">
											Свежий двойной эспрессо на кристальном льду с нежным
											молоком и мягкой ванильной сладостью.
										</p>
										<div class="card__footer">
											<p class="card__price">310 ₽</p>
											<button
												class="btn btn--primary"
												type="button"
												data-modal-open="order-modal"
												data-order-category="drinks"
												data-order-item="Айс-латте «Альта-Кофе» (310 ₽)"
											>
												Забрать с собой
											</button>
										</div>
									</article>
								</li>

								<li class="showcase__item">
									<article class="card card--product">
										<div class="card__product-top">
											<img
												class="card__product-img"
												src="/assets/img/menu-1.webp"
												alt="Стакан капучино «Альта-Кофе»"
												width="279"
												height="480"
												loading="lazy"
												decoding="async"
											/>
											<div class="card__product-heading">
												<p class="card__meta">250 мл · классика</p>
												<h3 class="card__title">Капучино «Альта-Кофе»</h3>
											</div>
										</div>
										<p class="card__desc">
											Сладкая бархатная пенка и ровный эспрессо с нотами
											шоколада — классика для спокойного утра.
										</p>
										<div class="card__footer">
											<p class="card__price">250 ₽</p>
											<button
												class="btn btn--primary"
												type="button"
												data-modal-open="order-modal"
												data-order-category="drinks"
												data-order-item="Капучино «Альта-Кофе» (250 ₽)"
											>
												Забрать с собой
											</button>
										</div>
									</article>
								</li>

								<li class="showcase__item">
									<article class="card card--product">
										<div class="card__product-top">
											<img
												class="card__product-img"
												src="/assets/img/menu-2.webp"
												alt="Стакан американо «Альта-Кофе»"
												width="292"
												height="480"
												loading="lazy"
												decoding="async"
											/>
											<div class="card__product-heading">
												<p class="card__meta">250 мл · чистый вкус</p>
												<h3 class="card__title">Американо</h3>
											</div>
										</div>
										<p class="card__desc">
											Свежий двойной эспрессо с мягкой горячей водой: чистый
											сбалансированный вкус без пережарки и горечи.
										</p>
										<div class="card__footer">
											<p class="card__price">210 ₽</p>
											<button
												class="btn btn--primary"
												type="button"
												data-modal-open="order-modal"
												data-order-category="drinks"
												data-order-item="Американо (210 ₽)"
											>
												Забрать с собой
											</button>
										</div>
									</article>
								</li>

								<li class="showcase__item">
									<article class="card card--product">
										<div class="card__product-top">
											<img
												class="card__product-img"
												src="/assets/img/menu-3.webp"
												alt="Стакан ванильного латте «Альта-Кофе»"
												width="286"
												height="480"
												loading="lazy"
												decoding="async"
											/>
											<div class="card__product-heading">
												<p class="card__meta">350 мл · нежный</p>
												<h3 class="card__title">Ванильный латте</h3>
											</div>
										</div>
										<p class="card__desc">
											Мягкий сливочный напиток с натуральной бурбонской ванилью
											— готовим на обычном или овсяном молоке.
										</p>
										<div class="card__footer">
											<p class="card__price">290 ₽</p>
											<button
												class="btn btn--primary"
												type="button"
												data-modal-open="order-modal"
												data-order-category="drinks"
												data-order-item="Ванильный латте (290 ₽)"
											>
												Забрать с собой
											</button>
										</div>
									</article>
								</li>

								<li class="showcase__item" hidden data-expandable-item>
									<article class="card card--product">
										<div class="card__product-top">
											<img
												class="card__product-img"
												src="/assets/img/menu-4.webp"
												alt="Стакан рафа «Пряная карамель»"
												width="291"
												height="480"
												loading="lazy"
												decoding="async"
											/>
											<div class="card__product-heading">
												<p class="card__meta">300 мл · сливочный</p>
												<h3 class="card__title">Пряный раф</h3>
											</div>
										</div>
										<p class="card__desc">
											Воздушный кофейно-сливочный напиток с тёплой карамелью и
											лёгкой нотой корицы — мягкий и не приторный.
										</p>
										<div class="card__footer">
											<p class="card__price">320 ₽</p>
											<button
												class="btn btn--primary"
												type="button"
												data-modal-open="order-modal"
												data-order-category="drinks"
												data-order-item="Пряный раф (320 ₽)"
											>
												Забрать с собой
											</button>
										</div>
									</article>
								</li>

								<li class="showcase__item" hidden data-expandable-item>
									<article class="card card--product">
										<div class="card__product-top">
											<img
												class="card__product-img"
												src="/assets/img/menu-5.webp"
												alt="Стакан фильтр-кофе дня"
												width="285"
												height="480"
												loading="lazy"
												decoding="async"
											/>
											<div class="card__product-heading">
												<p class="card__meta">300 мл · свежий лот</p>
												<h3 class="card__title">Фильтр дня</h3>
											</div>
										</div>
										<p class="card__desc">
											Завариваем каждое утро на свежем зерне недели — чистый
											ароматный кофе, который отдаём за 30 секунд.
										</p>
										<div class="card__footer">
											<p class="card__price">220 ₽</p>
											<button
												class="btn btn--primary"
												type="button"
												data-modal-open="order-modal"
												data-order-category="drinks"
												data-order-item="Фильтр дня (220 ₽)"
											>
												Забрать с собой
											</button>
										</div>
									</article>
								</li>

								<li class="showcase__item" hidden data-expandable-item>
									<article class="card card--product">
										<div class="card__product-top">
											<img
												class="card__product-img"
												src="/assets/img/menu-6.webp"
												alt="Стакан флэт уайта «Альта-Кофе»"
												width="287"
												height="480"
												loading="lazy"
												decoding="async"
											/>
											<div class="card__product-heading">
												<p class="card__meta">200 мл · насыщенный</p>
												<h3 class="card__title">Флэт уайт</h3>
											</div>
										</div>
										<p class="card__desc">
											Двойная порция эспрессо и тонкий слой глянцевого молока —
											яркий кофейный вкус с мягким балансом.
										</p>
										<div class="card__footer">
											<p class="card__price">270 ₽</p>
											<button
												class="btn btn--primary"
												type="button"
												data-modal-open="order-modal"
												data-order-category="drinks"
												data-order-item="Флэт уайт (270 ₽)"
											>
												Забрать с собой
											</button>
										</div>
									</article>
								</li>

								<li class="showcase__item" hidden data-expandable-item>
									<article class="card card--product">
										<div class="card__product-top">
											<img
												class="card__product-img"
												src="/assets/img/menu-7.webp"
												alt="Стакан эспрессо-тоника со льдом"
												width="286"
												height="480"
												loading="lazy"
												decoding="async"
											/>
											<div class="card__product-heading">
												<p class="card__meta">300 мл · со льдом</p>
												<h3 class="card__title">Эспрессо-тоник</h3>
											</div>
										</div>
										<p class="card__desc">
											Освежающий микс эспрессо, сухого тоника и дольки
											грейпфрута — бодрит лучше любого лимонада.
										</p>
										<div class="card__footer">
											<p class="card__price">310 ₽</p>
											<button
												class="btn btn--primary"
												type="button"
												data-modal-open="order-modal"
												data-order-category="drinks"
												data-order-item="Эспрессо-тоник (310 ₽)"
											>
												Забрать с собой
											</button>
										</div>
									</article>
								</li>

								<li class="showcase__item" hidden data-expandable-item>
									<article class="card card--product">
										<div class="card__product-top">
											<img
												class="card__product-img"
												src="/assets/img/menu-8.webp"
												alt="Стакан матча-латте на овсяном молоке"
												width="286"
												height="480"
												loading="lazy"
												decoding="async"
											/>
											<div class="card__product-heading">
												<p class="card__meta">300 мл · на овсяном</p>
												<h3 class="card__title">Матча-латте</h3>
											</div>
										</div>
										<p class="card__desc">
											Церемониальный японский зелёный чай со взбитым овсяным
											молоком — мягкая бодрость без кофе.
										</p>
										<div class="card__footer">
											<p class="card__price">310 ₽</p>
											<button
												class="btn btn--primary"
												type="button"
												data-modal-open="order-modal"
												data-order-category="drinks"
												data-order-item="Матча-латте (310 ₽)"
											>
												Забрать с собой
											</button>
										</div>
									</article>
								</li>
							</ul>

							<div class="showcase__more">
								<button
									class="btn btn--secondary"
									type="button"
									aria-expanded="false"
									aria-controls="drinks-list"
									data-expandable-toggle
									data-expand-label="Показать все напитки"
									data-collapse-label="Свернуть список"
								>
									Показать все напитки
								</button>
							</div>
						</div>

						<!-- Вкладка 2: Зерно для дома -->
						<div
							class="tabs__panel"
							role="tabpanel"
							id="panel-beans"
							aria-labelledby="tab-beans"
							tabindex="0"
							hidden
						>
							<ul class="showcase__list">
								<li class="showcase__item">
									<article class="card card--product">
										<div class="card__product-top">
											<img
												class="card__product-img"
												src="/assets/img/grains-3.webp"
												alt="Пачка кофе Бразилия Сантос 250 г с помолом"
												width="320"
												height="480"
												loading="lazy"
												decoding="async"
											/>
											<div class="card__product-heading">
												<p class="card__meta">250 г · без кислинки</p>
												<h3 class="card__title">Бразилия Сантос</h3>
											</div>
										</div>
										<p class="card__desc">
											Тёмный шоколад, карамель и жареный фундук. Идеально для
											турки, гейзерной кофеварки и кофемашины.
										</p>
										<div class="card__footer">
											<p class="card__price">690 ₽</p>
											<button
												class="btn btn--primary"
												type="button"
												data-modal-open="order-modal"
												data-order-category="beans"
												data-order-item="Бразилия Сантос, 250 г (690 ₽)"
											>
												Отложить пачку
											</button>
										</div>
									</article>
								</li>

								<li class="showcase__item">
									<article class="card card--product">
										<div class="card__product-top">
											<img
												class="card__product-img"
												src="/assets/img/grains-2.webp"
												alt="Пачка кофе Колумбия Супремо 250 г с помолом"
												width="319"
												height="480"
												loading="lazy"
												decoding="async"
											/>
											<div class="card__product-heading">
												<p class="card__meta">250 г · баланс</p>
												<h3 class="card__title">Колумбия Супремо</h3>
											</div>
										</div>
										<p class="card__desc">
											Сладкое красное яблоко, молочный шоколад и мягкое
											послевкусие. Раскрывается чисто в фильтре и френч-прессе.
										</p>
										<div class="card__footer">
											<p class="card__price">790 ₽</p>
											<button
												class="btn btn--primary"
												type="button"
												data-modal-open="order-modal"
												data-order-category="beans"
												data-order-item="Колумбия Супремо, 250 г (790 ₽)"
											>
												Отложить пачку
											</button>
										</div>
									</article>
								</li>

								<li class="showcase__item">
									<article class="card card--product">
										<div class="card__product-top">
											<img
												class="card__product-img"
												src="/assets/img/grains-4.webp"
												alt="Пачка кофе Гватемала Антигуа 250 г с помолом"
												width="319"
												height="480"
												loading="lazy"
												decoding="async"
											/>
											<div class="card__product-heading">
												<p class="card__meta">250 г · плотный</p>
												<h3 class="card__title">Гватемала Антигуа</h3>
											</div>
										</div>
										<p class="card__desc">
											Какао, спелая слива и пряная сладость. Ровно
											раскрывается в эспрессо и в напитках с молоком.
										</p>
										<div class="card__footer">
											<p class="card__price">820 ₽</p>
											<button
												class="btn btn--primary"
												type="button"
												data-modal-open="order-modal"
												data-order-category="beans"
												data-order-item="Гватемала Антигуа, 250 г (820 ₽)"
											>
												Отложить пачку
											</button>
										</div>
									</article>
								</li>

								<li class="showcase__item">
									<article class="card card--product">
										<div class="card__product-top">
											<img
												class="card__product-img"
												src="/assets/img/grains-1.webp"
												alt="Пачка кофе Эфиопия Иргачеффе 250 г с помолом"
												width="319"
												height="480"
												loading="lazy"
												decoding="async"
											/>
											<div class="card__product-heading">
												<p class="card__meta">250 г · лёгкий</p>
												<h3 class="card__title">Эфиопия Иргачеффе</h3>
											</div>
										</div>
										<p class="card__desc">
											Жасмин, бергамот и спелый персик. Чистая и ароматная
											чашка для воронки, кемекса и фильтр-кофеварки.
										</p>
										<div class="card__footer">
											<p class="card__price">850 ₽</p>
											<button
												class="btn btn--primary"
												type="button"
												data-modal-open="order-modal"
												data-order-category="beans"
												data-order-item="Эфиопия Иргачеффе, 250 г (850 ₽)"
											>
												Отложить пачку
											</button>
										</div>
									</article>
								</li>

								<li class="showcase__item">
									<article class="card card--product">
										<div class="card__product-top">
											<img
												class="card__product-img"
												src="/assets/img/grains-5.webp"
												alt="Пачка кофе Кения AA 250 г с помолом"
												width="319"
												height="480"
												loading="lazy"
												decoding="async"
											/>
											<div class="card__product-heading">
												<p class="card__meta">250 г · ягодный</p>
												<h3 class="card__title">Кения AA</h3>
											</div>
										</div>
										<p class="card__desc">
											Чёрная смородина, грейпфрут и тростниковый сахар —
											сочный профиль для любителей яркого спешелти.
										</p>
										<div class="card__footer">
											<p class="card__price">890 ₽</p>
											<button
												class="btn btn--primary"
												type="button"
												data-modal-open="order-modal"
												data-order-category="beans"
												data-order-item="Кения AA, 250 г (890 ₽)"
											>
												Отложить пачку
											</button>
										</div>
									</article>
								</li>

								<li class="showcase__item">
									<article class="card card--product">
										<div class="card__product-top">
											<img
												class="card__product-img"
												src="/assets/img/grains-6.webp"
												alt="Пачка кофе Суматра Манделинг 250 г с помолом"
												width="320"
												height="480"
												loading="lazy"
												decoding="async"
											/>
											<div class="card__product-heading">
												<p class="card__meta">250 г · насыщенный</p>
												<h3 class="card__title">Суматра Манделинг</h3>
											</div>
										</div>
										<p class="card__desc">
											Горький шоколад, кедровый орех и тёплые специи. Плотный
											бархатный кофе совсем без кислинки.
										</p>
										<div class="card__footer">
											<p class="card__price">840 ₽</p>
											<button
												class="btn btn--primary"
												type="button"
												data-modal-open="order-modal"
												data-order-category="beans"
												data-order-item="Суматра Манделинг, 250 г (840 ₽)"
											>
												Отложить пачку
											</button>
										</div>
									</article>
								</li>
							</ul>
						</div>

						<!-- Вкладка 3: Чашки и термосы -->
						<div
							class="tabs__panel"
							role="tabpanel"
							id="panel-merch"
							aria-labelledby="tab-merch"
							tabindex="0"
							hidden
						>
							<ul class="showcase__list">
								<li class="showcase__item">
									<article class="card card--product">
										<div class="card__product-top">
											<img
												class="card__product-img"
												src="/assets/img/merch-1.webp"
												alt="Белый фирменный термос «Альта-Кофе» 500 мл"
												width="146"
												height="480"
												loading="lazy"
												decoding="async"
											/>
											<div class="card__product-heading">
												<p class="card__meta">500 мл · до 8 ч тепла</p>
												<h3 class="card__title">Термос «Альта-Кофе»</h3>
											</div>
										</div>
										<p class="card__desc">
											Матовая нержавеющая сталь и герметичная крышка — не
											протекает в рюкзаке и держит температуру всю дорогу.
										</p>
										<div class="card__footer">
											<p class="card__price">2 290 ₽</p>
											<button
												class="btn btn--primary"
												type="button"
												data-modal-open="order-modal"
												data-order-category="merch"
												data-order-item="Термос «Альта-Кофе», 500 мл (2 290 ₽)"
											>
												Отложить
											</button>
										</div>
									</article>
								</li>

								<li class="showcase__item">
									<article class="card card--product">
										<div class="card__product-top">
											<img
												class="card__product-img"
												src="/assets/img/merch-5.webp"
												alt="Белый термостакан с чёрной крышкой 350 мл"
												width="240"
												height="480"
												loading="lazy"
												decoding="async"
											/>
											<div class="card__product-heading">
												<p class="card__meta">350 мл · скидка 10%</p>
												<h3 class="card__title">Термостакан с собой</h3>
											</div>
										</div>
										<p class="card__desc">
											Помещается в подстаканник авто, закрывается герметичной
											крышкой и даёт скидку 10% на любой кофе в свой стакан.
										</p>
										<div class="card__footer">
											<p class="card__price">1 690 ₽</p>
											<button
												class="btn btn--primary"
												type="button"
												data-modal-open="order-modal"
												data-order-category="merch"
												data-order-item="Термостакан с собой, 350 мл (1 690 ₽)"
											>
												Отложить
											</button>
										</div>
									</article>
								</li>

								<li class="showcase__item">
									<article class="card card--product">
										<div class="card__product-top">
											<img
												class="card__product-img"
												src="/assets/img/merch-2.webp"
												alt="Белая керамическая кружка 320 мл"
												width="479"
												height="480"
												loading="lazy"
												decoding="async"
											/>
											<div class="card__product-heading">
												<p class="card__meta">320 мл · керамика</p>
												<h3 class="card__title">Керамическая кружка</h3>
											</div>
										</div>
										<p class="card__desc">
											Толстые стенки долго держат тепло фильтра и американо,
											приятная матовая глазурь — подходит для посудомойки.
										</p>
										<div class="card__footer">
											<p class="card__price">1 190 ₽</p>
											<button
												class="btn btn--primary"
												type="button"
												data-modal-open="order-modal"
												data-order-category="merch"
												data-order-item="Керамическая кружка, 320 мл (1 190 ₽)"
											>
												Отложить
											</button>
										</div>
									</article>
								</li>

								<li class="showcase__item">
									<article class="card card--product">
										<div class="card__product-top">
											<img
												class="card__product-img"
												src="/assets/img/merch-6.webp"
												alt="Кофейная пара: чашка с блюдцем 240 мл"
												width="480"
												height="436"
												loading="lazy"
												decoding="async"
											/>
											<div class="card__product-heading">
												<p class="card__meta">240 мл · чашка и блюдце</p>
												<h3 class="card__title">Кофейная пара</h3>
											</div>
										</div>
										<p class="card__desc">
											Классическая форма для домашнего капучино и флэта —
											эстетичный утренний ритуал, как за стойкой «Альта-Кофе».
										</p>
										<div class="card__footer">
											<p class="card__price">1 490 ₽</p>
											<button
												class="btn btn--primary"
												type="button"
												data-modal-open="order-modal"
												data-order-category="merch"
												data-order-item="Кофейная пара, 240 мл (1 490 ₽)"
											>
												Отложить
											</button>
										</div>
									</article>
								</li>

								<li class="showcase__item">
									<article class="card card--product">
										<div class="card__product-top">
											<img
												class="card__product-img"
												src="/assets/img/merch-3.webp"
												alt="Эмалированная кружка с чёрным ободком 350 мл"
												width="480"
												height="434"
												loading="lazy"
												decoding="async"
											/>
											<div class="card__product-heading">
												<p class="card__meta">350 мл · эмаль</p>
												<h3 class="card__title">Эмалированная кружка</h3>
											</div>
										</div>
										<p class="card__desc">
											Лёгкая и неубиваемая кружка с чёрным ободком — для
											поездок, пикников и неспешного кофе на балконе.
										</p>
										<div class="card__footer">
											<p class="card__price">1 290 ₽</p>
											<button
												class="btn btn--primary"
												type="button"
												data-modal-open="order-modal"
												data-order-category="merch"
												data-order-item="Эмалированная кружка, 350 мл (1 290 ₽)"
											>
												Отложить
											</button>
										</div>
									</article>
								</li>

								<li class="showcase__item">
									<article class="card card--product">
										<div class="card__product-top">
											<img
												class="card__product-img"
												src="/assets/img/merch-4.webp"
												alt="Белая десертная тарелка 20 см"
												width="459"
												height="480"
												loading="lazy"
												decoding="async"
											/>
											<div class="card__product-heading">
												<p class="card__meta">20 см · фарфор</p>
												<h3 class="card__title">Десертная тарелка</h3>
											</div>
										</div>
										<p class="card__desc">
											Минималистичная белая тарелка для утреннего круассана и
											любимого десерта в пару к твоей чашке.
										</p>
										<div class="card__footer">
											<p class="card__price">990 ₽</p>
											<button
												class="btn btn--primary"
												type="button"
												data-modal-open="order-modal"
												data-order-category="merch"
												data-order-item="Десертная тарелка, 20 см (990 ₽)"
											>
												Отложить
											</button>
										</div>
									</article>
								</li>
							</ul>
						</div>
					</div>
				</div>
			</section>
