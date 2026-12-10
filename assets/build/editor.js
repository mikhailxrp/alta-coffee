'use strict';

const __modules = Object.create(null);

// Module: assets/js/modules/content-editor-save.js

__modules['modules/content-editor-save.js'] = (() => {
    const __exports = Object.create(null);
    async function saveContentChanges(url, csrfToken, changes) {
        const formData = new FormData();
        formData.append('csrf_token', csrfToken);

        for (const [key, value] of Object.entries(changes)) {
            formData.append(`blocks[${key}]`, value);
        }

        const response = await fetch(url, {
            method: 'POST',
            body: formData,
            headers: {
                Accept: 'application/json',
            },
            credentials: 'same-origin',
        });

        let payload = null;
        try {
            payload = await response.json();
        } catch {
            payload = null;
        }

        return {
            status: response.status,
            ok: response.ok,
            payload,
        };
    }
    __exports.saveContentChanges = saveContentChanges;
    return __exports;
})();

// Module: assets/js/modules/content-editor.js

__modules['modules/content-editor.js'] = (() => {
    const __exports = Object.create(null);
    const { saveContentChanges } = __modules['modules/content-editor-save.js'];

    function normalizeText(raw, isMultiline) {
        const unified = String(raw).replace(/\r\n?/g, '\n');
        const lines = unified
            .split('\n')
            .map((line) => line.replace(/[ \t\f\v]+/g, ' ').replace(/^[ \t\f\v]+|[ \t\f\v]+$/g, ''))
            .filter((line) => line !== '');

        if (!isMultiline) {
            return lines.join(' ');
        }

        return lines.join('\n');
    }

    function getCharCount(text) {
        return Array.from(text).length;
    }

    function readInitialText(element, isMultiline) {
        let raw = '';
        for (const node of element.childNodes) {
            if (node.nodeType === Node.TEXT_NODE) {
                raw += node.nodeValue || '';
            } else if (node.nodeType === Node.ELEMENT_NODE && node.tagName.toUpperCase() === 'BR') {
                raw += '\n';
            }
        }

        return normalizeText(raw, isMultiline);
    }

    function renderElementValue(element, value, isMultiline) {
        const preservedChildren = Array.from(element.children).filter(
            (child) => child.tagName.toUpperCase() !== 'BR'
        );

        element.textContent = '';

        const lines = isMultiline ? value.split('\n') : [value];
        lines.forEach((line, index) => {
            if (index > 0) {
                element.appendChild(document.createElement('br'));
            }
            element.appendChild(document.createTextNode(line));
        });

        if (preservedChildren.length > 0) {
            element.appendChild(document.createTextNode(' '));
            for (const child of preservedChildren) {
                element.appendChild(child);
            }
        }
    }

    function placeCaretAtEnd(element) {
        const selection = window.getSelection();
        if (!selection) {
            return;
        }

        const range = document.createRange();
        range.selectNodeContents(element);
        range.collapse(false);
        selection.removeAllRanges();
        selection.addRange(range);
    }

    function validateEntryValue(entry) {
        const length = getCharCount(entry.value);
        if (length === 0) {
            return 'Текст не может быть пустым';
        }
        if (length > entry.maxLength) {
            return `Не длиннее ${entry.maxLength} символов`;
        }
        if (!entry.multiline && entry.value.includes('\n')) {
            return 'Здесь нельзя переносить строку';
        }

        return '';
    }

    function initContentEditor() {
        const panel = document.querySelector('[data-content-editor-panel]');
        if (!panel) {
            return;
        }

        const saveUrl = panel.getAttribute('data-save-url') || '/admin/editor/content';
        const csrfInput = panel.querySelector('[data-editor-csrf]');
        const statusEl = panel.querySelector('[data-editor-status]');
        const highlightBtn = panel.querySelector('[data-editor-highlight-toggle]');
        const cancelAllBtn = panel.querySelector('[data-editor-cancel-all]');
        const saveBtn = panel.querySelector('[data-editor-save]');
        const inspector = panel.querySelector('[data-editor-inspector]');
        const labelEl = panel.querySelector('[data-editor-label]');
        const counterEl = panel.querySelector('[data-editor-counter]');
        const resetDefaultBtn = panel.querySelector('[data-editor-reset-default]');
        const doneBtn = panel.querySelector('[data-editor-done]');
        const controlWrap = panel.querySelector('[data-editor-control-wrap]');
        const controlInput = panel.querySelector('[data-editor-control-input]');
        const inspectorErrorEl = panel.querySelector('[data-editor-inspector-error]');

        const editableNodes = Array.from(document.querySelectorAll('[data-content-key]'));
        if (editableNodes.length === 0) {
            return;
        }

        const entries = new Map();
        const serverErrors = new Map();

        for (const element of editableNodes) {
            const key = element.getAttribute('data-content-key') || '';
            if (!key || entries.has(key)) {
                continue;
            }

            const kind = element.getAttribute('data-content-kind') === 'control' ? 'control' : 'text';
            const multiline = element.getAttribute('data-content-multiline') === 'true';
            const maxLength = Number.parseInt(element.getAttribute('data-content-max') || '120', 10) || 120;
            const label = element.getAttribute('data-content-label') || key;
            const defaultValue = normalizeText(element.getAttribute('data-content-default') || '', multiline);
            const initialValue = readInitialText(element, multiline);

            entries.set(key, {
                key,
                element,
                kind,
                multiline,
                maxLength,
                label,
                defaultValue,
                original: initialValue,
                value: initialValue,
            });
        }

        let activeKey = null;
        let sessionStartValue = '';
        let isSaving = false;
        let statusOverride = '';
        let statusType = 'default';

        function getChangedEntries() {
            const changed = [];
            for (const entry of entries.values()) {
                if (entry.value !== entry.original) {
                    changed.push(entry);
                }
            }
            return changed;
        }

        function hasInvalidEntries() {
            for (const entry of entries.values()) {
                if (entry.value !== entry.original && validateEntryValue(entry) !== '') {
                    return true;
                }
                if (entry.key === activeKey && validateEntryValue(entry) !== '') {
                    return true;
                }
            }
            return false;
        }

        function setStatus(message, type = 'default') {
            statusOverride = message;
            statusType = type;
            renderStatus();
        }

        function clearStatusOverride() {
            statusOverride = '';
            statusType = 'default';
            renderStatus();
        }

        function renderStatus() {
            if (!statusEl) {
                return;
            }

            statusEl.classList.remove('is-error', 'is-success');

            if (statusOverride !== '') {
                statusEl.textContent = statusOverride;
                if (statusType === 'error') {
                    statusEl.classList.add('is-error');
                } else if (statusType === 'success') {
                    statusEl.classList.add('is-success');
                }
                return;
            }

            const changedCount = getChangedEntries().length;
            if (changedCount > 0) {
                statusEl.textContent = `Несохранённых изменений: ${changedCount}`;
            } else {
                statusEl.textContent = 'Нет изменений';
            }
        }

        function updateElementClasses(entry) {
            const isChanged = entry.value !== entry.original;
            const clientError = isChanged || entry.key === activeKey ? validateEntryValue(entry) : '';
            const hasError = clientError !== '' || serverErrors.has(entry.key);

            entry.element.classList.toggle('is-changed', isChanged);
            entry.element.classList.toggle('is-invalid', hasError);
            entry.element.classList.toggle('is-editing', entry.key === activeKey);
        }

        function updateInspector(entry) {
            if (!inspector || !labelEl || !counterEl || !inspectorErrorEl) {
                return;
            }

            if (!entry) {
                inspector.hidden = true;
                if (controlWrap) {
                    controlWrap.hidden = true;
                }
                inspectorErrorEl.hidden = true;
                inspectorErrorEl.textContent = '';
                return;
            }

            const length = getCharCount(entry.value);
            const errorText = validateEntryValue(entry) || serverErrors.get(entry.key) || '';
            const isOverLimit = length === 0 || length > entry.maxLength;

            inspector.hidden = false;
            labelEl.textContent = entry.label;
            counterEl.textContent = `${length} / ${entry.maxLength}`;
            counterEl.classList.toggle('is-over-limit', isOverLimit);

            if (errorText !== '') {
                inspectorErrorEl.textContent = errorText;
                inspectorErrorEl.hidden = false;
            } else {
                inspectorErrorEl.textContent = '';
                inspectorErrorEl.hidden = true;
            }

            if (controlInput && entry.kind === 'control') {
                controlInput.setAttribute('aria-invalid', errorText !== '' ? 'true' : 'false');
            }
        }

        function updatePanelButtons() {
            const changedCount = getChangedEntries().length;
            const invalid = hasInvalidEntries();

            if (cancelAllBtn) {
                cancelAllBtn.disabled = isSaving || changedCount === 0;
            }

            if (saveBtn) {
                saveBtn.disabled = isSaving || changedCount === 0 || invalid;
                saveBtn.classList.toggle('is-loading', isSaving);
                saveBtn.setAttribute('aria-busy', isSaving ? 'true' : 'false');
            }
        }

        function syncTextEntryFromDom(entry) {
            const raw = entry.element.innerText;
            entry.value = normalizeText(raw, entry.multiline);
            serverErrors.delete(entry.key);
            clearStatusOverride();
            updateElementClasses(entry);
            updateInspector(entry);
            updatePanelButtons();
        }

        function finishEditing({ focusElement = false } = {}) {
            if (!activeKey) {
                return;
            }

            const entry = entries.get(activeKey);
            activeKey = null;

            if (!entry) {
                updateInspector(null);
                updatePanelButtons();
                return;
            }

            if (entry.kind === 'text') {
                if (entry.element.getAttribute('contenteditable') === 'plaintext-only') {
                    entry.value = normalizeText(entry.element.innerText, entry.multiline);
                    entry.element.removeAttribute('contenteditable');
                }
                renderElementValue(entry.element, entry.value, entry.multiline);
            } else if (entry.kind === 'control') {
                if (controlInput) {
                    entry.value = normalizeText(controlInput.value, false);
                }
                renderElementValue(entry.element, entry.value, false);
            }

            updateElementClasses(entry);
            updateInspector(null);
            updatePanelButtons();
            renderStatus();

            if (focusElement) {
                entry.element.focus();
            }
        }

        function cancelCurrentEdit() {
            if (!activeKey) {
                return;
            }

            const entry = entries.get(activeKey);
            activeKey = null;

            if (!entry) {
                updateInspector(null);
                updatePanelButtons();
                return;
            }

            entry.value = sessionStartValue;
            serverErrors.delete(entry.key);

            if (entry.kind === 'text') {
                entry.element.removeAttribute('contenteditable');
            }
            renderElementValue(entry.element, entry.value, entry.multiline);

            clearStatusOverride();
            updateElementClasses(entry);
            updateInspector(null);
            updatePanelButtons();
            entry.element.focus();
        }

        function startEditing(key) {
            const entry = entries.get(key);
            if (!entry || isSaving) {
                return;
            }

            if (activeKey && activeKey !== key) {
                finishEditing({ focusElement: false });
            }

            if (activeKey === key) {
                return;
            }

            activeKey = key;
            sessionStartValue = entry.value;

            updateElementClasses(entry);
            updateInspector(entry);
            updatePanelButtons();

            if (entry.kind === 'text') {
                if (controlWrap) {
                    controlWrap.hidden = true;
                }
                entry.element.setAttribute('contenteditable', 'plaintext-only');
                entry.element.focus();
                placeCaretAtEnd(entry.element);
            } else {
                if (controlWrap && controlInput) {
                    controlWrap.hidden = false;
                    controlInput.value = entry.value;
                    controlInput.focus();
                    controlInput.setSelectionRange(controlInput.value.length, controlInput.value.length);
                }
            }
        }

        function handleEditableInput(event) {
            const target = event.currentTarget;
            const key = target.getAttribute('data-content-key');
            const entry = key ? entries.get(key) : null;
            if (!entry || entry.kind !== 'text' || activeKey !== entry.key) {
                return;
            }

            syncTextEntryFromDom(entry);
        }

        function handleEditablePaste(event) {
            const target = event.currentTarget;
            const key = target.getAttribute('data-content-key');
            const entry = key ? entries.get(key) : null;
            if (!entry || entry.kind !== 'text' || activeKey !== entry.key) {
                return;
            }

            event.preventDefault();
            const clipboardText = event.clipboardData ? event.clipboardData.getData('text/plain') : '';
            const pasteText = entry.multiline
                ? clipboardText.replace(/\r\n?/g, '\n')
                : clipboardText.replace(/[\r\n]+/g, ' ').replace(/[ \t\f\v]+/g, ' ');

            const selection = window.getSelection();
            if (selection && selection.rangeCount > 0) {
                const range = selection.getRangeAt(0);
                range.deleteContents();
                const textNode = document.createTextNode(pasteText);
                range.insertNode(textNode);
                range.setStartAfter(textNode);
                range.collapse(true);
                selection.removeAllRanges();
                selection.addRange(range);
            }

            syncTextEntryFromDom(entry);
        }

        function handleEditableKeydown(event) {
            const target = event.currentTarget;
            const key = target.getAttribute('data-content-key');
            const entry = key ? entries.get(key) : null;
            if (!entry) {
                return;
            }

            if (activeKey !== entry.key) {
                if (event.key === 'Enter' || event.key === 'F2') {
                    event.preventDefault();
                    event.stopPropagation();
                    startEditing(entry.key);
                }
                return;
            }

            if (entry.kind !== 'text') {
                return;
            }

            if (event.key === 'Escape') {
                event.preventDefault();
                event.stopPropagation();
                cancelCurrentEdit();
                return;
            }

            if (event.key === 'Enter') {
                if (event.ctrlKey || event.metaKey || !entry.multiline) {
                    event.preventDefault();
                    event.stopPropagation();
                    finishEditing({ focusElement: true });
                }
            }
        }

        function handleEditableBlur(event) {
            const target = event.currentTarget;
            const key = target.getAttribute('data-content-key');
            const entry = key ? entries.get(key) : null;
            if (!entry || entry.kind !== 'text' || activeKey !== entry.key) {
                return;
            }

            if (event.relatedTarget instanceof Node && panel.contains(event.relatedTarget)) {
                return;
            }

            finishEditing({ focusElement: false });
        }

        for (const entry of entries.values()) {
            entry.element.addEventListener('input', handleEditableInput);
            entry.element.addEventListener('paste', handleEditablePaste);
            entry.element.addEventListener('keydown', handleEditableKeydown);
            entry.element.addEventListener('blur', handleEditableBlur);
        }

        if (controlInput) {
            controlInput.addEventListener('input', () => {
                if (!activeKey) {
                    return;
                }
                const entry = entries.get(activeKey);
                if (!entry || entry.kind !== 'control') {
                    return;
                }

                const previewText = controlInput.value.replace(/[\r\n]+/g, ' ');
                entry.value = normalizeText(previewText, false);
                renderElementValue(entry.element, previewText, false);
                serverErrors.delete(entry.key);
                clearStatusOverride();
                updateElementClasses(entry);
                updateInspector(entry);
                updatePanelButtons();
            });

            controlInput.addEventListener('keydown', (event) => {
                if (event.key === 'Enter') {
                    event.preventDefault();
                    finishEditing({ focusElement: true });
                } else if (event.key === 'Escape') {
                    event.preventDefault();
                    cancelCurrentEdit();
                }
            });
        }

        if (resetDefaultBtn) {
            resetDefaultBtn.addEventListener('mousedown', (event) => {
                event.preventDefault();
            });

            resetDefaultBtn.addEventListener('click', () => {
                if (!activeKey) {
                    return;
                }
                const entry = entries.get(activeKey);
                if (!entry) {
                    return;
                }

                entry.value = entry.defaultValue;
                serverErrors.delete(entry.key);
                renderElementValue(entry.element, entry.value, entry.multiline);

                if (entry.kind === 'control' && controlInput) {
                    controlInput.value = entry.value;
                    controlInput.focus();
                } else if (entry.kind === 'text' && entry.element.getAttribute('contenteditable') === 'plaintext-only') {
                    entry.element.focus();
                    placeCaretAtEnd(entry.element);
                }

                clearStatusOverride();
                updateElementClasses(entry);
                updateInspector(entry);
                updatePanelButtons();
            });
        }

        if (doneBtn) {
            doneBtn.addEventListener('mousedown', (event) => {
                event.preventDefault();
            });

            doneBtn.addEventListener('click', () => {
                finishEditing({ focusElement: true });
            });
        }

        if (highlightBtn) {
            highlightBtn.addEventListener('click', () => {
                const isActive = document.body.classList.toggle('is-content-highlight');
                highlightBtn.setAttribute('aria-pressed', isActive ? 'true' : 'false');
            });
        }

        if (cancelAllBtn) {
            cancelAllBtn.addEventListener('click', () => {
                if (activeKey) {
                    finishEditing({ focusElement: false });
                }

                serverErrors.clear();
                for (const entry of entries.values()) {
                    entry.value = entry.original;
                    renderElementValue(entry.element, entry.value, entry.multiline);
                    updateElementClasses(entry);
                }

                clearStatusOverride();
                updateInspector(null);
                updatePanelButtons();
            });
        }

        if (saveBtn) {
            saveBtn.addEventListener('click', async () => {
                if (isSaving) {
                    return;
                }

                if (activeKey) {
                    finishEditing({ focusElement: false });
                }

                const changed = getChangedEntries();
                if (changed.length === 0) {
                    return;
                }

                if (hasInvalidEntries()) {
                    const firstInvalid = changed.find((entry) => validateEntryValue(entry) !== '');
                    if (firstInvalid) {
                        setStatus(validateEntryValue(firstInvalid), 'error');
                    }
                    updatePanelButtons();
                    return;
                }

                const changes = {};
                for (const entry of changed) {
                    changes[entry.key] = entry.value;
                }

                const csrfToken = csrfInput instanceof HTMLInputElement ? csrfInput.value : '';

                isSaving = true;
                setStatus('Сохранение…', 'default');
                updatePanelButtons();

                try {
                    const result = await saveContentChanges(saveUrl, csrfToken, changes);

                    if (result.status === 200 && result.payload && result.payload.success) {
                        const returnedValues = result.payload.data && result.payload.data.values
                            ? result.payload.data.values
                            : {};

                        serverErrors.clear();

                        for (const entry of changed) {
                            const savedValue = Object.prototype.hasOwnProperty.call(returnedValues, entry.key)
                                ? String(returnedValues[entry.key])
                                : entry.value;
                            entry.original = savedValue;
                            entry.value = savedValue;
                            renderElementValue(entry.element, savedValue, entry.multiline);
                            updateElementClasses(entry);
                        }

                        setStatus('Сохранено', 'success');
                    } else if (result.status === 422 && result.payload && result.payload.errors) {
                        serverErrors.clear();
                        const errors = result.payload.errors;
                        let firstMessage = 'Проверь заполнение полей';

                        for (const [errorKey, message] of Object.entries(errors)) {
                            const text = String(message);
                            if (firstMessage === 'Проверь заполнение полей') {
                                firstMessage = text;
                            }
                            if (entries.has(errorKey)) {
                                serverErrors.set(errorKey, text);
                                updateElementClasses(entries.get(errorKey));
                            }
                        }

                        setStatus(firstMessage, 'error');
                    } else if (result.status === 401 || result.status === 419) {
                        setStatus('Сессия истекла. Скопируй правки и обнови страницу', 'error');
                    } else {
                        console.error('Content editor save failed:', result.status, result.payload);
                        setStatus('Не удалось сохранить. Попробуй ещё раз', 'error');
                    }
                } catch (error) {
                    console.error('Content editor network error:', error);
                    setStatus('Не удалось сохранить. Попробуй ещё раз', 'error');
                } finally {
                    isSaving = false;
                    updatePanelButtons();
                }
            });
        }

        document.addEventListener(
            'click',
            (event) => {
                const target = event.target;
                if (!(target instanceof Element)) {
                    return;
                }

                if (panel.contains(target)) {
                    return;
                }

                const editable = target.closest('[data-content-key]');
                if (editable) {
                    const key = editable.getAttribute('data-content-key');
                    const entry = key ? entries.get(key) : null;
                    if (!entry) {
                        return;
                    }

                    if (entry.kind === 'control' || editable.closest('a, button')) {
                        event.preventDefault();
                        event.stopPropagation();
                    }

                    if (activeKey !== entry.key) {
                        startEditing(entry.key);
                    }
                    return;
                }

                if (activeKey) {
                    finishEditing({ focusElement: false });
                }
            },
            true
        );

        document.addEventListener(
            'submit',
            (event) => {
                if (!(event.target instanceof HTMLFormElement)) {
                    return;
                }

                event.preventDefault();
                event.stopImmediatePropagation();
                setStatus('В режиме редактирования формы не отправляются', 'default');
            },
            true
        );

        window.addEventListener('beforeunload', (event) => {
            if (getChangedEntries().length > 0) {
                event.preventDefault();
                event.returnValue = '';
            }
        });

        updatePanelButtons();
        renderStatus();
    }
    __exports.initContentEditor = initContentEditor;
    return __exports;
})();

// Entry: assets/js/editor.js

(() => {
    const { initContentEditor } = __modules['modules/content-editor.js'];

    document.addEventListener('DOMContentLoaded', () => {
        initContentEditor();
    });
})();
