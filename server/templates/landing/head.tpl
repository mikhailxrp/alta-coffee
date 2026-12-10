
		<meta charset="UTF-8" />
		<meta name="viewport" content="width=device-width, initial-scale=1" />
		<meta
			name="description"
			content="Кофейня «Альта-Кофе»: спешелти-кофе на месте и с собой, свежеобжаренное зерно с помолом под твой способ заваривания и минималистичный фирменный мерч."
		/>
<?php if (!empty($isEditMode)): ?>
		<meta name="robots" content="noindex, nofollow" />
<?php else: ?>
		<meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1" />
<?php endif; ?>
		<meta name="theme-color" content="#eeeff1" />
		<title>Альта-Кофе — свежая обжарка, кофе с собой и зерно для дома</title>
		<link rel="canonical" href="https://landing.nakode.online/" />
		<link
			rel="alternate"
			type="text/markdown"
			href="https://landing.nakode.online/llms.txt"
			title="Информация о сайте для ИИ-агентов"
		/>
		<link rel="icon" type="image/svg+xml" href="/assets/img/favicon.svg" />
		<link rel="apple-touch-icon" sizes="180x180" href="/assets/img/apple-touch-icon.png" />
		<link rel="manifest" href="/site.webmanifest" />
		<link
			rel="preload"
			as="font"
			type="font/woff2"
			href="/assets/fonts/jost/jost-variable-cyrillic.woff2"
			crossorigin
		/>
		<meta property="og:type" content="website" />
		<meta property="og:locale" content="ru_RU" />
		<meta property="og:site_name" content="Альта-Кофе" />
		<meta property="og:url" content="https://landing.nakode.online/" />
		<meta
			property="og:title"
			content="Альта-Кофе — свежая обжарка, кофе с собой и зерно для дома"
		/>
		<meta
			property="og:description"
			content="Спешелти-кофе без горечи и кислинки, свежее зерно с помолом под твой способ заваривания, чашки и термосы."
		/>
		<meta
			property="og:image"
			content="https://landing.nakode.online/assets/img/og-preview.jpg"
		/>
		<meta property="og:image:type" content="image/jpeg" />
		<meta property="og:image:width" content="1200" />
		<meta property="og:image:height" content="630" />
		<meta
			property="og:image:alt"
			content="Белый стаканчик кофе «Альта-Кофе», пачка свежеобжаренного зерна и фирменный термос"
		/>
		<meta name="twitter:card" content="summary_large_image" />
		<meta
			name="twitter:title"
			content="Альта-Кофе — свежая обжарка, кофе с собой и зерно для дома"
		/>
		<meta
			name="twitter:description"
			content="Спешелти-кофе без горечи и кислинки, свежее зерно с помолом под твой способ заваривания, чашки и термосы."
		/>
		<meta
			name="twitter:image"
			content="https://landing.nakode.online/assets/img/og-preview.jpg"
		/>
		<link rel="stylesheet" href="<?= e(asset('assets/css/main.css')) ?>" />
		<script type="module" src="<?= e(asset('assets/js/main.js')) ?>"></script>
<?php if (!empty($isEditMode)): ?>
		<link rel="stylesheet" href="<?= e(asset('assets/css/editor.css')) ?>" />
		<script type="module" src="<?= e(asset('assets/js/editor.js')) ?>"></script>
<?php endif; ?>
<?= $jsonLd ?>
