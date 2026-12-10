<!DOCTYPE html>
<html lang="ru">
	<head>
		<meta charset="UTF-8" />
		<meta name="viewport" content="width=device-width, initial-scale=1" />
		<meta name="description" content="Вход в панель управления кофейни «Альта-Кофе»." />
		<meta name="robots" content="noindex, nofollow" />
		<title><?= e($pageTitle) ?></title>
		<link rel="icon" type="image/svg+xml" href="/assets/img/favicon.svg" />
		<link rel="stylesheet" href="<?= e(asset('assets/css/admin.css')) ?>" />
		<script type="module" src="<?= e(asset('assets/js/admin.js')) ?>"></script>
	</head>
	<body class="admin-layout admin-layout--auth">
		<a class="skip-link" href="#main">Перейти к основному содержимому</a>

		<main class="admin-layout__auth-main" id="main">
			<?= $flashHtml ?>
			<?= $content ?>
		</main>
	</body>
</html>
