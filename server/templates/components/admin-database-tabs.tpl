<nav class="admin-toolbar__tabs" aria-label="Разделы базы данных">
	<ul class="admin-toolbar__tab-list">
		<li>
			<a
				class="admin-nav__link<?= $activeTab === 'status' ? ' is-active' : '' ?>"
				href="/admin/database"<?= $activeTab === 'status' ? ' aria-current="page"' : '' ?>
			>
				Состояние
			</a>
		</li>
		<li>
			<a
				class="admin-nav__link<?= $activeTab === 'backup' ? ' is-active' : '' ?>"
				href="/admin/database/backup"<?= $activeTab === 'backup' ? ' aria-current="page"' : '' ?>
			>
				Резервная копия
			</a>
		</li>
	</ul>
</nav>
