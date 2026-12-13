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

<?php if (!$isSnapshotSupported): ?>
	<div class="admin-section__notices" role="status" aria-live="polite" data-admin-flash-list>
		<div class="notify notify--error notify--dismissible" data-admin-flash data-flash-type="error">
			<p class="notify__text">
				Для копии нужна SQLite 3.27 или новее либо PHP-расширение sqlite3. На сервере:
				SQLite <?= e($sqliteVersion !== '' ? $sqliteVersion : 'версия неизвестна') ?>,
				расширения sqlite3 нет. Включи sqlite3 в настройках PHP хостинга
				или скачай базу через панель хостинга.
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
<?php if ($isSnapshotSupported): ?>
				Копия создаётся <?= e($snapshotMethodLabel) ?> — это согласованный снимок базы,
				его можно делать, пока сайт принимает заявки.
<?php else: ?>
				Создать копию на этом сервере нечем — см. уведомление выше.
<?php endif; ?>
			</p>
		</div>

		<p class="admin-card__hint">Файл базы: <?= e((string) $databasePath) ?></p>
		<p class="admin-card__hint">
			Размер: <?= e((string) $databaseSizeLabel) ?> · таблиц: <?= e((string) $tablesCount) ?> ·
			имя при скачивании: <?= e((string) $backupFileName) ?>
		</p>
		<p class="admin-card__hint">
			SQLite на сервере: <?= e($sqliteVersion !== '' ? $sqliteVersion : 'версия неизвестна') ?> ·
			расширение sqlite3: <?= $isSqlite3Available ? 'есть' : 'нет' ?>
		</p>
		<p class="admin-card__hint">
			Копия создаётся по нажатию кнопки и удаляется с сервера
			сразу после скачивания. Открывается в DB Browser for SQLite или другом клиенте.
		</p>

<?php if ($isSnapshotSupported): ?>
		<form class="admin-toolbar__actions" action="/admin/database/backup/download" method="post">
			<input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>" />
			<button class="btn btn--primary" type="submit"<?= $isBackupWritable ? '' : ' disabled' ?>>Скачать копию БД</button>
		</form>
<?php endif; ?>
	</div>
</section>
