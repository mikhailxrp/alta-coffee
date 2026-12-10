<?php if ($messages !== []): ?>
<div class="admin-layout__flashes" role="status" aria-live="polite">
<?php foreach ($messages as $flash): ?>
	<p class="notify notify--<?= e((string) ($flash['type'] ?? 'info')) ?>">
		<?= e((string) ($flash['message'] ?? '')) ?>
	</p>
<?php endforeach; ?>
</div>
<?php endif; ?>
