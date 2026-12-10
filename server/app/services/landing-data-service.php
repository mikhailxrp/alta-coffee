<?php

declare(strict_types=1);

function getContentBlockRegistry(): array
{
    static $registry = null;
    if ($registry === null) {
        $registry = require dirname(__DIR__, 2) . '/config/content-blocks.php';
    }

    return $registry;
}

/**
 * Готовит HTML и атрибуты редактирования для статических текстов лендинга.
 *
 * @return array<string, array{html: string, attributes: string}>
 */
function prepareContentBlocks(bool $isEditMode): array
{
    $registry = getContentBlockRegistry();
    $overrides = getContentBlockOverrides();
    $blocks = [];

    foreach ($registry as $key => $meta) {
        $default = (string) $meta['default'];
        $value = array_key_exists($key, $overrides) ? $overrides[$key] : $default;
        $isMultiline = (bool) $meta['multiline'];

        $html = e($value);
        if ($isMultiline) {
            $html = str_replace("\n", "<br />\n", $html);
        }

        $attributes = '';
        if ($isEditMode) {
            $encodedDefault = str_replace("\n", '&#10;', e($default));
            $attributes = ' data-content-key="' . e($key) . '"'
                . ' data-content-kind="' . e((string) $meta['kind']) . '"'
                . ' data-content-multiline="' . ($isMultiline ? 'true' : 'false') . '"'
                . ' data-content-max="' . e((string) $meta['max_length']) . '"'
                . ' data-content-label="' . e((string) $meta['label']) . '"'
                . ' data-content-default="' . $encodedDefault . '"'
                . ' tabindex="0"';
        }

        $blocks[$key] = [
            'html' => $html,
            'attributes' => $attributes,
        ];
    }

    return $blocks;
}

/**
 * Возвращает подготовленный блок контента по ключу или бросает исключение, если ключа нет в реестре.
 *
 * @param array<string, array{html: string, attributes: string}> $contentBlocks
 * @return array{html: string, attributes: string}
 */
function getContentBlock(array $contentBlocks, string $key): array
{
    if (!array_key_exists($key, $contentBlocks)) {
        throw new InvalidArgumentException('Неизвестный ключ контента: ' . $key);
    }

    return $contentBlocks[$key];
}

function getLandingData(bool $isEditMode = false): array
{
    $settings = getSiteSettings();
    $rawProducts = getPublishedProducts();
    $rawFaqItems = getPublishedFaqItems();
    $rawReviews = getPublishedReviews();
    $contentBlocks = prepareContentBlocks($isEditMode);

    $productsByCategory = prepareProductsByCategory($rawProducts);
    $orderedProducts = array_merge(
        $productsByCategory['drinks'],
        $productsByCategory['beans'],
        $productsByCategory['merch']
    );
    $faqItems = prepareFaqItems($rawFaqItems);
    $reviews = prepareReviews($rawReviews);

    $ratingValue = (float) $settings['rating_value'];
    $jsonLdGraph = buildLandingJsonLd($settings, $orderedProducts, $faqItems);
    $jsonLdContent = json_encode(
        $jsonLdGraph,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR
    );

    return [
        'isEditMode' => $isEditMode,
        'contentBlocks' => $contentBlocks,
        'settings' => $settings,
        'phoneHref' => formatPhoneHref((string) $settings['phone']),
        'addressNote' => rtrim((string) $settings['address_note'], '.'),
        'ratingFormatted' => number_format($ratingValue, 1, '.', ''),
        'ratingStars' => max(1, min(5, (int) round($ratingValue))),
        'ratingCountLabel' => (string) $settings['rating_count'] . '+',
        'productsByCategory' => $productsByCategory,
        'hasMoreDrinks' => count($productsByCategory['drinks']) > APP_CONFIG['drinks_visible_limit'],
        'faqItems' => $faqItems,
        'reviews' => $reviews,
        'jsonLdContent' => $jsonLdContent,
    ];
}

function prepareProductsByCategory(array $rawProducts): array
{
    $grouped = [
        'drinks' => [],
        'beans' => [],
        'merch' => [],
    ];

    $buttonLabels = APP_CONFIG['product_button_labels'];
    $drinksVisibleLimit = APP_CONFIG['drinks_visible_limit'];

    foreach ($rawProducts as $product) {
        $category = (string) $product['category'];
        if (!array_key_exists($category, $grouped)) {
            continue;
        }

        $title = (string) $product['title'];
        $variant = trim((string) $product['variant']);
        $price = (int) $product['price'];
        $fullTitle = $variant !== '' ? $title . ', ' . $variant : $title;
        $formattedPrice = formatPrice($price);
        $index = count($grouped[$category]);

        $grouped[$category][] = [
            'id' => (int) $product['id'],
            'category' => $category,
            'title' => $title,
            'full_title' => $fullTitle,
            'badge' => (string) $product['badge'],
            'variant' => $variant,
            'description' => (string) $product['description'],
            'price' => $price,
            'formatted_price' => $formattedPrice,
            'order_item' => $fullTitle . ' (' . $formattedPrice . ')',
            'button_label' => $buttonLabels[$category] ?? 'Отложить',
            'image_path' => ltrim((string) $product['image_path'], '/'),
            'image_url' => '/' . ltrim((string) $product['image_path'], '/'),
            'image_alt' => (string) $product['image_alt'],
            'image_width' => (int) $product['image_width'],
            'image_height' => (int) $product['image_height'],
            'is_hidden' => $category === 'drinks' && $index >= $drinksVisibleLimit,
        ];
    }

    return $grouped;
}

function prepareFaqItems(array $rawFaqItems): array
{
    $items = [];

    foreach ($rawFaqItems as $index => $faqItem) {
        $rawAnswer = str_replace(["\r\n", "\r"], "\n", trim((string) $faqItem['answer']));
        $chunks = preg_split('/\n{2,}/', $rawAnswer) ?: [];
        $paragraphs = [];

        foreach ($chunks as $chunk) {
            $trimmed = trim($chunk);
            if ($trimmed !== '') {
                $paragraphs[] = $trimmed;
            }
        }

        $items[] = [
            'id' => (int) $faqItem['id'],
            'question' => (string) $faqItem['question'],
            'paragraphs' => $paragraphs,
            'plain_answer' => implode(' ', $paragraphs),
            'is_open' => $index === 0,
        ];
    }

    return $items;
}

function prepareReviews(array $rawReviews): array
{
    $reviews = [];

    foreach ($rawReviews as $review) {
        $reviews[] = [
            'id' => (int) $review['id'],
            'author_name' => (string) $review['author_name'],
            'text' => (string) $review['text'],
            'rating' => max(1, min(5, (int) $review['rating'])),
            'photo_url' => '/' . ltrim((string) $review['photo_path'], '/'),
            'photo_alt' => (string) $review['photo_alt'],
            'photo_width' => (int) $review['photo_width'],
            'photo_height' => (int) $review['photo_height'],
        ];
    }

    return $reviews;
}

function formatPhoneHref(string $phone): string
{
    $digits = preg_replace('/\D+/', '', $phone) ?? '';

    return 'tel:+' . $digits;
}

function formatJsonLdPhone(string $phone): string
{
    $digits = preg_replace('/\D+/', '', $phone) ?? '';

    if (strlen($digits) === 11 && ($digits[0] === '7' || $digits[0] === '8')) {
        return '+7-'
            . substr($digits, 1, 3) . '-'
            . substr($digits, 4, 3) . '-'
            . substr($digits, 7, 2) . '-'
            . substr($digits, 9, 2);
    }

    return '+' . $digits;
}

function buildLandingJsonLd(array $settings, array $products, array $faqItems): array
{
    $siteUrl = rtrim((string) APP_CONFIG['site_url'], '/');

    $coffeeShop = [
        '@type' => 'CafeOrCoffeeShop',
        '@id' => $siteUrl . '/#coffee-shop',
        'name' => 'Альта-Кофе',
        'alternateName' => 'Alta Coffee',
        'url' => $siteUrl . '/',
        'image' => $siteUrl . '/assets/img/og-preview.jpg',
        'logo' => $siteUrl . '/assets/img/icon-512.png',
        'description' => 'Спешелти-кофейня ' . (string) $settings['address_area']
            . ': напитки на месте и с собой, еженедельная обжарка зерна с помолом под домашний способ заваривания и фирменный мерч.',
        'telephone' => formatJsonLdPhone((string) $settings['phone']),
        'email' => (string) $settings['email'],
    ];

    if ($products !== []) {
        $prices = array_column($products, 'price');
        $coffeeShop['priceRange'] = min($prices) . '–' . max($prices) . ' ₽';
    }

    $coffeeShop['servesCuisine'] = ['Кофе', 'Спешелти-кофе', 'Напитки'];
    $coffeeShop['address'] = [
        '@type' => 'PostalAddress',
        'streetAddress' => (string) $settings['address_street'],
        'addressLocality' => (string) $settings['address_city'],
        'addressCountry' => 'RU',
    ];
    $coffeeShop['openingHoursSpecification'] = [
        [
            '@type' => 'OpeningHoursSpecification',
            'dayOfWeek' => [
                'Monday',
                'Tuesday',
                'Wednesday',
                'Thursday',
                'Friday',
                'Saturday',
                'Sunday',
            ],
            'opens' => (string) $settings['opens_at'],
            'closes' => (string) $settings['closes_at'],
        ],
    ];

    $faqEntities = [];
    foreach ($faqItems as $faqItem) {
        $faqEntities[] = [
            '@type' => 'Question',
            'name' => $faqItem['question'],
            'acceptedAnswer' => [
                '@type' => 'Answer',
                'text' => $faqItem['plain_answer'],
            ],
        ];
    }

    $catalogItems = [];
    foreach ($products as $index => $product) {
        $catalogItems[] = [
            '@type' => 'ListItem',
            'position' => $index + 1,
            'item' => [
                '@type' => 'Product',
                'name' => $product['full_title'],
                'description' => $product['description'],
                'image' => $siteUrl . '/' . $product['image_path'],
                'offers' => [
                    '@type' => 'Offer',
                    'price' => (string) $product['price'],
                    'priceCurrency' => 'RUB',
                    'availability' => 'https://schema.org/InStoreOnly',
                    'url' => $siteUrl . '/#hits',
                ],
            ],
        ];
    }

    return [
        '@context' => 'https://schema.org',
        '@graph' => [
            [
                '@type' => 'WebSite',
                '@id' => $siteUrl . '/#website',
                'url' => $siteUrl . '/',
                'name' => 'Альта-Кофе',
                'inLanguage' => 'ru-RU',
                'description' => 'Кофейня «Альта-Кофе»: спешелти-кофе на месте и с собой, свежеобжаренное зерно с помолом под твой способ заваривания и минималистичный фирменный мерч.',
            ],
            $coffeeShop,
            [
                '@type' => 'FAQPage',
                '@id' => $siteUrl . '/#faq',
                'mainEntity' => $faqEntities,
            ],
            [
                '@type' => 'ItemList',
                '@id' => $siteUrl . '/#catalog',
                'name' => 'Ассортимент кофейни «Альта-Кофе»',
                'itemListElement' => $catalogItems,
            ],
        ],
    ];
}
