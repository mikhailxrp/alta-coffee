<!-- Модальное окно 1: Спросить бариста -->
		<dialog
			class="modal"
			id="question-modal"
			aria-labelledby="question-modal-title"
		>
			<div class="modal__box">
				<div class="modal__header">
					<h2 class="modal__title" id="question-modal-title">
						Спросить бариста
					</h2>
					<button
						class="btn btn--circle modal__close"
						type="button"
						aria-label="Закрыть окно"
						data-modal-close
					>
						<svg
							aria-hidden="true"
							focusable="false"
							width="18"
							height="18"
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
				<p class="modal__desc">
					Поможем выбрать сорт без кислинки, подскажем помол под твою кофеварку
					или уточним наличие мерча.
				</p>

				<form
					class="form"
					action="/forms/question"
					method="post"
					novalidate
					data-form
					data-form-kind="question"
				>
					<input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>" />
					<fieldset class="form__group">
						<legend class="sr-only">Данные для связи с бариста</legend>

						<div class="form__field">
							<label class="form__label" for="question-name">
								Как тебя зовут
							</label>
							<input
								class="form__input"
								type="text"
								id="question-name"
								name="name"
								autocomplete="name"
								placeholder="Например, Алексей"
								required
								aria-describedby="question-name-error"
							/>
							<p
								class="form__error"
								id="question-name-error"
								aria-live="polite"
							></p>
						</div>

						<div class="form__field">
							<label class="form__label" for="question-contact">
								Почта или Telegram
							</label>
							<input
								class="form__input"
								type="text"
								id="question-contact"
								name="contact"
								autocomplete="email"
								placeholder="name@example.ru или @username"
								required
								aria-describedby="question-contact-error"
							/>
							<p
								class="form__error"
								id="question-contact-error"
								aria-live="polite"
							></p>
						</div>

						<div class="form__field">
							<label class="form__label" for="question-message">
								Твой вопрос
							</label>
							<textarea
								class="form__textarea"
								id="question-message"
								name="message"
								rows="3"
								placeholder="Например: хочу зерно для турки, чтобы было мягко и без кислинки"
								required
								aria-describedby="question-message-error"
							></textarea>
							<p
								class="form__error"
								id="question-message-error"
								aria-live="polite"
							></p>
						</div>
					</fieldset>

					<button class="btn btn--primary form__submit" type="submit">
						Отправить вопрос
					</button>
				</form>
			</div>
		</dialog>

		<!-- Модальное окно 2: Отложить кофе, зерно или мерч -->
		<dialog class="modal" id="order-modal" aria-labelledby="order-modal-title">
			<div class="modal__box">
				<div class="modal__header">
					<h2 class="modal__title" id="order-modal-title">
						Отложить к визиту
					</h2>
					<button
						class="btn btn--circle modal__close"
						type="button"
						aria-label="Закрыть окно"
						data-modal-close
					>
						<svg
							aria-hidden="true"
							focusable="false"
							width="18"
							height="18"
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
				<p class="modal__desc" data-order-desc>
					Соберём заказ на <?= e($settings['address_street']) ?> — выбери удобное время получения.
				</p>

				<form
					class="form"
					action="/forms/order"
					method="post"
					novalidate
					data-form
					data-form-kind="order"
					data-order-pickup
					data-opens-at="<?= e($settings['opens_at']) ?>"
					data-closes-at="<?= e($settings['closes_at']) ?>"
					data-address="<?= e($settings['address_street']) ?>"
				>
					<input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>" />
					<input
						type="hidden"
						name="product_id"
						value=""
						data-order-product-id-input
					/>
					<input
						type="hidden"
						name="category"
						value="drinks"
						data-order-category-input
					/>

					<div class="form__field">
						<label class="form__label" for="order-item">
							Выбранная позиция
						</label>
						<input
							class="form__input"
							type="text"
							id="order-item"
							name="item"
							readonly
							data-order-item-input
						/>
					</div>

					<fieldset
						class="form__group form__group--compact pickup"
						aria-describedby="order-pickup-hint order-pickup-time-error"
					>
						<legend class="form__legend">Когда заберёшь</legend>

						<input
							type="hidden"
							id="order-pickup-time"
							name="pickup_time"
							required
							data-pickup-time
						/>

						<fieldset class="pickup__group" data-pickup-date-field>
							<legend class="pickup__legend">День</legend>
							<div
								class="pickup__options pickup__options--days"
								data-pickup-days
							></div>
						</fieldset>

						<fieldset class="pickup__group">
							<legend class="pickup__legend">Час</legend>
							<div
								class="pickup__options pickup__options--hours"
								data-pickup-hours
							></div>
						</fieldset>

						<fieldset class="pickup__group">
							<legend class="pickup__legend">Минуты</legend>
							<div
								class="pickup__options pickup__options--minutes"
								data-pickup-minutes
							></div>
						</fieldset>

						<p class="pickup__summary" aria-live="polite" data-pickup-summary></p>

						<p
							class="form__hint"
							id="order-pickup-hint"
							data-pickup-hint
						></p>
						<p
							class="form__error"
							id="order-pickup-time-error"
							aria-live="polite"
							data-pickup-error
						></p>
					</fieldset>

					<fieldset class="form__group">
						<legend class="sr-only">Пожелания и контакты</legend>

						<div class="form__field">
							<label class="form__label" for="order-note">
								Помол или пожелание (если нужно)
							</label>
							<input
								class="form__input"
								type="text"
								id="order-note"
								name="note"
								placeholder="Например: помол под турку / овсяное молоко"
							/>
						</div>

						<div class="form__field">
							<label class="form__label" for="order-name">Твоё имя</label>
							<input
								class="form__input"
								type="text"
								id="order-name"
								name="name"
								autocomplete="name"
								placeholder="Имя"
								required
								aria-describedby="order-name-error"
							/>
							<p
								class="form__error"
								id="order-name-error"
								aria-live="polite"
							></p>
						</div>

						<div class="form__field">
							<label class="form__label" for="order-phone">
								Телефон для подтверждения
							</label>
							<input
								class="form__input"
								type="tel"
								id="order-phone"
								name="phone"
								autocomplete="tel"
								placeholder="+7 (999) 000-00-00"
								required
								aria-describedby="order-phone-error"
							/>
							<p
								class="form__error"
								id="order-phone-error"
								aria-live="polite"
							></p>
						</div>
					</fieldset>

					<button class="btn btn--primary form__submit" type="submit">
						Подтвердить заявку
					</button>
				</form>
			</div>
		</dialog>
