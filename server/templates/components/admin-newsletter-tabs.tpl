<nav class="admin-toolbar__tabs" aria-label="Разделы рассылок">
	<ul class="admin-toolbar__tab-list">
		<li>
			<a
				class="admin-nav__link<?= $activeTab === 'campaigns' ? ' is-active' : '' ?>"
				href="/admin/campaigns"<?= $activeTab === 'campaigns' ? ' aria-current="page"' : '' ?>
			>
				Рассылки
			</a>
		</li>
		<li>
			<a
				class="admin-nav__link<?= $activeTab === 'mail-templates' ? ' is-active' : '' ?>"
				href="/admin/mail-templates"<?= $activeTab === 'mail-templates' ? ' aria-current="page"' : '' ?>
			>
				Шаблоны писем
			</a>
		</li>
	</ul>
</nav>
