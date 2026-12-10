<span class="stars" aria-hidden="true">
<?php for ($index = 1; $index <= 5; $index += 1): ?>
	<svg class="stars__icon<?= $index > $rating ? ' stars__icon--empty' : '' ?>" viewBox="0 0 20 20">
		<path
			d="M10 1.5l2.6 5.3 5.9.9-4.3 4.1 1 5.8L10 14.8l-5.2 2.8 1-5.8-4.3-4.1 5.9-.9L10 1.5Z"
		></path>
	</svg>
<?php endfor; ?>
</span>
<?php if (($srLabel ?? '') !== ''): ?>
<span class="sr-only"><?= e($srLabel) ?></span>
<?php endif; ?>
