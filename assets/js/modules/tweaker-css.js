import { TWEAKER_GROUPS } from './tweaker-config.js';

const HEX_COLOR_PATTERN = /^#[0-9a-f]{6}$/;

function roundCssNumber(value) {
    return Number(value.toFixed(3));
}

function getControlMap() {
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

function snapToStep(value, min, max, step) {
    const clamped = Math.min(max, Math.max(min, value));
    if (!step || step <= 0) return clamped;

    const steps = Math.round((clamped - min) / step);
    const snapped = min + steps * step;
    const bounded = Math.min(max, Math.max(min, snapped));
    return Number(bounded.toFixed(4));
}

function sanitizeControlValue(control, rawValue) {
    if (control.type === 'color') {
        if (typeof rawValue !== 'string') {
            console.warn(`Tweaker: invalid color for "${control.id}", using default`);
            return control.default;
        }
        const normalized = rawValue.trim().toLowerCase();
        if (!HEX_COLOR_PATTERN.test(normalized)) {
            console.warn(`Tweaker: invalid hex "${control.id}", using default`);
            return control.default;
        }
        return normalized;
    }

    if (control.type === 'range') {
        if (typeof rawValue !== 'number' || !Number.isFinite(rawValue)) {
            console.warn(`Tweaker: invalid number for "${control.id}", using default`);
            return control.default;
        }
        if (rawValue < control.min || rawValue > control.max) {
            console.warn(`Tweaker: out-of-range value for "${control.id}", clamping`);
        }
        return snapToStep(rawValue, control.min, control.max, control.step);
    }

    if (control.type === 'select') {
        const valid = typeof rawValue === 'string'
            && control.options.some((option) => option.value === rawValue);
        if (!valid) {
            console.warn(`Tweaker: invalid option for "${control.id}", using default`);
            return control.default;
        }
        return rawValue;
    }

    if (control.type === 'toggle') {
        if (typeof rawValue !== 'boolean') {
            console.warn(`Tweaker: invalid boolean for "${control.id}", using default`);
            return control.default;
        }
        return rawValue;
    }

    if (control.type === 'text') {
        if (typeof rawValue !== 'string') {
            console.warn(`Tweaker: invalid string for "${control.id}", using default`);
            return control.default;
        }
        if (control.maxLength && rawValue.length > control.maxLength) {
            console.warn(`Tweaker: text too long for "${control.id}", using default`);
            return control.default;
        }
        if (control.pattern) {
            const regex = new RegExp(control.pattern, 'u');
            if (!regex.test(rawValue)) {
                console.warn(`Tweaker: text pattern mismatch for "${control.id}", using default`);
                return control.default;
            }
        }
        return rawValue;
    }

    return control.default;
}

export function sanitizeTweakerValues(raw) {
    const { controls, defaults } = getControlMap();
    const sanitized = { ...defaults };

    if (raw === undefined || raw === null) {
        return sanitized;
    }

    if (typeof raw !== 'object' || Array.isArray(raw)) {
        console.warn('Tweaker: invalid values payload, using defaults');
        return sanitized;
    }

    Object.entries(raw).forEach(([key, value]) => {
        const control = controls.get(key);
        if (!control) {
            console.warn(`Tweaker: unknown key "${key}" ignored`);
            return;
        }
        if (value === undefined) return;
        sanitized[key] = sanitizeControlValue(control, value);
    });

    controls.forEach((control) => {
        if (control.clampPair?.role !== 'min') return;
        const partnerId = control.clampPair.partner;
        if (sanitized[control.id] > sanitized[partnerId]) {
            console.warn(`Tweaker: "${control.id}" > "${partnerId}", adjusting max`);
            sanitized[partnerId] = sanitized[control.id];
        }
    });

    return sanitized;
}

export function buildTweakerCss(values) {
    const { defaults } = getControlMap();
    const cleanValues = sanitizeTweakerValues(values);
    const tokenEntries = new Map();

    TWEAKER_GROUPS.forEach((group) => {
        group.controls.forEach((control) => {
            if (typeof control.build === 'function') {
                const dependencies = control.dependsOn || [control.id];
                const hasChanges = dependencies.some((id) => cleanValues[id] !== defaults[id]);
                if (!hasChanges) return;

                const built = control.build(cleanValues);
                Object.entries(built).forEach(([token, cssValue]) => {
                    if (cssValue !== undefined && cssValue !== '') {
                        tokenEntries.set(token, cssValue);
                    }
                });
                return;
            }

            if (!control.token) return;
            const current = cleanValues[control.id];
            if (current === defaults[control.id]) return;

            if (control.type === 'select') {
                const match = control.options.find((option) => option.value === current);
                if (match && match.css !== '') {
                    tokenEntries.set(control.token, match.css);
                }
                return;
            }

            if (control.type === 'range') {
                tokenEntries.set(control.token, `${roundCssNumber(current)}${control.unit || ''}`);
                return;
            }

            if (control.type === 'color') {
                tokenEntries.set(control.token, current);
            }
        });
    });

    if (tokenEntries.size === 0) {
        return '';
    }

    const lines = [];
    tokenEntries.forEach((cssValue, token) => {
        lines.push(`    ${token}: ${cssValue};`);
    });

    return `:root {\n${lines.join('\n')}\n}`;
}

function getRelativeLuminance(hex) {
    const normalized = typeof hex === 'string' && HEX_COLOR_PATTERN.test(hex.trim().toLowerCase())
        ? hex.trim().toLowerCase()
        : '#000000';

    const r = Number.parseInt(normalized.slice(1, 3), 16) / 255;
    const g = Number.parseInt(normalized.slice(3, 5), 16) / 255;
    const b = Number.parseInt(normalized.slice(5, 7), 16) / 255;

    const toLinear = (channel) => (
        channel <= 0.04045
            ? channel / 12.92
            : ((channel + 0.055) / 1.055) ** 2.4
    );

    return 0.2126 * toLinear(r) + 0.7152 * toLinear(g) + 0.0722 * toLinear(b);
}

export function getContrastRatio(hexA, hexB) {
    const lumA = getRelativeLuminance(hexA);
    const lumB = getRelativeLuminance(hexB);
    const lighter = Math.max(lumA, lumB);
    const darker = Math.min(lumA, lumB);
    return (lighter + 0.05) / (darker + 0.05);
}
