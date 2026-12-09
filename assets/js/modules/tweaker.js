import { TWEAKER_GROUPS, CONTRAST_PAIRS } from './tweaker-config.js';
import { buildTweakerCss, sanitizeTweakerValues, getContrastRatio } from './tweaker-css.js';
import { notify } from './notify.js';

const STORAGE_KEYS = {
    enabled: 'tweaker:enabled',
    values: 'tweaker:v1:values',
    snapshots: 'tweaker:v1:snapshots',
    ui: 'tweaker:v1:ui',
};

const SVG_NS = 'http://www.w3.org/2000/svg';
const HEX_INPUT_PATTERN = /^#?[0-9a-f]{6}$/;
const SIMPLE_VERIFY_UNITS = new Set(['', 'rem', 'px', 'em', 'ms']);
const MAX_HISTORY = 50;
const MAX_SNAPSHOTS = 20;
const SAVE_DEBOUNCE_MS = 300;
const RESET_CONFIRM_MS = 3000;
const DEBUG_OUTLINES_CSS = 'body *:not(.tweaker, .tweaker *, .tweaker-toggle, .tweaker-toggle *) { outline: 1px dashed rgb(214 69 69 / 0.35); outline-offset: -1px; }';

let storageWarned = false;

function warnStorageOnce(error) {
    if (storageWarned) return;
    storageWarned = true;
    console.warn('Tweaker: localStorage unavailable', error);
}

function readStorage(key) {
    try {
        return window.localStorage.getItem(key);
    } catch (error) {
        warnStorageOnce(error);
        return null;
    }
}

function writeStorage(key, value) {
    try {
        if (value === null) {
            window.localStorage.removeItem(key);
        } else {
            window.localStorage.setItem(key, value);
        }
        return true;
    } catch (error) {
        warnStorageOnce(error);
        return false;
    }
}

function resolveEnabledState() {
    const params = new URLSearchParams(window.location.search);

    if (params.has('tweaker')) {
        const flag = params.get('tweaker');
        if (flag === '0') {
            writeStorage(STORAGE_KEYS.enabled, null);
            return false;
        }
        if (flag === '' || flag === '1') {
            writeStorage(STORAGE_KEYS.enabled, '1');
            return true;
        }
    }

    return readStorage(STORAGE_KEYS.enabled) === '1';
}

function verifyConfigDefaults() {
    const rootStyles = getComputedStyle(document.documentElement);

    TWEAKER_GROUPS.forEach((group) => {
        group.controls.forEach((control) => {
            const token = control.verifyToken || control.token;
            if (!token) return;

            if (control.type === 'color') {
                const actual = rootStyles.getPropertyValue(token).trim().toLowerCase();
                if (actual !== control.default.toLowerCase()) {
                    console.warn('Tweaker: default mismatch', token, {
                        expected: control.default,
                        actual,
                    });
                }
                return;
            }

            if (control.type === 'range' && SIMPLE_VERIFY_UNITS.has(control.unit || '')) {
                const actual = rootStyles.getPropertyValue(token).trim();
                const expected = `${Number(control.default.toFixed(3))}${control.unit || ''}`;
                if (actual !== expected) {
                    console.warn('Tweaker: default mismatch', token, {
                        expected,
                        actual,
                    });
                }
            }
        });
    });
}

function buildControlIndex() {
    const controls = new Map();
    const defaults = {};

    TWEAKER_GROUPS.forEach((group) => {
        group.controls.forEach((control) => {
            controls.set(control.id, control);
            defaults[control.id] = control.default;
        });
    });

    return { controls, defaults };
}

function loadStoredJson(key, fallback) {
    const raw = readStorage(key);
    if (!raw) return fallback;

    try {
        return JSON.parse(raw);
    } catch (error) {
        console.warn(`Tweaker: invalid JSON in "${key}"`, error);
        return fallback;
    }
}

function loadInitialUiState() {
    const defaultOpenGroups = {};
    TWEAKER_GROUPS.forEach((group) => {
        if (group.defaultOpen) {
            defaultOpenGroups[group.id] = true;
        }
    });

    const parsed = loadStoredJson(STORAGE_KEYS.ui, null);
    if (!parsed || typeof parsed !== 'object' || Array.isArray(parsed)) {
        return { isOpen: false, openGroups: defaultOpenGroups };
    }

    const openGroups = parsed.openGroups && typeof parsed.openGroups === 'object' && !Array.isArray(parsed.openGroups)
        ? { ...parsed.openGroups }
        : defaultOpenGroups;

    return {
        isOpen: Boolean(parsed.isOpen),
        openGroups,
    };
}

function loadSnapshots() {
    const parsed = loadStoredJson(STORAGE_KEYS.snapshots, []);
    if (!Array.isArray(parsed)) return [];

    return parsed
        .filter((item) => item && typeof item === 'object' && typeof item.name === 'string' && item.name.trim())
        .slice(0, MAX_SNAPSHOTS)
        .map((item) => ({
            name: item.name.trim().slice(0, 40),
            values: sanitizeTweakerValues(item.values),
        }));
}

function createSvgIcon(pathData, viewBox = '0 0 24 24', size = 16) {
    const svg = document.createElementNS(SVG_NS, 'svg');
    svg.setAttribute('aria-hidden', 'true');
    svg.setAttribute('focusable', 'false');
    svg.setAttribute('width', String(size));
    svg.setAttribute('height', String(size));
    svg.setAttribute('viewBox', viewBox);
    svg.setAttribute('fill', 'none');
    svg.setAttribute('stroke', 'currentColor');
    svg.setAttribute('stroke-width', '2');
    svg.setAttribute('stroke-linecap', 'round');
    svg.setAttribute('stroke-linejoin', 'round');

    const path = document.createElementNS(SVG_NS, 'path');
    path.setAttribute('d', pathData);
    svg.append(path);
    return svg;
}

function formatRangeOutput(control, value) {
    const rounded = Number(value.toFixed(4));
    return control.unit ? `${rounded} ${control.unit}` : String(rounded);
}

function formatExportTimestamp(date) {
    const pad = (num) => String(num).padStart(2, '0');
    return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())} ${pad(date.getHours())}:${pad(date.getMinutes())}`;
}

function buildExportCssDocument(values) {
    const cssBlock = buildTweakerCss(values);
    if (!cssBlock) return '';

    const stamp = formatExportTimestamp(new Date());
    return `/* Tweaker export — ${stamp}. Перенеси нужные строки в assets/css/base/vars.css */\n${cssBlock}\n`;
}

function downloadTextFile(filename, content, mimeType) {
    const blob = new Blob([content], { type: mimeType });
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    link.download = filename;
    document.body.append(link);
    link.click();
    link.remove();
    window.setTimeout(() => URL.revokeObjectURL(url), 0);
}

export function initTweaker() {
    if (!resolveEnabledState()) return;

    verifyConfigDefaults();

    const sheet = new CSSStyleSheet();
    const debugSheet = new CSSStyleSheet();
    document.adoptedStyleSheets = [...document.adoptedStyleSheets, sheet, debugSheet];

    const { controls, defaults } = buildControlIndex();
    const storedValues = loadStoredJson(STORAGE_KEYS.values, null);

    const state = {
        values: sanitizeTweakerValues(storedValues),
        ui: loadInitialUiState(),
        snapshots: loadSnapshots(),
        history: [],
        historyIndex: 0,
    };
    state.history = [{ ...state.values }];

    const refs = {
        controls: new Map(),
        contrastItems: [],
        snapshotList: null,
        snapshotInput: null,
        snapshotErrorEl: null,
        undoBtn: null,
        redoBtn: null,
        compareBtn: null,
        resetAllBtn: null,
        importInput: null,
    };

    let rafId = 0;
    let saveTimerId = 0;
    let resetConfirmTimerId = 0;
    let isResetConfirming = false;

    const toggleBtn = document.createElement('button');
    toggleBtn.className = 'tweaker-toggle';
    toggleBtn.type = 'button';
    toggleBtn.setAttribute('aria-expanded', String(state.ui.isOpen));
    toggleBtn.setAttribute('aria-controls', 'tweaker');
    toggleBtn.dataset.tweakerToggle = '';
    toggleBtn.textContent = 'Твикер';

    const panel = document.createElement('aside');
    panel.className = 'tweaker';
    panel.id = 'tweaker';
    panel.setAttribute('aria-labelledby', 'tweaker-title');
    panel.hidden = !state.ui.isOpen;

    const header = document.createElement('header');
    header.className = 'tweaker__header';

    const title = document.createElement('h2');
    title.className = 'tweaker__title';
    title.id = 'tweaker-title';
    title.tabIndex = -1;
    title.textContent = 'Твикер дизайна';

    const closeBtn = document.createElement('button');
    closeBtn.className = 'tweaker__close';
    closeBtn.type = 'button';
    closeBtn.setAttribute('aria-label', 'Закрыть твикер');
    closeBtn.append(createSvgIcon('M18 6 6 18M6 6l12 12', '0 0 24 24', 16));

    header.append(title, closeBtn);

    const toolbar = createToolbar();
    const form = createForm();

    panel.append(header, toolbar, form);
    document.body.append(toggleBtn, panel);

    applyAll();

    function createToolbar() {
        const bar = document.createElement('div');
        bar.className = 'tweaker__toolbar';

        const compareBtn = createActionButton('Сравнить с исходным');
        compareBtn.setAttribute('aria-pressed', 'false');
        refs.compareBtn = compareBtn;

        const resetAllBtn = createActionButton('Сбросить всё');
        refs.resetAllBtn = resetAllBtn;

        const undoBtn = createActionButton('Отменить');
        refs.undoBtn = undoBtn;

        const redoBtn = createActionButton('Повторить');
        refs.redoBtn = redoBtn;

        const copyCssBtn = createActionButton('Копировать CSS');
        const downloadCssBtn = createActionButton('Скачать CSS');
        const exportJsonBtn = createActionButton('Экспорт JSON');
        const importJsonBtn = createActionButton('Импорт JSON');

        const importInput = document.createElement('input');
        importInput.type = 'file';
        importInput.accept = 'application/json';
        importInput.hidden = true;
        refs.importInput = importInput;

        compareBtn.addEventListener('pointerdown', (event) => {
            if (event.button !== 0) return;
            setCompareMode(true);
        });
        compareBtn.addEventListener('pointerup', () => setCompareMode(false));
        compareBtn.addEventListener('pointerleave', () => setCompareMode(false));
        compareBtn.addEventListener('pointercancel', () => setCompareMode(false));
        compareBtn.addEventListener('blur', () => setCompareMode(false));
        compareBtn.addEventListener('keydown', (event) => {
            if (event.key === ' ' || event.key === 'Enter') {
                event.preventDefault();
                setCompareMode(true);
            }
        });
        compareBtn.addEventListener('keyup', (event) => {
            if (event.key === ' ' || event.key === 'Enter') {
                setCompareMode(false);
            }
        });

        resetAllBtn.addEventListener('click', handleResetAllClick);
        undoBtn.addEventListener('click', undo);
        redoBtn.addEventListener('click', redo);
        copyCssBtn.addEventListener('click', handleCopyCss);
        downloadCssBtn.addEventListener('click', handleDownloadCss);
        exportJsonBtn.addEventListener('click', handleExportJson);
        importJsonBtn.addEventListener('click', () => importInput.click());
        importInput.addEventListener('change', handleImportFile);

        bar.append(
            compareBtn,
            resetAllBtn,
            undoBtn,
            redoBtn,
            copyCssBtn,
            downloadCssBtn,
            exportJsonBtn,
            importJsonBtn,
            importInput
        );

        return bar;
    }

    function createActionButton(label) {
        const button = document.createElement('button');
        button.className = 'tweaker__action';
        button.type = 'button';
        button.textContent = label;
        return button;
    }

    function createForm() {
        const formEl = document.createElement('form');
        formEl.className = 'tweaker__form';
        formEl.dataset.tweakerForm = '';
        formEl.noValidate = true;

        TWEAKER_GROUPS.forEach((group) => {
            const { details, body } = createGroupDetails(group.id, group.title, Boolean(state.ui.openGroups[group.id]));
            const hintId = group.hint ? `tweaker-group-${group.id}-hint` : '';

            group.controls.forEach((control) => {
                body.append(createControlElement(control));
                if (hintId && (control.id === 'font-family-base' || control.id === 'font-family-heading')) {
                    const entry = refs.controls.get(control.id);
                    entry?.input.setAttribute('aria-describedby', hintId);
                }
            });

            if (group.hint) {
                const hint = document.createElement('p');
                hint.className = 'tweaker__hint';
                hint.id = hintId;
                hint.textContent = group.hint;
                body.append(hint);
            }

            formEl.append(details);
        });

        formEl.append(createContrastGroup(), createSnapshotsGroup());

        formEl.addEventListener('submit', (event) => event.preventDefault());
        formEl.addEventListener('input', handleFormInput);
        formEl.addEventListener('change', handleFormChange);
        formEl.addEventListener('click', handleFormClick);
        formEl.addEventListener('toggle', handleGroupToggle, true);

        return formEl;
    }

    function createGroupDetails(id, label, isOpen) {
        const details = document.createElement('details');
        details.className = 'tweaker__group';
        details.dataset.tweakerGroup = id;
        details.open = isOpen;

        const summary = document.createElement('summary');
        summary.className = 'tweaker__group-title';
        summary.textContent = label;

        const body = document.createElement('div');
        body.className = 'tweaker__group-body';

        details.append(summary, body);
        return { details, body };
    }

    function createResetButton(control) {
        const resetBtn = document.createElement('button');
        resetBtn.className = 'tweaker__reset';
        resetBtn.type = 'button';
        resetBtn.dataset.tweakerReset = control.id;
        resetBtn.setAttribute('aria-label', `Сбросить: ${control.label}`);
        resetBtn.hidden = true;
        resetBtn.append(
            createSvgIcon('M3 12a9 9 0 1 0 3-6.7L3 8M3 3v5h5', '0 0 24 24', 14)
        );
        return resetBtn;
    }

    function createControlElement(control) {
        const wrapper = document.createElement('div');
        wrapper.className = 'tweaker__control';
        if (control.type === 'toggle') {
            wrapper.classList.add('tweaker__control--toggle');
        }

        const inputId = `tweaker-${control.id}`;
        const resetBtn = createResetButton(control);

        if (control.type === 'toggle') {
            const row = document.createElement('div');
            row.className = 'tweaker__toggle-row';

            const labelWrap = document.createElement('div');
            labelWrap.className = 'tweaker__toggle-label-wrap';

            const checkbox = document.createElement('input');
            checkbox.className = 'tweaker__checkbox';
            checkbox.type = 'checkbox';
            checkbox.id = inputId;
            checkbox.dataset.tweakerControl = control.id;

            const label = document.createElement('label');
            label.className = 'tweaker__label';
            label.htmlFor = inputId;
            label.textContent = control.label;

            labelWrap.append(checkbox, label);
            row.append(labelWrap, resetBtn);
            wrapper.append(row);

            refs.controls.set(control.id, { control, input: checkbox, resetBtn });
            return wrapper;
        }

        const head = document.createElement('div');
        head.className = 'tweaker__control-head';

        const label = document.createElement('label');
        label.className = 'tweaker__label';
        label.htmlFor = inputId;
        label.textContent = control.label;

        const meta = document.createElement('div');
        meta.className = 'tweaker__control-meta';

        let output = null;
        if (control.type === 'range') {
            output = document.createElement('output');
            output.className = 'tweaker__output';
            output.htmlFor = inputId;
            meta.append(output);
        }

        meta.append(resetBtn);
        head.append(label, meta);
        wrapper.append(head);

        if (control.type === 'range') {
            const range = document.createElement('input');
            range.className = 'tweaker__range';
            range.type = 'range';
            range.id = inputId;
            range.min = String(control.min);
            range.max = String(control.max);
            range.step = String(control.step);
            range.dataset.tweakerControl = control.id;

            wrapper.append(range);
            refs.controls.set(control.id, { control, input: range, output, resetBtn });
            return wrapper;
        }

        if (control.type === 'color') {
            const colorWrap = document.createElement('div');
            colorWrap.className = 'tweaker__color-wrap';

            const colorInput = document.createElement('input');
            colorInput.className = 'tweaker__color';
            colorInput.type = 'color';
            colorInput.id = inputId;
            colorInput.dataset.tweakerControl = control.id;

            const hexId = `${inputId}-hex`;
            const errorId = `${inputId}-error`;

            const hexLabel = document.createElement('label');
            hexLabel.className = 'sr-only';
            hexLabel.htmlFor = hexId;
            hexLabel.textContent = `${control.label} (HEX)`;

            const hexInput = document.createElement('input');
            hexInput.className = 'tweaker__hex';
            hexInput.type = 'text';
            hexInput.id = hexId;
            hexInput.maxLength = 7;
            hexInput.autocomplete = 'off';
            hexInput.spellcheck = false;
            hexInput.dataset.tweakerHex = control.id;
            hexInput.setAttribute('aria-describedby', errorId);

            const errorEl = document.createElement('p');
            errorEl.className = 'tweaker__error';
            errorEl.id = errorId;
            errorEl.setAttribute('aria-live', 'polite');

            colorWrap.append(colorInput, hexLabel, hexInput);
            wrapper.append(colorWrap, errorEl);
            refs.controls.set(control.id, {
                control,
                input: colorInput,
                hexInput,
                errorEl,
                resetBtn,
            });
            return wrapper;
        }

        if (control.type === 'select') {
            const select = document.createElement('select');
            select.className = 'tweaker__select';
            select.id = inputId;
            select.dataset.tweakerControl = control.id;

            control.options.forEach((option) => {
                const optionEl = document.createElement('option');
                optionEl.value = option.value;
                optionEl.textContent = option.label;
                select.append(optionEl);
            });

            wrapper.append(select);
            refs.controls.set(control.id, { control, input: select, resetBtn });
            return wrapper;
        }

        if (control.type === 'text') {
            const errorId = `${inputId}-error`;

            const textInput = document.createElement('input');
            textInput.className = 'tweaker__text';
            textInput.type = 'text';
            textInput.id = inputId;
            textInput.maxLength = control.maxLength || 40;
            textInput.placeholder = control.placeholder || '';
            textInput.autocomplete = 'off';
            textInput.dataset.tweakerControl = control.id;
            textInput.setAttribute('aria-describedby', errorId);

            const errorEl = document.createElement('p');
            errorEl.className = 'tweaker__error';
            errorEl.id = errorId;
            errorEl.setAttribute('aria-live', 'polite');

            wrapper.append(textInput, errorEl);
            refs.controls.set(control.id, { control, input: textInput, errorEl, resetBtn });
            return wrapper;
        }

        return wrapper;
    }

    function createContrastGroup() {
        const { details, body } = createGroupDetails('contrast', 'Контраст', Boolean(state.ui.openGroups.contrast));

        const list = document.createElement('ul');
        list.className = 'tweaker__contrast';

        CONTRAST_PAIRS.forEach((pair) => {
            const item = document.createElement('li');
            item.className = 'tweaker__contrast-item';

            const name = document.createElement('span');
            name.className = 'tweaker__contrast-name';
            name.textContent = pair.label;

            const value = document.createElement('span');
            value.className = 'tweaker__contrast-value';

            item.append(name, value);
            list.append(item);
            refs.contrastItems.push({ pair, item, value });
        });

        body.append(list);
        return details;
    }

    function createSnapshotsGroup() {
        const { details, body } = createGroupDetails('snapshots', 'Варианты', Boolean(state.ui.openGroups.snapshots));

        const saveWrap = document.createElement('div');
        saveWrap.className = 'tweaker__snapshot-save';

        const label = document.createElement('label');
        label.className = 'tweaker__label';
        label.htmlFor = 'tweaker-snapshot-name';
        label.textContent = 'Название варианта';

        const row = document.createElement('div');
        row.className = 'tweaker__snapshot-row';

        const input = document.createElement('input');
        input.className = 'tweaker__text';
        input.type = 'text';
        input.id = 'tweaker-snapshot-name';
        input.maxLength = 40;
        input.placeholder = 'Например, Тёплый эспрессо';
        input.autocomplete = 'off';
        input.setAttribute('aria-describedby', 'tweaker-snapshot-name-error');
        refs.snapshotInput = input;

        const errorEl = document.createElement('p');
        errorEl.className = 'tweaker__error';
        errorEl.id = 'tweaker-snapshot-name-error';
        errorEl.setAttribute('aria-live', 'polite');
        refs.snapshotErrorEl = errorEl;

        input.addEventListener('input', () => {
            clearFieldError(input, errorEl);
        });

        const saveBtn = document.createElement('button');
        saveBtn.className = 'tweaker__snapshot-btn';
        saveBtn.type = 'button';
        saveBtn.textContent = 'Сохранить';
        saveBtn.addEventListener('click', handleSaveSnapshot);

        row.append(input, saveBtn);
        saveWrap.append(label, row, errorEl);

        const list = document.createElement('ul');
        list.className = 'tweaker__snapshots';
        refs.snapshotList = list;

        const hint = document.createElement('p');
        hint.className = 'tweaker__hint';
        hint.textContent = 'Сохранено: до 20 вариантов в локальном хранилище браузера.';

        body.append(saveWrap, list, hint);
        return details;
    }

    toggleBtn.addEventListener('click', () => {
        setPanelOpen(panel.hidden);
    });

    closeBtn.addEventListener('click', () => {
        setPanelOpen(false, { restoreFocus: true });
    });

    panel.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            event.preventDefault();
            setPanelOpen(false, { restoreFocus: true });
            return;
        }

        if ((event.ctrlKey || event.metaKey) && event.code === 'KeyZ') {
            const target = event.target;
            if (isTextEditingElement(target)) return;

            event.preventDefault();
            if (event.shiftKey) {
                redo();
            } else {
                undo();
            }
        }
    });

    function isTextEditingElement(target) {
        if (target instanceof HTMLTextAreaElement) return true;
        if (!(target instanceof HTMLInputElement)) return false;
        return target.type === 'text' || target.type === 'search' || target.type === 'url';
    }

    function setPanelOpen(isOpen, options = {}) {
        panel.hidden = !isOpen;
        toggleBtn.setAttribute('aria-expanded', String(isOpen));
        state.ui.isOpen = isOpen;
        saveUiState();

        if (isOpen) {
            title.focus();
        } else if (options.restoreFocus) {
            toggleBtn.focus();
        }
    }

    function handleGroupToggle(event) {
        const details = event.target;
        if (!(details instanceof HTMLDetailsElement)) return;
        const groupId = details.dataset.tweakerGroup;
        if (!groupId) return;

        state.ui.openGroups[groupId] = details.open;
        saveUiState();
    }

    function handleFormInput(event) {
        const target = event.target;
        if (!(target instanceof HTMLElement)) return;

        const hexControlId = target.dataset.tweakerHex;
        if (hexControlId && target instanceof HTMLInputElement) {
            handleHexInput(hexControlId, target);
            return;
        }

        const controlId = target.dataset.tweakerControl;
        if (!controlId) return;
        const entry = refs.controls.get(controlId);
        if (!entry) return;

        const { control } = entry;

        if (control.type === 'color' && target instanceof HTMLInputElement) {
            state.values[control.id] = target.value.toLowerCase();
            if (entry.hexInput) {
                entry.hexInput.value = state.values[control.id];
                clearFieldError(entry.hexInput, entry.errorEl);
            }
        } else if (control.type === 'range' && target instanceof HTMLInputElement) {
            const numeric = Number(target.value);
            if (!Number.isFinite(numeric)) return;
            state.values[control.id] = numeric;
            enforceClampPair(control);
        } else if (control.type === 'select' && target instanceof HTMLSelectElement) {
            state.values[control.id] = target.value;
        } else if (control.type === 'toggle' && target instanceof HTMLInputElement) {
            state.values[control.id] = target.checked;
        } else if (control.type === 'text' && target instanceof HTMLInputElement) {
            if (!validateTextControl(control, target, entry.errorEl)) {
                return;
            }
            state.values[control.id] = target.value;
        }

        scheduleRender();
        scheduleSaveValues();
    }

    function handleFormChange(event) {
        const target = event.target;
        if (!(target instanceof HTMLElement)) return;

        const hexControlId = target.dataset.tweakerHex;
        if (hexControlId && target instanceof HTMLInputElement) {
            const entry = refs.controls.get(hexControlId);
            if (entry && target.getAttribute('aria-invalid') !== 'true') {
                target.value = state.values[hexControlId];
            }
        }

        if (target.dataset.tweakerControl || hexControlId) {
            pushHistory();
            saveValuesNow();
        }
    }

    function handleFormClick(event) {
        const target = event.target;
        if (!(target instanceof Element)) return;

        const resetBtn = target.closest('[data-tweaker-reset]');
        if (!resetBtn) return;

        const controlId = resetBtn.getAttribute('data-tweaker-reset');
        if (!controlId || !controls.has(controlId)) return;

        resetSingleControl(controlId);
    }

    function handleHexInput(controlId, hexInput) {
        const entry = refs.controls.get(controlId);
        if (!entry) return;

        const normalized = hexInput.value.trim().toLowerCase();
        if (!HEX_INPUT_PATTERN.test(normalized)) {
            showFieldError(hexInput, entry.errorEl, 'Введи 6 символов HEX, например #1b1b1d');
            return;
        }

        const formatted = normalized.startsWith('#') ? normalized : `#${normalized}`;
        clearFieldError(hexInput, entry.errorEl);
        state.values[controlId] = formatted;
        entry.input.value = formatted;

        scheduleRender();
        scheduleSaveValues();
    }

    function validateTextControl(control, input, errorEl) {
        const value = input.value;
        if (control.pattern) {
            const regex = new RegExp(control.pattern, 'u');
            if (!regex.test(value)) {
                showFieldError(input, errorEl, 'Только буквы, цифры, пробел и дефис (до 40 символов).');
                return false;
            }
        }
        clearFieldError(input, errorEl);
        return true;
    }

    function enforceClampPair(changedControl) {
        if (!changedControl.clampPair) return;
        const { role, partner } = changedControl.clampPair;

        if (role === 'min' && state.values[changedControl.id] > state.values[partner]) {
            state.values[partner] = state.values[changedControl.id];
            syncControlDom(partner);
        } else if (role === 'max' && state.values[changedControl.id] < state.values[partner]) {
            state.values[partner] = state.values[changedControl.id];
            syncControlDom(partner);
        }
    }

    function resetSingleControl(controlId) {
        const entry = refs.controls.get(controlId);
        if (!entry) return;

        state.values[controlId] = defaults[controlId];
        enforceClampPair(entry.control);

        if (entry.hexInput) {
            clearFieldError(entry.hexInput, entry.errorEl);
        } else if (entry.errorEl) {
            clearFieldError(entry.input, entry.errorEl);
        }

        applyAll();
        pushHistory();
        saveValuesNow();
    }

    function handleResetAllClick() {
        if (!isResetConfirming) {
            isResetConfirming = true;
            refs.resetAllBtn.textContent = 'Точно сбросить?';
            refs.resetAllBtn.classList.add('is-confirming');

            window.clearTimeout(resetConfirmTimerId);
            resetConfirmTimerId = window.setTimeout(cancelResetConfirm, RESET_CONFIRM_MS);
            return;
        }

        cancelResetConfirm();
        state.values = { ...defaults };
        clearAllFieldErrors();
        applyAll();
        pushHistory();
        saveValuesNow();
        notify('Настройки сброшены', 'info');
    }

    function cancelResetConfirm() {
        isResetConfirming = false;
        window.clearTimeout(resetConfirmTimerId);
        if (refs.resetAllBtn) {
            refs.resetAllBtn.textContent = 'Сбросить всё';
            refs.resetAllBtn.classList.remove('is-confirming');
        }
    }

    function setCompareMode(active) {
        sheet.disabled = active;
        refs.compareBtn.setAttribute('aria-pressed', String(active));
        refs.compareBtn.classList.toggle('is-active', active);
    }

    async function handleCopyCss() {
        const cssDoc = buildExportCssDocument(state.values);
        if (!cssDoc) {
            notify('Изменений нет — экспортировать нечего', 'info');
            return;
        }

        try {
            await navigator.clipboard.writeText(cssDoc);
            notify('CSS скопирован в буфер обмена', 'success');
        } catch (error) {
            console.error('Tweaker: failed to copy CSS', error);
            notify('Не удалось скопировать CSS. Используй кнопку «Скачать CSS».', 'error');
        }
    }

    function handleDownloadCss() {
        const cssDoc = buildExportCssDocument(state.values);
        if (!cssDoc) {
            notify('Изменений нет — экспортировать нечего', 'info');
            return;
        }

        downloadTextFile('tweaker-tokens.css', cssDoc, 'text/css;charset=utf-8');
        notify('Файл tweaker-tokens.css скачан', 'success');
    }

    function handleExportJson() {
        const payload = JSON.stringify({
            version: 1,
            values: state.values,
        }, null, 2);

        downloadTextFile('tweaker-preset.json', `${payload}\n`, 'application/json;charset=utf-8');
        notify('Настройки экспортированы в JSON', 'success');
    }

    async function handleImportFile(event) {
        const input = event.currentTarget;
        if (!(input instanceof HTMLInputElement) || !input.files?.length) return;

        const file = input.files[0];
        input.value = '';

        try {
            const text = await file.text();
            const parsed = JSON.parse(text);
            const rawValues = parsed && typeof parsed === 'object' && !Array.isArray(parsed) && parsed.values
                ? parsed.values
                : parsed;

            if (!rawValues || typeof rawValues !== 'object' || Array.isArray(rawValues)) {
                throw new Error('Invalid JSON structure');
            }

            state.values = sanitizeTweakerValues(rawValues);
            clearAllFieldErrors();
            applyAll();
            pushHistory();
            saveValuesNow();
            notify('Настройки импортированы', 'success');
        } catch (error) {
            console.error('Tweaker: failed to import JSON', error);
            notify('Не удалось прочитать JSON-файл настроек', 'error');
        }
    }

    function handleSaveSnapshot() {
        const name = refs.snapshotInput.value.trim();
        if (!name) {
            showFieldError(refs.snapshotInput, refs.snapshotErrorEl, 'Введи название варианта');
            refs.snapshotInput.focus();
            return;
        }
        clearFieldError(refs.snapshotInput, refs.snapshotErrorEl);

        const existingIndex = state.snapshots.findIndex((item) => item.name === name);
        const snapshot = {
            name: name.slice(0, 40),
            values: { ...state.values },
        };

        if (existingIndex >= 0) {
            state.snapshots.splice(existingIndex, 1, snapshot);
        } else {
            if (state.snapshots.length >= MAX_SNAPSHOTS) {
                notify('Достигнут лимит в 20 вариантов — удали один из списка', 'info');
                return;
            }
            state.snapshots.unshift(snapshot);
        }

        refs.snapshotInput.value = '';
        saveSnapshots();
        renderSnapshots();
        notify(`Вариант «${snapshot.name}» сохранён`, 'success');
    }

    function applySnapshot(index) {
        const snapshot = state.snapshots[index];
        if (!snapshot) return;

        state.values = sanitizeTweakerValues(snapshot.values);
        clearAllFieldErrors();
        applyAll();
        pushHistory();
        saveValuesNow();
        notify(`Применён вариант «${snapshot.name}»`, 'info');
    }

    function deleteSnapshot(index) {
        const snapshot = state.snapshots[index];
        if (!snapshot) return;

        state.snapshots.splice(index, 1);
        saveSnapshots();
        renderSnapshots();
        notify(`Вариант «${snapshot.name}» удалён`, 'info');
    }

    function pushHistory() {
        const serialized = JSON.stringify(state.values);
        const currentSerialized = JSON.stringify(state.history[state.historyIndex]);
        if (serialized === currentSerialized) return;

        const nextHistory = state.history.slice(0, state.historyIndex + 1);
        nextHistory.push({ ...state.values });
        if (nextHistory.length > MAX_HISTORY) {
            nextHistory.shift();
        }
        state.history = nextHistory;
        state.historyIndex = state.history.length - 1;
        updateHistoryButtons();
    }

    function undo() {
        if (state.historyIndex <= 0) return;
        state.historyIndex -= 1;
        state.values = { ...state.history[state.historyIndex] };
        clearAllFieldErrors();
        applyAll();
        saveValuesNow();
    }

    function redo() {
        if (state.historyIndex >= state.history.length - 1) return;
        state.historyIndex += 1;
        state.values = { ...state.history[state.historyIndex] };
        clearAllFieldErrors();
        applyAll();
        saveValuesNow();
    }

    function scheduleRender() {
        if (rafId) return;
        rafId = window.requestAnimationFrame(() => {
            rafId = 0;
            renderStylesAndUi();
        });
    }

    function scheduleSaveValues() {
        window.clearTimeout(saveTimerId);
        saveTimerId = window.setTimeout(saveValuesNow, SAVE_DEBOUNCE_MS);
    }

    function saveValuesNow() {
        window.clearTimeout(saveTimerId);
        writeStorage(STORAGE_KEYS.values, JSON.stringify(state.values));
    }

    function saveSnapshots() {
        writeStorage(STORAGE_KEYS.snapshots, JSON.stringify(state.snapshots));
    }

    function saveUiState() {
        writeStorage(STORAGE_KEYS.ui, JSON.stringify(state.ui));
    }

    function applyAll() {
        syncAllControlsDom();
        renderStylesAndUi();
        renderSnapshots();
        updateHistoryButtons();
    }

    function renderStylesAndUi() {
        const css = buildTweakerCss(state.values);
        sheet.replaceSync(css);
        debugSheet.replaceSync(state.values['debug-outlines'] ? DEBUG_OUTLINES_CSS : '');

        updateControlsUiState();
        updateContrastUi();
        updateHistoryButtons();
    }

    function syncAllControlsDom() {
        refs.controls.forEach((_, controlId) => syncControlDom(controlId));
    }

    function syncControlDom(controlId) {
        const entry = refs.controls.get(controlId);
        if (!entry) return;

        const { control, input, hexInput, output } = entry;
        const value = state.values[controlId];

        if (control.type === 'toggle') {
            input.checked = Boolean(value);
        } else if (control.type === 'color') {
            input.value = value;
            if (hexInput) {
                hexInput.value = value;
            }
        } else {
            input.value = String(value);
        }

        if (output) {
            output.textContent = formatRangeOutput(control, value);
        }
    }

    function updateControlsUiState() {
        refs.controls.forEach((entry, controlId) => {
            const { control, input, hexInput, output, resetBtn } = entry;
            const value = state.values[controlId];
            const isDisabled = Boolean(control.disabledWhen && state.values[control.disabledWhen]);

            input.disabled = isDisabled;
            if (hexInput) {
                hexInput.disabled = isDisabled;
            }
            if (output) {
                output.textContent = formatRangeOutput(control, value);
            }

            resetBtn.hidden = value === defaults[controlId];
            resetBtn.disabled = isDisabled;
        });
    }

    function updateContrastUi() {
        refs.contrastItems.forEach(({ pair, item, value }) => {
            const fg = state.values[pair.fg];
            const bg = state.values[pair.bg];
            const ratio = getContrastRatio(fg, bg);
            const pass = ratio >= 4.5;

            value.textContent = `${ratio.toFixed(2)} : 1 — ${pass ? 'AA' : 'ниже AA'}`;
            item.classList.toggle('is-fail', !pass);
        });
    }

    function renderSnapshots() {
        const list = refs.snapshotList;
        if (!list) return;

        list.replaceChildren();

        if (state.snapshots.length === 0) {
            const empty = document.createElement('li');
            empty.className = 'tweaker__hint';
            empty.textContent = 'Сохранённых вариантов пока нет.';
            list.append(empty);
            return;
        }

        state.snapshots.forEach((snapshot, index) => {
            const item = document.createElement('li');
            item.className = 'tweaker__snapshot-item';

            const label = document.createElement('span');
            label.className = 'tweaker__snapshot-label';
            label.textContent = snapshot.name;

            const actions = document.createElement('div');
            actions.className = 'tweaker__snapshot-actions';

            const applyBtn = document.createElement('button');
            applyBtn.className = 'tweaker__snapshot-btn';
            applyBtn.type = 'button';
            applyBtn.textContent = 'Применить';
            applyBtn.setAttribute('aria-label', `Применить вариант: ${snapshot.name}`);
            applyBtn.addEventListener('click', () => applySnapshot(index));

            const deleteBtn = document.createElement('button');
            deleteBtn.className = 'tweaker__snapshot-btn tweaker__snapshot-btn--danger';
            deleteBtn.type = 'button';
            deleteBtn.textContent = 'Удалить';
            deleteBtn.setAttribute('aria-label', `Удалить вариант: ${snapshot.name}`);
            deleteBtn.addEventListener('click', () => deleteSnapshot(index));

            actions.append(applyBtn, deleteBtn);
            item.append(label, actions);
            list.append(item);
        });
    }

    function updateHistoryButtons() {
        if (refs.undoBtn) {
            refs.undoBtn.disabled = state.historyIndex <= 0;
        }
        if (refs.redoBtn) {
            refs.redoBtn.disabled = state.historyIndex >= state.history.length - 1;
        }
    }

    function showFieldError(input, errorEl, message) {
        input.setAttribute('aria-invalid', 'true');
        if (errorEl) {
            errorEl.textContent = message;
        }
    }

    function clearFieldError(input, errorEl) {
        input.removeAttribute('aria-invalid');
        if (errorEl) {
            errorEl.textContent = '';
        }
    }

    function clearAllFieldErrors() {
        refs.controls.forEach((entry) => {
            if (entry.hexInput) {
                clearFieldError(entry.hexInput, entry.errorEl);
            } else if (entry.errorEl) {
                clearFieldError(entry.input, entry.errorEl);
            }
        });
    }
}
