<section class="admin-section" aria-labelledby="database-backup-title">
	<div class="admin-toolbar">
		<div>
			<h1 class="admin-toolbar__title" id="database-backup-title">База данных</h1>
			<p class="admin-toolbar__subtitle">
				Скачать копию SQLite на компьютер.
			</p>
		</div>
	</div>

	<?= renderTemplate('components/admin-database-tabs', ['activeTab' => 'backup']) ?>

<?php if (!$isBackupWritable): ?>
	<div class="admin-section__notices" role="status" aria-live="polite" data-admin-flash-list>
		<div class="notify notify--error notify--dismissible" data-admin-flash data-flash-type="error">
			<p class="notify__text">
				Каталог для копий недоступен для записи: <?= e((string) $backupDirectory) ?>.
				Проверь права на папку server/storage.
			</p>
			<button class="notify__close" type="button" aria-label="Закрыть уведомление" data-admin-flash-close>
				<svg aria-hidden="true" focusable="false" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
					<path d="M18 6 6 18M6 6l12 12"></path>
				</svg>
			</button>
		</div>
	</div>
<?php endif; ?>

	<div class="admin-card">
		<div class="admin-card__head">
			<h2 class="admin-card__title">Резервная копия</h2>
			<p class="admin-card__label">
				Копия создаётся командой VACUUM INTO — это согласованный снимок базы,
				его можно делать, пока сайт принимает заявки.
			</p>
		</div>

		<p class="admin-card__hint">Файл базы: <?= e((string) $databasePath) ?></p>
		<p class="admin-card__hint">
			Размер: <?= e((string) $databaseSizeLabel) ?> · таблиц: <?= e((string) $tablesCount) ?> ·
			имя при скачивании: <?= e((string) $backupFileName) ?>
		</p>
		<p class="admin-card__hint">
			Временная копия удаляется с сервера сразу после скачивания. Открывается
			в DB Browser for SQLite или другом клиенте SQLite.
		</p>

		<div class="admin-toolbar__actions">
			<a class="btn btn--primary" href="/admin/database/backup/download">Скачать копию БД</a>
		</div>
	</div>
</section>
