<p class="admin-table__sort-help" id="admin-sort-help" data-sort-help hidden>
    Перетащи строку за ручку слева. Нажми на ручку, чтобы показать кнопки, или используй стрелки ↑ / ↓ на клавиатуре.
</p>
<p class="sr-only" role="status" aria-live="polite" data-sort-status></p>
<form method="post" data-sort-form hidden>
    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>" />
    <input type="hidden" name="target_id" value="" />
    <input type="hidden" name="direction" value="" />
</form>
