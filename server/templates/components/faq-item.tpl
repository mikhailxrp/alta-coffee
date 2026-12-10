<details class="faq__item"<?= $item['is_open'] ? ' open' : '' ?>>
	<summary class="faq__question"><?= e($item['question']) ?></summary>
	<div class="faq__answer">
<?php foreach ($item['paragraphs'] as $paragraph): ?>
		<p><?= e($paragraph) ?></p>
<?php endforeach; ?>
	</div>
</details>
