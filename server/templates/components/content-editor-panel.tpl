		<aside
			class="content-editor-panel"
			aria-label="Панель редактирования текстов"
			data-content-editor-panel
			data-save-url="/admin/editor/content"
		>
			<input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>" data-editor-csrf />

			<div class="content-editor-panel__inspector" data-editor-inspector hidden>
				<div class="content-editor-panel__inspector-head">
					<p class="content-editor-panel__label" data-editor-label></p>
					<p class="content-editor-panel__counter" data-editor-counter></p>
					<div class="content-editor-panel__inspector-actions">
						<button
							class="btn btn--secondary content-editor-panel__btn"
							type="button"
							data-editor-reset-default
						>
							Исходный текст
						</button>
						<button
							class="btn btn--secondary content-editor-panel__btn"
							type="button"
							data-editor-done
						>
							Готово
						</button>
					</div>
				</div>

				<div class="content-editor-panel__control" data-editor-control-wrap hidden>
					<label class="content-editor-panel__control-label" for="content-editor-control-input">
						Текст кнопки или ссылки
					</label>
					<input
						class="form__input content-editor-panel__control-input"
						id="content-editor-control-input"
						type="text"
						autocomplete="off"
						data-editor-control-input
						aria-describedby="content-editor-inspector-error"
					/>
				</div>

				<p
					class="content-editor-panel__error"
					id="content-editor-inspector-error"
					aria-live="polite"
					data-editor-inspector-error
					hidden
				></p>
			</div>

			<div class="content-editor-panel__bar">
				<div class="content-editor-panel__info">
					<p class="content-editor-panel__title">Редактирование текстов</p>
					<p class="content-editor-panel__status" aria-live="polite" data-editor-status>
						Нет изменений
					</p>
				</div>

				<div class="content-editor-panel__actions">
					<button
						class="btn btn--secondary content-editor-panel__btn"
						type="button"
						aria-pressed="true"
						data-editor-highlight-toggle
					>
						Подсветка
					</button>
					<button
						class="btn btn--secondary content-editor-panel__btn"
						type="button"
						disabled
						data-editor-cancel-all
					>
						Отменить все
					</button>
					<button
						class="btn btn--primary content-editor-panel__btn"
						type="button"
						disabled
						data-editor-save
					>
						Сохранить
					</button>
					<a class="btn btn--secondary content-editor-panel__btn" href="/admin" data-editor-exit>
						Выйти в админку
					</a>
				</div>
			</div>
		</aside>
