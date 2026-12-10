<!doctype html>
<html lang="ru">
	<head>
<?= $sections['head'] ?>
	</head>
	<body id="top"<?= !empty($isEditMode) ? ' class="is-content-editing is-content-highlight"' : '' ?>>
		<a class="skip-link" href="#main">Перейти к основному содержимому</a>

<?= $sections['header'] ?>

		<main id="main">
			<?= $sections['hero'] ?>

			<?= $sections['categories'] ?>

			<?= $sections['story'] ?>

			<?= $sections['showcase'] ?>

			<?= $sections['home-ritual'] ?>

			<?= $sections['faq'] ?>

			<?= $sections['reviews'] ?>
		</main>

		<?= $sections['footer'] ?>

		<?= $sections['modals'] ?>
<?php if (!empty($flashMessages)): ?>
		<div class="notify-list" aria-live="polite" data-notify-list>
<?php foreach ($flashMessages as $flash): ?>
			<p class="notify notify--<?= e((string) ($flash['type'] ?? 'info')) ?>">
				<?= e((string) ($flash['message'] ?? '')) ?>
			</p>
<?php endforeach; ?>
		</div>
<?php endif; ?>
<?php if (!empty($editorPanelHtml)): ?>
<?= $editorPanelHtml ?>
<?php endif; ?>
	</body>
</html>
