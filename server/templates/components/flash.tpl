<?php if ($messages !== []): ?>
<div class="admin-layout__flashes" role="status" aria-live="polite" data-admin-flash-list>
<?php foreach ($messages as $flash): ?>
<?php $flashType = (string) ($flash['type'] ?? 'info'); ?>
	<div class="notify notify--<?= e($flashType) ?> notify--dismissible" data-admin-flash data-flash-type="<?= e($flashType) ?>">
		<p class="notify__text"><?= e((string) ($flash['message'] ?? '')) ?></p>
		<button
			class="notify__close"
			type="button"
			aria-label="Закрыть уведомление"
			data-admin-flash-close
		>
			<svg
				aria-hidden="true"
				focusable="false"
				width="16"
				height="16"
				viewBox="0 0 24 24"
				fill="none"
				stroke="currentColor"
				stroke-width="2"
				stroke-linecap="round"
			>
				<path d="M18 6 6 18M6 6l12 12"></path>
			</svg>
		</button>
	</div>
<?php endforeach; ?>
</div>
<?php endif; ?>
