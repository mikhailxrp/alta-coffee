<?php

declare(strict_types=1);

function getSeedSettings(): array
{
    return [
        'address_street' => 'ул. Покровка, 24',
        'address_note' => '4 минуты пешком от метро',
        'address_area' => 'на Покровке',
        'address_city' => 'Москва',
        'opens_at' => '08:00',
        'closes_at' => '21:00',
        'phone' => '+7 (495) 012-34-56',
        'email' => 'hello@altacoffee.ru',
        'telegram_url' => 'https://t.me/',
        'vk_url' => 'https://vk.com/',
        'subscribe_discount_percent' => 20,
        'promo_code' => 'ALTA20',
        'rating_value' => 4.9,
        'rating_count' => 420,
    ];
}

function getSeedProducts(): array
{
    return [
        // Напитки (11)
        [
            'category' => 'drinks',
            'title' => 'Двойной эспрессо',
            'badge' => '#1 Хит',
            'variant' => '',
            'description' => 'Плотный, бархатный вкус с нотами тёмного шоколада и жареного фундука. Ровная сладость без резкой горечи.',
            'price' => 210,
            'image_path' => 'assets/img/menu-11.webp',
            'image_alt' => 'Стакан двойного эспрессо «Альта-Кофе»',
            'image_width' => 206,
            'image_height' => 319,
            'sort_order' => 1,
        ],
        [
            'category' => 'drinks',
            'title' => 'Карамельный флэт',
            'badge' => '#2 Хит',
            'variant' => '',
            'description' => 'Сливочная текстура на цельном или овсяном молоке с нашей домашней солёной карамелью без готовых сиропов.',
            'price' => 290,
            'image_path' => 'assets/img/menu-10.webp',
            'image_alt' => 'Стакан карамельного флэта «Альта-Кофе»',
            'image_width' => 206,
            'image_height' => 316,
            'sort_order' => 2,
        ],
        [
            'category' => 'drinks',
            'title' => 'Айс-латте «Альта-Кофе»',
            'badge' => '#3 Хит',
            'variant' => '',
            'description' => 'Свежий двойной эспрессо на кристальном льду с нежным молоком и мягкой ванильной сладостью.',
            'price' => 310,
            'image_path' => 'assets/img/menu-9.webp',
            'image_alt' => 'Стакан айс-латте «Альта-Кофе»',
            'image_width' => 206,
            'image_height' => 320,
            'sort_order' => 3,
        ],
        [
            'category' => 'drinks',
            'title' => 'Капучино «Альта-Кофе»',
            'badge' => '250 мл · классика',
            'variant' => '',
            'description' => 'Сладкая бархатная пенка и ровный эспрессо с нотами шоколада — классика для спокойного утра.',
            'price' => 250,
            'image_path' => 'assets/img/menu-1.webp',
            'image_alt' => 'Стакан капучино «Альта-Кофе»',
            'image_width' => 279,
            'image_height' => 480,
            'sort_order' => 4,
        ],
        [
            'category' => 'drinks',
            'title' => 'Американо',
            'badge' => '250 мл · чистый вкус',
            'variant' => '',
            'description' => 'Свежий двойной эспрессо с мягкой горячей водой: чистый сбалансированный вкус без пережарки и горечи.',
            'price' => 210,
            'image_path' => 'assets/img/menu-2.webp',
            'image_alt' => 'Стакан американо «Альта-Кофе»',
            'image_width' => 292,
            'image_height' => 480,
            'sort_order' => 5,
        ],
        [
            'category' => 'drinks',
            'title' => 'Ванильный латте',
            'badge' => '350 мл · нежный',
            'variant' => '',
            'description' => 'Мягкий сливочный напиток с натуральной бурбонской ванилью — готовим на обычном или овсяном молоке.',
            'price' => 290,
            'image_path' => 'assets/img/menu-3.webp',
            'image_alt' => 'Стакан ванильного латте «Альта-Кофе»',
            'image_width' => 286,
            'image_height' => 480,
            'sort_order' => 6,
        ],
        [
            'category' => 'drinks',
            'title' => 'Пряный раф',
            'badge' => '300 мл · сливочный',
            'variant' => '',
            'description' => 'Воздушный кофейно-сливочный напиток с тёплой карамелью и лёгкой нотой корицы — мягкий и не приторный.',
            'price' => 320,
            'image_path' => 'assets/img/menu-4.webp',
            'image_alt' => 'Стакан рафа «Пряная карамель»',
            'image_width' => 291,
            'image_height' => 480,
            'sort_order' => 7,
        ],
        [
            'category' => 'drinks',
            'title' => 'Фильтр дня',
            'badge' => '300 мл · свежий лот',
            'variant' => '',
            'description' => 'Завариваем каждое утро на свежем зерне недели — чистый ароматный кофе, который отдаём за 30 секунд.',
            'price' => 220,
            'image_path' => 'assets/img/menu-5.webp',
            'image_alt' => 'Стакан фильтр-кофе дня',
            'image_width' => 285,
            'image_height' => 480,
            'sort_order' => 8,
        ],
        [
            'category' => 'drinks',
            'title' => 'Флэт уайт',
            'badge' => '200 мл · насыщенный',
            'variant' => '',
            'description' => 'Двойная порция эспрессо и тонкий слой глянцевого молока — яркий кофейный вкус с мягким балансом.',
            'price' => 270,
            'image_path' => 'assets/img/menu-6.webp',
            'image_alt' => 'Стакан флэт уайта «Альта-Кофе»',
            'image_width' => 287,
            'image_height' => 480,
            'sort_order' => 9,
        ],
        [
            'category' => 'drinks',
            'title' => 'Эспрессо-тоник',
            'badge' => '300 мл · со льдом',
            'variant' => '',
            'description' => 'Освежающий микс эспрессо, сухого тоника и дольки грейпфрута — бодрит лучше любого лимонада.',
            'price' => 310,
            'image_path' => 'assets/img/menu-7.webp',
            'image_alt' => 'Стакан эспрессо-тоника со льдом',
            'image_width' => 286,
            'image_height' => 480,
            'sort_order' => 10,
        ],
        [
            'category' => 'drinks',
            'title' => 'Матча-латте',
            'badge' => '300 мл · на овсяном',
            'variant' => '',
            'description' => 'Церемониальный японский зелёный чай со взбитым овсяным молоком — мягкая бодрость без кофе.',
            'price' => 310,
            'image_path' => 'assets/img/menu-8.webp',
            'image_alt' => 'Стакан матча-латте на овсяном молоке',
            'image_width' => 286,
            'image_height' => 480,
            'sort_order' => 11,
        ],

        // Зерно для дома (6)
        [
            'category' => 'beans',
            'title' => 'Бразилия Сантос',
            'badge' => '250 г · без кислинки',
            'variant' => '250 г',
            'description' => 'Тёмный шоколад, карамель и жареный фундук. Идеально для турки, гейзерной кофеварки и кофемашины.',
            'price' => 690,
            'image_path' => 'assets/img/grains-3.webp',
            'image_alt' => 'Пачка кофе Бразилия Сантос 250 г с помолом',
            'image_width' => 320,
            'image_height' => 480,
            'sort_order' => 1,
        ],
        [
            'category' => 'beans',
            'title' => 'Колумбия Супремо',
            'badge' => '250 г · баланс',
            'variant' => '250 г',
            'description' => 'Сладкое красное яблоко, молочный шоколад и мягкое послевкусие. Раскрывается чисто в фильтре и френч-прессе.',
            'price' => 790,
            'image_path' => 'assets/img/grains-2.webp',
            'image_alt' => 'Пачка кофе Колумбия Супремо 250 г с помолом',
            'image_width' => 319,
            'image_height' => 480,
            'sort_order' => 2,
        ],
        [
            'category' => 'beans',
            'title' => 'Гватемала Антигуа',
            'badge' => '250 г · плотный',
            'variant' => '250 г',
            'description' => 'Какао, спелая слива и пряная сладость. Ровно раскрывается в эспрессо и в напитках с молоком.',
            'price' => 820,
            'image_path' => 'assets/img/grains-4.webp',
            'image_alt' => 'Пачка кофе Гватемала Антигуа 250 г с помолом',
            'image_width' => 319,
            'image_height' => 480,
            'sort_order' => 3,
        ],
        [
            'category' => 'beans',
            'title' => 'Эфиопия Иргачеффе',
            'badge' => '250 г · лёгкий',
            'variant' => '250 г',
            'description' => 'Жасмин, бергамот и спелый персик. Чистая и ароматная чашка для воронки, кемекса и фильтр-кофеварки.',
            'price' => 850,
            'image_path' => 'assets/img/grains-1.webp',
            'image_alt' => 'Пачка кофе Эфиопия Иргачеффе 250 г с помолом',
            'image_width' => 319,
            'image_height' => 480,
            'sort_order' => 4,
        ],
        [
            'category' => 'beans',
            'title' => 'Кения AA',
            'badge' => '250 г · ягодный',
            'variant' => '250 г',
            'description' => 'Чёрная смородина, грейпфрут и тростниковый сахар — сочный профиль для любителей яркого спешелти.',
            'price' => 890,
            'image_path' => 'assets/img/grains-5.webp',
            'image_alt' => 'Пачка кофе Кения AA 250 г с помолом',
            'image_width' => 319,
            'image_height' => 480,
            'sort_order' => 5,
        ],
        [
            'category' => 'beans',
            'title' => 'Суматра Манделинг',
            'badge' => '250 г · насыщенный',
            'variant' => '250 г',
            'description' => 'Горький шоколад, кедровый орех и тёплые специи. Плотный бархатный кофе совсем без кислинки.',
            'price' => 840,
            'image_path' => 'assets/img/grains-6.webp',
            'image_alt' => 'Пачка кофе Суматра Манделинг 250 г с помолом',
            'image_width' => 320,
            'image_height' => 480,
            'sort_order' => 6,
        ],

        // Мерч (6)
        [
            'category' => 'merch',
            'title' => 'Термос «Альта-Кофе»',
            'badge' => '500 мл · до 8 ч тепла',
            'variant' => '500 мл',
            'description' => 'Матовая нержавеющая сталь и герметичная крышка — не протекает в рюкзаке и держит температуру всю дорогу.',
            'price' => 2290,
            'image_path' => 'assets/img/merch-1.webp',
            'image_alt' => 'Белый фирменный термос «Альта-Кофе» 500 мл',
            'image_width' => 146,
            'image_height' => 480,
            'sort_order' => 1,
        ],
        [
            'category' => 'merch',
            'title' => 'Термостакан с собой',
            'badge' => '350 мл · скидка 10%',
            'variant' => '350 мл',
            'description' => 'Помещается в подстаканник авто, закрывается герметичной крышкой и даёт скидку 10% на любой кофе в свой стакан.',
            'price' => 1690,
            'image_path' => 'assets/img/merch-5.webp',
            'image_alt' => 'Белый термостакан с чёрной крышкой 350 мл',
            'image_width' => 240,
            'image_height' => 480,
            'sort_order' => 2,
        ],
        [
            'category' => 'merch',
            'title' => 'Керамическая кружка',
            'badge' => '320 мл · керамика',
            'variant' => '320 мл',
            'description' => 'Толстые стенки долго держат тепло фильтра и американо, приятная матовая глазурь — подходит для посудомойки.',
            'price' => 1190,
            'image_path' => 'assets/img/merch-2.webp',
            'image_alt' => 'Белая керамическая кружка 320 мл',
            'image_width' => 479,
            'image_height' => 480,
            'sort_order' => 3,
        ],
        [
            'category' => 'merch',
            'title' => 'Кофейная пара',
            'badge' => '240 мл · чашка и блюдце',
            'variant' => '240 мл',
            'description' => 'Классическая форма для домашнего капучино и флэта — эстетичный утренний ритуал, как за стойкой «Альта-Кофе».',
            'price' => 1490,
            'image_path' => 'assets/img/merch-6.webp',
            'image_alt' => 'Кофейная пара: чашка с блюдцем 240 мл',
            'image_width' => 480,
            'image_height' => 436,
            'sort_order' => 4,
        ],
        [
            'category' => 'merch',
            'title' => 'Эмалированная кружка',
            'badge' => '350 мл · эмаль',
            'variant' => '350 мл',
            'description' => 'Лёгкая и неубиваемая кружка с чёрным ободком — для поездок, пикников и неспешного кофе на балконе.',
            'price' => 1290,
            'image_path' => 'assets/img/merch-3.webp',
            'image_alt' => 'Эмалированная кружка с чёрным ободком 350 мл',
            'image_width' => 480,
            'image_height' => 434,
            'sort_order' => 5,
        ],
        [
            'category' => 'merch',
            'title' => 'Десертная тарелка',
            'badge' => '20 см · фарфор',
            'variant' => '20 см',
            'description' => 'Минималистичная белая тарелка для утреннего круассана и любимого десерта в пару к твоей чашке.',
            'price' => 990,
            'image_path' => 'assets/img/merch-4.webp',
            'image_alt' => 'Белая десертная тарелка 20 см',
            'image_width' => 459,
            'image_height' => 480,
            'sort_order' => 6,
        ],
    ];
}

function getSeedFaqItems(): array
{
    return [
        [
            'question' => 'Спешелти — это обязательно кисло? Я просто люблю мягкий кофе',
            'answer' => 'Совсем нет. Кислинка бывает только в отдельных светлых ягодных лотах. В «Альта-Кофе» всегда в наличии сбалансированные сорта вроде Бразилии Можиана — с понятными нотами шоколада, ореха и карамели, без резкой кислотности и горечи.',
            'sort_order' => 1,
        ],
        [
            'question' => 'Не разбираюсь в помоле — поможете подобрать пачку для дома?',
            'answer' => 'Конечно. Достаточно назвать способ, которым ты варишь кофе (турка, чашка, френч-пресс, гейзерная или рожковая кофеварка). Мы смелем зерно за минуту прямо перед выдачей и подскажем точные граммовки.',
            'sort_order' => 2,
        ],
        [
            'question' => 'Есть ли альтернативное молоко и напитки без кофеина?',
            'answer' => 'Да, готовим на овсяном, кокосовом и миндальном молоке, а любой напиток можем сварить на зерне декаф — вкус остаётся таким же плотным и мягким.',
            'sort_order' => 3,
        ],
        [
            'question' => 'Термос «Альта-Кофе» точно не протечёт в рюкзаке?',
            'answer' => 'Да: у крышки двойное силиконовое уплотнение и механический замок от случайного нажатия. Термос спокойно ездит в сумке с ноутбуком и держит температуру до 6 часов. А ещё со своим термосом у нас всегда скидка 10% на любой напиток.',
            'sort_order' => 4,
        ],
        [
            'question' => 'Как работает скидка на первый кофе?',
            'answer' => 'Оставь почту в форме внизу страницы — сразу покажем твой промокод на скидку 20% на первый напиток в кофейне. Просто назови его бариста у стойки.',
            'sort_order' => 5,
        ],
    ];
}

function getSeedReviews(): array
{
    return [
        [
            'author_name' => 'Алина Смирнова',
            'text' => 'Забегаю перед работой уже полгода — карамельный флэт всегда ровный, мягкий и без горечи. Не нужно гадать, повезёт ли сегодня со сменой.',
            'rating' => 5,
            'photo_path' => 'assets/img/reviews-img-1.webp',
            'photo_alt' => 'Алина Смирнова со стаканчиком кофе',
            'photo_width' => 468,
            'photo_height' => 324,
            'sort_order' => 1,
        ],
        [
            'author_name' => 'Мария Ковалёва',
            'text' => 'Боялась брать зерно домой, думала, будет кисло. Бариста за минуту подобрал Бразилию и смолол под гейзерку — теперь варю дома как в кофейне.',
            'rating' => 5,
            'photo_path' => 'assets/img/reviews-img-2.webp',
            'photo_alt' => 'Мария Ковалёва с кофе с собой',
            'photo_width' => 283,
            'photo_height' => 324,
            'sort_order' => 2,
        ],
        [
            'author_name' => 'Екатерина Волкова',
            'text' => 'Взяла фирменный термос на 350 мл — ношу в рюкзаке с ноутбуком, ни разу не протёк, а кофе горячий даже через четыре часа.',
            'rating' => 5,
            'photo_path' => 'assets/img/reviews-img-1.webp',
            'photo_alt' => 'Екатерина Волкова с кофе «Альта-Кофе»',
            'photo_width' => 468,
            'photo_height' => 324,
            'sort_order' => 3,
        ],
    ];
}

function getSeedMailTemplates(): array
{
    return [
        [
            'name' => 'Акция',
            'style' => 'sale',
            'is_system' => 1,
            'subject' => '[Название акции] в Альта-Кофе',
            'preheader' => '[Коротко: что, на сколько дешевле, до какого числа]',
            'badge' => 'Акция',
            'heading' => '[Что и на сколько дешевле]',
            'body' => "[Условия: на что скидка, размер, сроки].\n\nЖдём тебя на {address}, ежедневно {opening_hours}.",
            'button_text' => 'Выбрать кофе',
            'button_url' => '/#hits',
        ],
        [
            'name' => 'Промо',
            'style' => 'promo',
            'is_system' => 1,
            'subject' => 'Скидка {discount_percent}% на первый кофе — промокод внутри',
            'preheader' => 'Назови промокод бариста у стойки',
            'badge' => 'Промокод',
            'heading' => 'Первый кофе со скидкой {discount_percent}%',
            'body' => "Назови бариста промокод {promo_code} — скидка {discount_percent}% на первую чашку.\n\nЖдём тебя на {address}, ежедневно {opening_hours}.",
            'button_text' => 'Как нас найти',
            'button_url' => '/#contacts',
        ],
        [
            'name' => 'Новости',
            'style' => 'news',
            'is_system' => 1,
            'subject' => '[Тема новости] — новости Альта-Кофе',
            'preheader' => '[Одна фраза о главном]',
            'badge' => 'Новости',
            'heading' => '[Заголовок новости]',
            'body' => "[Что нового: лот, напиток или изменение графика — коротко и с фактами].\n\nЗаходи на {address}, мы работаем ежедневно {opening_hours}.",
            'button_text' => 'Открыть сайт',
            'button_url' => '/',
        ],
    ];
}

function seedDatabase(PDO $pdo): void
{
    $now = (new DateTimeImmutable('now'))->format('Y-m-d H:i:s');

    $pdo->beginTransaction();

    try {
        $settings = getSeedSettings();
        $settingsStatement = $pdo->prepare(
            'INSERT INTO site_settings (
                id, address_street, address_note, address_area, address_city,
                opens_at, closes_at, phone, email, telegram_url, vk_url,
                subscribe_discount_percent, promo_code, rating_value, rating_count, updated_at
            ) VALUES (
                1, :address_street, :address_note, :address_area, :address_city,
                :opens_at, :closes_at, :phone, :email, :telegram_url, :vk_url,
                :subscribe_discount_percent, :promo_code, :rating_value, :rating_count, :updated_at
            )'
        );
        $settingsStatement->execute([
            ':address_street' => $settings['address_street'],
            ':address_note' => $settings['address_note'],
            ':address_area' => $settings['address_area'],
            ':address_city' => $settings['address_city'],
            ':opens_at' => $settings['opens_at'],
            ':closes_at' => $settings['closes_at'],
            ':phone' => $settings['phone'],
            ':email' => $settings['email'],
            ':telegram_url' => $settings['telegram_url'],
            ':vk_url' => $settings['vk_url'],
            ':subscribe_discount_percent' => $settings['subscribe_discount_percent'],
            ':promo_code' => $settings['promo_code'],
            ':rating_value' => $settings['rating_value'],
            ':rating_count' => $settings['rating_count'],
            ':updated_at' => $now,
        ]);

        $productStatement = $pdo->prepare(
            'INSERT INTO products (
                category, title, badge, variant, description, price,
                image_path, image_alt, image_width, image_height,
                sort_order, is_published, created_at, updated_at
            ) VALUES (
                :category, :title, :badge, :variant, :description, :price,
                :image_path, :image_alt, :image_width, :image_height,
                :sort_order, 1, :created_at, :updated_at
            )'
        );
        foreach (getSeedProducts() as $product) {
            $productStatement->execute([
                ':category' => $product['category'],
                ':title' => $product['title'],
                ':badge' => $product['badge'],
                ':variant' => $product['variant'],
                ':description' => $product['description'],
                ':price' => $product['price'],
                ':image_path' => $product['image_path'],
                ':image_alt' => $product['image_alt'],
                ':image_width' => $product['image_width'],
                ':image_height' => $product['image_height'],
                ':sort_order' => $product['sort_order'],
                ':created_at' => $now,
                ':updated_at' => $now,
            ]);
        }

        $faqStatement = $pdo->prepare(
            'INSERT INTO faq_items (
                question, answer, sort_order, is_published, created_at, updated_at
            ) VALUES (
                :question, :answer, :sort_order, 1, :created_at, :updated_at
            )'
        );
        foreach (getSeedFaqItems() as $faq) {
            $faqStatement->execute([
                ':question' => $faq['question'],
                ':answer' => $faq['answer'],
                ':sort_order' => $faq['sort_order'],
                ':created_at' => $now,
                ':updated_at' => $now,
            ]);
        }

        $reviewStatement = $pdo->prepare(
            'INSERT INTO reviews (
                author_name, text, rating, photo_path, photo_alt, photo_width, photo_height,
                sort_order, is_published, created_at, updated_at
            ) VALUES (
                :author_name, :text, :rating, :photo_path, :photo_alt, :photo_width, :photo_height,
                :sort_order, 1, :created_at, :updated_at
            )'
        );
        foreach (getSeedReviews() as $review) {
            $reviewStatement->execute([
                ':author_name' => $review['author_name'],
                ':text' => $review['text'],
                ':rating' => $review['rating'],
                ':photo_path' => $review['photo_path'],
                ':photo_alt' => $review['photo_alt'],
                ':photo_width' => $review['photo_width'],
                ':photo_height' => $review['photo_height'],
                ':sort_order' => $review['sort_order'],
                ':created_at' => $now,
                ':updated_at' => $now,
            ]);
        }

        $mailSettingsStatement = $pdo->prepare(
            'INSERT OR IGNORE INTO mail_settings (id, updated_at) VALUES (1, :updated_at)'
        );
        $mailSettingsStatement->execute([':updated_at' => $now]);

        $mailTemplateStatement = $pdo->prepare(
            'INSERT INTO mail_templates (
                name, style, is_system, subject, preheader, badge,
                heading, body, button_text, button_url, created_at, updated_at
            ) VALUES (
                :name, :style, :is_system, :subject, :preheader, :badge,
                :heading, :body, :button_text, :button_url, :created_at, :updated_at
            )'
        );
        foreach (getSeedMailTemplates() as $template) {
            $mailTemplateStatement->execute([
                ':name' => $template['name'],
                ':style' => $template['style'],
                ':is_system' => $template['is_system'],
                ':subject' => $template['subject'],
                ':preheader' => $template['preheader'],
                ':badge' => $template['badge'],
                ':heading' => $template['heading'],
                ':body' => $template['body'],
                ':button_text' => $template['button_text'],
                ':button_url' => $template['button_url'],
                ':created_at' => $now,
                ':updated_at' => $now,
            ]);
        }

        $pdo->commit();
    } catch (Throwable $exception) {
        $pdo->rollBack();
        throw $exception;
    }
}
