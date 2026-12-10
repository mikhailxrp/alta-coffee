		<script type="application/ld+json">
			{
				"@context": "https://schema.org",
				"@graph": [
					{
						"@type": "WebSite",
						"@id": "https://landing.nakode.online/#website",
						"url": "https://landing.nakode.online/",
						"name": "Альта-Кофе",
						"inLanguage": "ru-RU",
						"description": "Кофейня «Альта-Кофе»: спешелти-кофе на месте и с собой, свежеобжаренное зерно с помолом под твой способ заваривания и минималистичный фирменный мерч."
					},
					{
						"@type": "CafeOrCoffeeShop",
						"@id": "https://landing.nakode.online/#coffee-shop",
						"name": "Альта-Кофе",
						"alternateName": "Alta Coffee",
						"url": "https://landing.nakode.online/",
						"image": "https://landing.nakode.online/assets/img/og-preview.jpg",
						"logo": "https://landing.nakode.online/assets/img/icon-512.png",
						"description": "Спешелти-кофейня на Покровке: напитки на месте и с собой, еженедельная обжарка зерна с помолом под домашний способ заваривания и фирменный мерч.",
						"telephone": "+7-495-012-34-56",
						"email": "hello@altacoffee.ru",
						"priceRange": "210–2290 ₽",
						"servesCuisine": ["Кофе", "Спешелти-кофе", "Напитки"],
						"address": {
							"@type": "PostalAddress",
							"streetAddress": "ул. Покровка, 24",
							"addressLocality": "Москва",
							"addressCountry": "RU"
						},
						"openingHoursSpecification": [
							{
								"@type": "OpeningHoursSpecification",
								"dayOfWeek": [
									"Monday",
									"Tuesday",
									"Wednesday",
									"Thursday",
									"Friday",
									"Saturday",
									"Sunday"
								],
								"opens": "08:00",
								"closes": "21:00"
							}
						]
					},
					{
						"@type": "FAQPage",
						"@id": "https://landing.nakode.online/#faq",
						"mainEntity": [
							{
								"@type": "Question",
								"name": "Спешелти — это обязательно кисло? Я просто люблю мягкий кофе",
								"acceptedAnswer": {
									"@type": "Answer",
									"text": "Совсем нет. Кислинка бывает только в отдельных светлых ягодных лотах. В «Альта-Кофе» всегда в наличии сбалансированные сорта вроде Бразилии Можиана — с понятными нотами шоколада, ореха и карамели, без резкой кислотности и горечи."
								}
							},
							{
								"@type": "Question",
								"name": "Не разбираюсь в помоле — поможете подобрать пачку для дома?",
								"acceptedAnswer": {
									"@type": "Answer",
									"text": "Конечно. Достаточно назвать способ, которым ты варишь кофе (турка, чашка, френч-пресс, гейзерная или рожковая кофеварка). Мы смелем зерно за минуту прямо перед выдачей и подскажем точные граммовки."
								}
							},
							{
								"@type": "Question",
								"name": "Есть ли альтернативное молоко и напитки без кофеина?",
								"acceptedAnswer": {
									"@type": "Answer",
									"text": "Да, готовим на овсяном, кокосовом и миндальном молоке, а любой напиток можем сварить на зерне декаф — вкус остаётся таким же плотным и мягким."
								}
							},
							{
								"@type": "Question",
								"name": "Термос «Альта-Кофе» точно не протечёт в рюкзаке?",
								"acceptedAnswer": {
									"@type": "Answer",
									"text": "Да: у крышки двойное силиконовое уплотнение и механический замок от случайного нажатия. Термос спокойно ездит в сумке с ноутбуком и держит температуру до 6 часов. А ещё со своим термосом у нас всегда скидка 10% на любой напиток."
								}
							},
							{
								"@type": "Question",
								"name": "Как работает скидка на первый кофе?",
								"acceptedAnswer": {
									"@type": "Answer",
									"text": "Оставь почту в форме внизу страницы — сразу покажем твой промокод на скидку 20% на первый напиток в кофейне. Просто назови его бариста у стойки."
								}
							}
						]
					},
					{
						"@type": "ItemList",
						"@id": "https://landing.nakode.online/#catalog",
						"name": "Ассортимент кофейни «Альта-Кофе»",
						"itemListElement": [
							{
								"@type": "ListItem",
								"position": 1,
								"item": {
									"@type": "Product",
									"name": "Двойной эспрессо",
									"description": "Плотный, бархатный вкус с нотами тёмного шоколада и жареного фундука. Ровная сладость без резкой горечи.",
									"image": "https://landing.nakode.online/assets/img/menu-11.webp",
									"offers": {
										"@type": "Offer",
										"price": "210",
										"priceCurrency": "RUB",
										"availability": "https://schema.org/InStoreOnly",
										"url": "https://landing.nakode.online/#hits"
									}
								}
							},
							{
								"@type": "ListItem",
								"position": 2,
								"item": {
									"@type": "Product",
									"name": "Карамельный флэт",
									"description": "Сливочная текстура на цельном или овсяном молоке с нашей домашней солёной карамелью без готовых сиропов.",
									"image": "https://landing.nakode.online/assets/img/menu-10.webp",
									"offers": {
										"@type": "Offer",
										"price": "290",
										"priceCurrency": "RUB",
										"availability": "https://schema.org/InStoreOnly",
										"url": "https://landing.nakode.online/#hits"
									}
								}
							},
							{
								"@type": "ListItem",
								"position": 3,
								"item": {
									"@type": "Product",
									"name": "Айс-латте «Альта-Кофе»",
									"description": "Свежий двойной эспрессо на кристальном льду с нежным молоком и мягкой ванильной сладостью.",
									"image": "https://landing.nakode.online/assets/img/menu-9.webp",
									"offers": {
										"@type": "Offer",
										"price": "310",
										"priceCurrency": "RUB",
										"availability": "https://schema.org/InStoreOnly",
										"url": "https://landing.nakode.online/#hits"
									}
								}
							},
							{
								"@type": "ListItem",
								"position": 4,
								"item": {
									"@type": "Product",
									"name": "Капучино «Альта-Кофе»",
									"description": "Сладкая бархатная пенка и ровный эспрессо с нотами шоколада — классика для спокойного утра.",
									"image": "https://landing.nakode.online/assets/img/menu-1.webp",
									"offers": {
										"@type": "Offer",
										"price": "250",
										"priceCurrency": "RUB",
										"availability": "https://schema.org/InStoreOnly",
										"url": "https://landing.nakode.online/#hits"
									}
								}
							},
							{
								"@type": "ListItem",
								"position": 5,
								"item": {
									"@type": "Product",
									"name": "Американо",
									"description": "Свежий двойной эспрессо с мягкой горячей водой: чистый сбалансированный вкус без пережарки и горечи.",
									"image": "https://landing.nakode.online/assets/img/menu-2.webp",
									"offers": {
										"@type": "Offer",
										"price": "210",
										"priceCurrency": "RUB",
										"availability": "https://schema.org/InStoreOnly",
										"url": "https://landing.nakode.online/#hits"
									}
								}
							},
							{
								"@type": "ListItem",
								"position": 6,
								"item": {
									"@type": "Product",
									"name": "Ванильный латте",
									"description": "Мягкий сливочный напиток с натуральной бурбонской ванилью — готовим на обычном или овсяном молоке.",
									"image": "https://landing.nakode.online/assets/img/menu-3.webp",
									"offers": {
										"@type": "Offer",
										"price": "290",
										"priceCurrency": "RUB",
										"availability": "https://schema.org/InStoreOnly",
										"url": "https://landing.nakode.online/#hits"
									}
								}
							},
							{
								"@type": "ListItem",
								"position": 7,
								"item": {
									"@type": "Product",
									"name": "Пряный раф",
									"description": "Воздушный кофейно-сливочный напиток с тёплой карамелью и лёгкой нотой корицы — мягкий и не приторный.",
									"image": "https://landing.nakode.online/assets/img/menu-4.webp",
									"offers": {
										"@type": "Offer",
										"price": "320",
										"priceCurrency": "RUB",
										"availability": "https://schema.org/InStoreOnly",
										"url": "https://landing.nakode.online/#hits"
									}
								}
							},
							{
								"@type": "ListItem",
								"position": 8,
								"item": {
									"@type": "Product",
									"name": "Фильтр дня",
									"description": "Завариваем каждое утро на свежем зерне недели — чистый ароматный кофе, который отдаём за 30 секунд.",
									"image": "https://landing.nakode.online/assets/img/menu-5.webp",
									"offers": {
										"@type": "Offer",
										"price": "220",
										"priceCurrency": "RUB",
										"availability": "https://schema.org/InStoreOnly",
										"url": "https://landing.nakode.online/#hits"
									}
								}
							},
							{
								"@type": "ListItem",
								"position": 9,
								"item": {
									"@type": "Product",
									"name": "Флэт уайт",
									"description": "Двойная порция эспрессо и тонкий слой глянцевого молока — яркий кофейный вкус с мягким балансом.",
									"image": "https://landing.nakode.online/assets/img/menu-6.webp",
									"offers": {
										"@type": "Offer",
										"price": "270",
										"priceCurrency": "RUB",
										"availability": "https://schema.org/InStoreOnly",
										"url": "https://landing.nakode.online/#hits"
									}
								}
							},
							{
								"@type": "ListItem",
								"position": 10,
								"item": {
									"@type": "Product",
									"name": "Эспрессо-тоник",
									"description": "Освежающий микс эспрессо, сухого тоника и дольки грейпфрута — бодрит лучше любого лимонада.",
									"image": "https://landing.nakode.online/assets/img/menu-7.webp",
									"offers": {
										"@type": "Offer",
										"price": "310",
										"priceCurrency": "RUB",
										"availability": "https://schema.org/InStoreOnly",
										"url": "https://landing.nakode.online/#hits"
									}
								}
							},
							{
								"@type": "ListItem",
								"position": 11,
								"item": {
									"@type": "Product",
									"name": "Матча-латте",
									"description": "Церемониальный японский зелёный чай со взбитым овсяным молоком — мягкая бодрость без кофе.",
									"image": "https://landing.nakode.online/assets/img/menu-8.webp",
									"offers": {
										"@type": "Offer",
										"price": "310",
										"priceCurrency": "RUB",
										"availability": "https://schema.org/InStoreOnly",
										"url": "https://landing.nakode.online/#hits"
									}
								}
							},
							{
								"@type": "ListItem",
								"position": 12,
								"item": {
									"@type": "Product",
									"name": "Бразилия Сантос, 250 г",
									"description": "Тёмный шоколад, карамель и жареный фундук. Идеально для турки, гейзерной кофеварки и кофемашины.",
									"image": "https://landing.nakode.online/assets/img/grains-3.webp",
									"offers": {
										"@type": "Offer",
										"price": "690",
										"priceCurrency": "RUB",
										"availability": "https://schema.org/InStoreOnly",
										"url": "https://landing.nakode.online/#hits"
									}
								}
							},
							{
								"@type": "ListItem",
								"position": 13,
								"item": {
									"@type": "Product",
									"name": "Колумбия Супремо, 250 г",
									"description": "Сладкое красное яблоко, молочный шоколад и мягкое послевкусие. Раскрывается чисто в фильтре и френч-прессе.",
									"image": "https://landing.nakode.online/assets/img/grains-2.webp",
									"offers": {
										"@type": "Offer",
										"price": "790",
										"priceCurrency": "RUB",
										"availability": "https://schema.org/InStoreOnly",
										"url": "https://landing.nakode.online/#hits"
									}
								}
							},
							{
								"@type": "ListItem",
								"position": 14,
								"item": {
									"@type": "Product",
									"name": "Гватемала Антигуа, 250 г",
									"description": "Какао, спелая слива и пряная сладость. Ровно раскрывается в эспрессо и в напитках с молоком.",
									"image": "https://landing.nakode.online/assets/img/grains-4.webp",
									"offers": {
										"@type": "Offer",
										"price": "820",
										"priceCurrency": "RUB",
										"availability": "https://schema.org/InStoreOnly",
										"url": "https://landing.nakode.online/#hits"
									}
								}
							},
							{
								"@type": "ListItem",
								"position": 15,
								"item": {
									"@type": "Product",
									"name": "Эфиопия Иргачеффе, 250 г",
									"description": "Жасмин, бергамот и спелый персик. Чистая и ароматная чашка для воронки, кемекса и фильтр-кофеварки.",
									"image": "https://landing.nakode.online/assets/img/grains-1.webp",
									"offers": {
										"@type": "Offer",
										"price": "850",
										"priceCurrency": "RUB",
										"availability": "https://schema.org/InStoreOnly",
										"url": "https://landing.nakode.online/#hits"
									}
								}
							},
							{
								"@type": "ListItem",
								"position": 16,
								"item": {
									"@type": "Product",
									"name": "Кения AA, 250 г",
									"description": "Чёрная смородина, грейпфрут и тростниковый сахар — сочный профиль для любителей яркого спешелти.",
									"image": "https://landing.nakode.online/assets/img/grains-5.webp",
									"offers": {
										"@type": "Offer",
										"price": "890",
										"priceCurrency": "RUB",
										"availability": "https://schema.org/InStoreOnly",
										"url": "https://landing.nakode.online/#hits"
									}
								}
							},
							{
								"@type": "ListItem",
								"position": 17,
								"item": {
									"@type": "Product",
									"name": "Суматра Манделинг, 250 г",
									"description": "Горький шоколад, кедровый орех и тёплые специи. Плотный бархатный кофе совсем без кислинки.",
									"image": "https://landing.nakode.online/assets/img/grains-6.webp",
									"offers": {
										"@type": "Offer",
										"price": "840",
										"priceCurrency": "RUB",
										"availability": "https://schema.org/InStoreOnly",
										"url": "https://landing.nakode.online/#hits"
									}
								}
							},
							{
								"@type": "ListItem",
								"position": 18,
								"item": {
									"@type": "Product",
									"name": "Термос «Альта-Кофе», 500 мл",
									"description": "Матовая нержавеющая сталь и герметичная крышка — не протекает в рюкзаке и держит температуру всю дорогу.",
									"image": "https://landing.nakode.online/assets/img/merch-1.webp",
									"offers": {
										"@type": "Offer",
										"price": "2290",
										"priceCurrency": "RUB",
										"availability": "https://schema.org/InStoreOnly",
										"url": "https://landing.nakode.online/#hits"
									}
								}
							},
							{
								"@type": "ListItem",
								"position": 19,
								"item": {
									"@type": "Product",
									"name": "Термостакан с собой, 350 мл",
									"description": "Помещается в подстаканник авто, закрывается герметичной крышкой и даёт скидку 10% на любой кофе в свой стакан.",
									"image": "https://landing.nakode.online/assets/img/merch-5.webp",
									"offers": {
										"@type": "Offer",
										"price": "1690",
										"priceCurrency": "RUB",
										"availability": "https://schema.org/InStoreOnly",
										"url": "https://landing.nakode.online/#hits"
									}
								}
							},
							{
								"@type": "ListItem",
								"position": 20,
								"item": {
									"@type": "Product",
									"name": "Керамическая кружка, 320 мл",
									"description": "Толстые стенки долго держат тепло фильтра и американо, приятная матовая глазурь — подходит для посудомойки.",
									"image": "https://landing.nakode.online/assets/img/merch-2.webp",
									"offers": {
										"@type": "Offer",
										"price": "1190",
										"priceCurrency": "RUB",
										"availability": "https://schema.org/InStoreOnly",
										"url": "https://landing.nakode.online/#hits"
									}
								}
							},
							{
								"@type": "ListItem",
								"position": 21,
								"item": {
									"@type": "Product",
									"name": "Кофейная пара, 240 мл",
									"description": "Классическая форма для домашнего капучино и флэта — эстетичный утренний ритуал, как за стойкой «Альта-Кофе».",
									"image": "https://landing.nakode.online/assets/img/merch-6.webp",
									"offers": {
										"@type": "Offer",
										"price": "1490",
										"priceCurrency": "RUB",
										"availability": "https://schema.org/InStoreOnly",
										"url": "https://landing.nakode.online/#hits"
									}
								}
							},
							{
								"@type": "ListItem",
								"position": 22,
								"item": {
									"@type": "Product",
									"name": "Эмалированная кружка, 350 мл",
									"description": "Лёгкая и неубиваемая кружка с чёрным ободком — для поездок, пикников и неспешного кофе на балконе.",
									"image": "https://landing.nakode.online/assets/img/merch-3.webp",
									"offers": {
										"@type": "Offer",
										"price": "1290",
										"priceCurrency": "RUB",
										"availability": "https://schema.org/InStoreOnly",
										"url": "https://landing.nakode.online/#hits"
									}
								}
							},
							{
								"@type": "ListItem",
								"position": 23,
								"item": {
									"@type": "Product",
									"name": "Десертная тарелка, 20 см",
									"description": "Минималистичная белая тарелка для утреннего круассана и любимого десерта в пару к твоей чашке.",
									"image": "https://landing.nakode.online/assets/img/merch-4.webp",
									"offers": {
										"@type": "Offer",
										"price": "990",
										"priceCurrency": "RUB",
										"availability": "https://schema.org/InStoreOnly",
										"url": "https://landing.nakode.online/#hits"
									}
								}
							}
						]
					}
				]
			}
		</script>
