<div class="admin-table__sort">
    <button
        class="admin-table__drag-handle"
        type="button"
        aria-label="Изменить порядок: <?= e($label) ?>"
        aria-describedby="admin-sort-help"
        aria-expanded="false"
        data-sort-handle
        hidden
    >
        <svg width="18" height="24" viewBox="0 0 18 24" fill="currentColor" aria-hidden="true" focusable="false">
            <circle cx="6" cy="6" r="1.5" /><circle cx="12" cy="6" r="1.5" />
            <circle cx="6" cy="12" r="1.5" /><circle cx="12" cy="12" r="1.5" />
            <circle cx="6" cy="18" r="1.5" /><circle cx="12" cy="18" r="1.5" />
        </svg>
    </button>
    <div class="admin-table__sort-controls" data-sort-controls>
        <form class="admin-table__inline-form" action="<?= e($moveUrl) ?>" method="post" data-sort-up>
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>" />
            <input type="hidden" name="direction" value="up" />
            <button class="btn btn--secondary admin-table__sort-button" type="submit"
                aria-label="Поднять выше: <?= e($label) ?>"<?= $index === 0 ? ' disabled' : '' ?>>↑</button>
        </form>
        <form class="admin-table__inline-form" action="<?= e($moveUrl) ?>" method="post" data-sort-down>
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>" />
            <input type="hidden" name="direction" value="down" />
            <button class="btn btn--secondary admin-table__sort-button" type="submit"
                aria-label="Опустить ниже: <?= e($label) ?>"<?= $index === $lastIndex ? ' disabled' : '' ?>>↓</button>
        </form>
    </div>
</div>
