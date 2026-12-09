const FONT_OPTIONS = [
    {
        value: 'jost',
        label: 'Jost (фирменный)',
        css: "'Jost', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif",
    },
    {
        value: 'system-sans',
        label: 'Системный без засечек',
        css: "system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif",
    },
    {
        value: 'neo-grotesk',
        label: 'Helvetica / Arial',
        css: "'Helvetica Neue', Helvetica, Arial, sans-serif",
    },
    {
        value: 'serif',
        label: 'С засечками (Georgia)',
        css: "Georgia, 'Times New Roman', serif",
    },
    {
        value: 'ui-serif',
        label: 'Системный с засечками',
        css: 'ui-serif, Georgia, serif',
    },
    {
        value: 'mono',
        label: 'Моноширинный',
        css: "ui-monospace, 'SF Mono', Consolas, 'Liberation Mono', monospace",
    },
];

const HEADING_FONT_OPTIONS = [
    {
        value: 'inherit',
        label: 'Как у текста',
        css: 'var(--font-family-base)',
    },
    ...FONT_OPTIONS,
];

function roundCssNumber(value) {
    return Number(value.toFixed(3));
}

function hexToRgb(hex) {
    const clean = hex.slice(1);
    return {
        r: Number.parseInt(clean.slice(0, 2), 16),
        g: Number.parseInt(clean.slice(2, 4), 16),
        b: Number.parseInt(clean.slice(4, 6), 16),
    };
}

function findFontCss(options, value) {
    return options.find((option) => option.value === value)?.css || options[0].css;
}

export const TWEAKER_GROUPS = [
    {
        id: 'fonts',
        title: 'Шрифты',
        defaultOpen: true,
        hint: 'Системные шрифты могут не иметь всех насыщенностей — браузер подставит ближайшую.',
        controls: [
            {
                id: 'font-family-base',
                label: 'Шрифт текста',
                type: 'select',
                default: 'jost',
                options: FONT_OPTIONS,
                dependsOn: ['font-family-base', 'font-family-heading', 'custom-font', 'custom-font-target'],
                build(values) {
                    const baseCss = findFontCss(FONT_OPTIONS, values['font-family-base']);
                    const headingOption = values['font-family-heading'];
                    const headingCss = findFontCss(HEADING_FONT_OPTIONS, headingOption);
                    const customName = values['custom-font'].trim();
                    const customTarget = values['custom-font-target'];
                    const result = {};

                    if (customName) {
                        const customStack = `'${customName}', ${baseCss}`;

                        if (customTarget === 'base') {
                            result['--font-family-base'] = customStack;
                            result['--font-family-heading'] = headingOption === 'inherit' ? baseCss : headingCss;
                            return result;
                        }

                        if (customTarget === 'heading') {
                            if (values['font-family-base'] !== 'jost') {
                                result['--font-family-base'] = baseCss;
                            }
                            result['--font-family-heading'] = customStack;
                            return result;
                        }

                        result['--font-family-base'] = customStack;
                        if (headingOption !== 'inherit') {
                            result['--font-family-heading'] = customStack;
                        }
                        return result;
                    }

                    if (values['font-family-base'] !== 'jost') {
                        result['--font-family-base'] = baseCss;
                    }
                    if (headingOption !== 'inherit') {
                        result['--font-family-heading'] = headingCss;
                    }

                    return result;
                },
            },
            {
                id: 'font-family-heading',
                label: 'Шрифт заголовков',
                type: 'select',
                default: 'inherit',
                options: HEADING_FONT_OPTIONS,
            },
            {
                id: 'custom-font',
                label: 'Свой шрифт (имя установленного)',
                type: 'text',
                default: '',
                pattern: '^[\\p{L}\\p{N} \\-]{0,40}$',
                maxLength: 40,
                placeholder: 'Например, Inter',
            },
            {
                id: 'custom-font-target',
                label: 'Применить свой шрифт к',
                type: 'select',
                default: 'both',
                options: [
                    { value: 'base', label: 'Текст', css: '' },
                    { value: 'heading', label: 'Заголовки', css: '' },
                    { value: 'both', label: 'Оба', css: '' },
                ],
            },
        ],
    },
    {
        id: 'typography-headings',
        title: 'Типографика: заголовки',
        controls: [
            {
                id: 'font-size-h1-min',
                label: 'H1: мобильный',
                type: 'range',
                default: 2.5,
                min: 1.5,
                max: 6,
                step: 0.125,
                unit: 'rem',
                clampPair: { role: 'min', partner: 'font-size-h1-max' },
                dependsOn: ['font-size-h1-min', 'font-size-h1-max'],
                build(values) {
                    const min = roundCssNumber(values['font-size-h1-min']);
                    const max = roundCssNumber(values['font-size-h1-max']);
                    return {
                        '--font-size-h1': `clamp(${min}rem, 5.2vw, ${max}rem)`,
                    };
                },
            },
            {
                id: 'font-size-h1-max',
                label: 'H1: десктоп',
                type: 'range',
                default: 4.75,
                min: 1.5,
                max: 6,
                step: 0.125,
                unit: 'rem',
                clampPair: { role: 'max', partner: 'font-size-h1-min' },
            },
            {
                id: 'font-size-h2-min',
                label: 'H2: мобильный',
                type: 'range',
                default: 2,
                min: 1.25,
                max: 5,
                step: 0.125,
                unit: 'rem',
                clampPair: { role: 'min', partner: 'font-size-h2-max' },
                dependsOn: ['font-size-h2-min', 'font-size-h2-max'],
                build(values) {
                    const min = roundCssNumber(values['font-size-h2-min']);
                    const max = roundCssNumber(values['font-size-h2-max']);
                    return {
                        '--font-size-h2': `clamp(${min}rem, 4.2vw, ${max}rem)`,
                    };
                },
            },
            {
                id: 'font-size-h2-max',
                label: 'H2: десктоп',
                type: 'range',
                default: 3.5,
                min: 1.25,
                max: 5,
                step: 0.125,
                unit: 'rem',
                clampPair: { role: 'max', partner: 'font-size-h2-min' },
            },
            {
                id: 'font-size-h3-min',
                label: 'H3: мобильный',
                type: 'range',
                default: 1.375,
                min: 1,
                max: 3,
                step: 0.125,
                unit: 'rem',
                clampPair: { role: 'min', partner: 'font-size-h3-max' },
                dependsOn: ['font-size-h3-min', 'font-size-h3-max'],
                build(values) {
                    const min = roundCssNumber(values['font-size-h3-min']);
                    const max = roundCssNumber(values['font-size-h3-max']);
                    return {
                        '--font-size-h3': `clamp(${min}rem, 2.2vw, ${max}rem)`,
                    };
                },
            },
            {
                id: 'font-size-h3-max',
                label: 'H3: десктоп',
                type: 'range',
                default: 1.875,
                min: 1,
                max: 3,
                step: 0.125,
                unit: 'rem',
                clampPair: { role: 'max', partner: 'font-size-h3-min' },
            },
            {
                id: 'font-size-lg-min',
                label: 'Подзаголовок (lg): мобильный',
                type: 'range',
                default: 1.25,
                min: 1,
                max: 2.5,
                step: 0.125,
                unit: 'rem',
                clampPair: { role: 'min', partner: 'font-size-lg-max' },
                dependsOn: ['font-size-lg-min', 'font-size-lg-max'],
                build(values) {
                    const min = roundCssNumber(values['font-size-lg-min']);
                    const max = roundCssNumber(values['font-size-lg-max']);
                    return {
                        '--font-size-lg': `clamp(${min}rem, 1.8vw, ${max}rem)`,
                    };
                },
            },
            {
                id: 'font-size-lg-max',
                label: 'Подзаголовок (lg): десктоп',
                type: 'range',
                default: 1.5,
                min: 1,
                max: 2.5,
                step: 0.125,
                unit: 'rem',
                clampPair: { role: 'max', partner: 'font-size-lg-min' },
            },
            {
                id: 'font-weight-heading',
                label: 'Насыщенность заголовков',
                type: 'range',
                default: 800,
                min: 300,
                max: 900,
                step: 100,
                unit: '',
                token: '--font-weight-heading',
            },
            {
                id: 'font-weight-title',
                label: 'Насыщенность подзаголовков',
                type: 'range',
                default: 700,
                min: 300,
                max: 900,
                step: 100,
                unit: '',
                token: '--font-weight-title',
            },
            {
                id: 'letter-spacing-heading',
                label: 'Трекинг заголовков',
                type: 'range',
                default: -0.02,
                min: -0.06,
                max: 0.06,
                step: 0.005,
                unit: 'em',
                verifyToken: '--letter-spacing-heading',
                dependsOn: ['letter-spacing-heading'],
                build(values) {
                    const heading = roundCssNumber(values['letter-spacing-heading']);
                    const delta = values['letter-spacing-heading'] - (-0.02);
                    const display = roundCssNumber(-0.025 + delta);
                    return {
                        '--letter-spacing-heading': `${heading}em`,
                        '--letter-spacing-display': `${display}em`,
                    };
                },
            },
            {
                id: 'line-height-tight',
                label: 'Межстрочный: плотный',
                type: 'range',
                default: 1.08,
                min: 0.9,
                max: 1.6,
                step: 0.02,
                unit: '',
                token: '--line-height-tight',
            },
            {
                id: 'line-height-snug',
                label: 'Межстрочный: сжатый',
                type: 'range',
                default: 1.2,
                min: 0.9,
                max: 1.6,
                step: 0.02,
                unit: '',
                token: '--line-height-snug',
            },
        ],
    },
    {
        id: 'typography-text',
        title: 'Типографика: текст',
        controls: [
            {
                id: 'font-size-base',
                label: 'Размер основного текста',
                type: 'range',
                default: 1,
                min: 0.875,
                max: 1.25,
                step: 0.0625,
                unit: 'rem',
                token: '--font-size-base',
            },
            {
                id: 'font-scale-small',
                label: 'Масштаб мелкого текста',
                type: 'range',
                default: 1,
                min: 0.8,
                max: 1.2,
                step: 0.05,
                unit: '×',
                dependsOn: ['font-scale-small'],
                build(values) {
                    const k = values['font-scale-small'];
                    return {
                        '--font-size-xs': `${roundCssNumber(0.8125 * k)}rem`,
                        '--font-size-sm': `${roundCssNumber(0.9375 * k)}rem`,
                        '--font-size-md': `${roundCssNumber(1.125 * k)}rem`,
                    };
                },
            },
            {
                id: 'line-height-base',
                label: 'Межстрочный текста',
                type: 'range',
                default: 1.6,
                min: 1.2,
                max: 2,
                step: 0.05,
                unit: '',
                token: '--line-height-base',
            },
            {
                id: 'font-weight-body',
                label: 'Насыщенность текста',
                type: 'range',
                default: 400,
                min: 300,
                max: 600,
                step: 100,
                unit: '',
                token: '--font-weight-body',
            },
            {
                id: 'font-weight-ui',
                label: 'Насыщенность интерфейса',
                type: 'range',
                default: 500,
                min: 300,
                max: 700,
                step: 100,
                unit: '',
                token: '--font-weight-ui',
            },
            {
                id: 'font-weight-strong',
                label: 'Насыщенность акцентов',
                type: 'range',
                default: 600,
                min: 400,
                max: 800,
                step: 100,
                unit: '',
                token: '--font-weight-strong',
            },
        ],
    },
    {
        id: 'colors-surface',
        title: 'Фоны',
        controls: [
            { id: 'color-bg-page', label: 'Фон страницы', type: 'color', default: '#f8f8fa', token: '--color-bg-page' },
            { id: 'color-bg-hero', label: 'Фон hero и подвала', type: 'color', default: '#eeeff1', token: '--color-bg-hero' },
            { id: 'color-bg-surface', label: 'Фон карточек', type: 'color', default: '#ffffff', token: '--color-bg-surface' },
            { id: 'color-bg-surface-subtle', label: 'Вторичная поверхность', type: 'color', default: '#f3f4f6', token: '--color-bg-surface-subtle' },
            { id: 'color-bg-surface-hover', label: 'Наведение на поверхность', type: 'color', default: '#e9ebee', token: '--color-bg-surface-hover' },
            { id: 'color-bg-elevated', label: 'Приподнятая поверхность', type: 'color', default: '#ffffff', token: '--color-bg-elevated' },
            {
                id: 'color-bg-backdrop-color',
                label: 'Цвет подложки модалки',
                type: 'color',
                default: '#1b1b1d',
                dependsOn: ['color-bg-backdrop-color', 'color-bg-backdrop-alpha'],
                build(values) {
                    const { r, g, b } = hexToRgb(values['color-bg-backdrop-color']);
                    const alpha = roundCssNumber(values['color-bg-backdrop-alpha']);
                    return {
                        '--color-bg-backdrop': `rgb(${r} ${g} ${b} / ${alpha})`,
                    };
                },
            },
            {
                id: 'color-bg-backdrop-alpha',
                label: 'Прозрачность подложки',
                type: 'range',
                default: 0.56,
                min: 0,
                max: 1,
                step: 0.02,
                unit: '',
            },
        ],
    },
    {
        id: 'colors-text',
        title: 'Текст',
        controls: [
            { id: 'color-text-primary', label: 'Основной текст', type: 'color', default: '#1b1b1d', token: '--color-text-primary' },
            { id: 'color-text-secondary', label: 'Вторичный текст', type: 'color', default: '#64646a', token: '--color-text-secondary' },
            { id: 'color-text-inverse', label: 'Инверсный текст', type: 'color', default: '#ffffff', token: '--color-text-inverse' },
        ],
    },
    {
        id: 'colors-accent',
        title: 'Акцент и кнопки',
        controls: [
            { id: 'color-accent', label: 'Основной акцент', type: 'color', default: '#1b1b1d', token: '--color-accent' },
            {
                id: 'accent-auto-states',
                label: 'Подбирать hover и active автоматически',
                type: 'toggle',
                default: false,
                dependsOn: ['accent-auto-states', 'color-accent-hover', 'color-accent-active'],
                build(values) {
                    if (values['accent-auto-states']) {
                        return {
                            '--color-accent-hover': 'color-mix(in srgb, var(--color-accent), white 12%)',
                            '--color-accent-active': 'color-mix(in srgb, var(--color-accent), black 25%)',
                        };
                    }

                    const result = {};
                    if (values['color-accent-hover'] !== '#323236') {
                        result['--color-accent-hover'] = values['color-accent-hover'];
                    }
                    if (values['color-accent-active'] !== '#0e0e10') {
                        result['--color-accent-active'] = values['color-accent-active'];
                    }
                    return result;
                },
            },
            {
                id: 'color-accent-hover',
                label: 'Акцент при наведении',
                type: 'color',
                default: '#323236',
                disabledWhen: 'accent-auto-states',
                verifyToken: '--color-accent-hover',
            },
            {
                id: 'color-accent-active',
                label: 'Акцент при нажатии',
                type: 'color',
                default: '#0e0e10',
                disabledWhen: 'accent-auto-states',
                verifyToken: '--color-accent-active',
            },
            { id: 'color-focus-ring', label: 'Кольцо фокуса', type: 'color', default: '#1b1b1d', token: '--color-focus-ring' },
        ],
    },
    {
        id: 'colors-brand',
        title: 'Бренд и статусы',
        controls: [
            { id: 'color-brand-green', label: 'Зелёный бренда', type: 'color', default: '#78a942', token: '--color-brand-green' },
            { id: 'color-brand-green-soft', label: 'Мягкий зелёный фон', type: 'color', default: '#eef6e5', token: '--color-brand-green-soft' },
            { id: 'color-brand-star', label: 'Цвет звёзд', type: 'color', default: '#ffb703', token: '--color-brand-star' },
            { id: 'color-danger', label: 'Ошибка (текст и рамка)', type: 'color', default: '#d64545', token: '--color-danger' },
            { id: 'color-danger-soft', label: 'Ошибка (фон)', type: 'color', default: '#fdecec', token: '--color-danger-soft' },
            { id: 'color-success', label: 'Успех (текст и рамка)', type: 'color', default: '#2f7d32', token: '--color-success' },
            { id: 'color-success-soft', label: 'Успех (фон)', type: 'color', default: '#eaf5eb', token: '--color-success-soft' },
        ],
    },
    {
        id: 'colors-borders',
        title: 'Рамки',
        controls: [
            { id: 'color-border', label: 'Базовая рамка', type: 'color', default: '#e5e6ea', token: '--color-border' },
            { id: 'color-border-strong', label: 'Усиленная рамка', type: 'color', default: '#c9cbd2', token: '--color-border-strong' },
        ],
    },
    {
        id: 'ui-elements',
        title: 'Элементы интерфейса',
        controls: [
            { id: 'radius-sm', label: 'Скругление малое', type: 'range', default: 0.75, min: 0, max: 2, step: 0.125, unit: 'rem', token: '--radius-sm' },
            { id: 'radius-md', label: 'Скругление среднее', type: 'range', default: 1.25, min: 0, max: 2, step: 0.125, unit: 'rem', token: '--radius-md' },
            { id: 'radius-lg', label: 'Скругление большое', type: 'range', default: 1.5, min: 0, max: 2, step: 0.125, unit: 'rem', token: '--radius-lg' },
            {
                id: 'radius-btn',
                label: 'Скругление кнопок',
                type: 'select',
                default: 'pill',
                token: '--radius-btn',
                options: [
                    { value: 'pill', label: 'Пилюля', css: 'var(--radius-pill)' },
                    { value: 'sm', label: 'Как малое', css: 'var(--radius-sm)' },
                    { value: 'none', label: 'Квадратные', css: '0' },
                ],
            },
            { id: 'border-width', label: 'Толщина рамок', type: 'range', default: 1, min: 0, max: 3, step: 0.5, unit: 'px', token: '--border-width' },
            {
                id: 'text-transform-caps',
                label: 'Регистр кнопок',
                type: 'select',
                default: 'uppercase',
                token: '--text-transform-caps',
                options: [
                    { value: 'uppercase', label: 'ПРОПИСНЫЕ', css: 'uppercase' },
                    { value: 'none', label: 'Как в тексте', css: 'none' },
                ],
            },
            { id: 'letter-spacing-caps', label: 'Трекинг кнопок', type: 'range', default: 0.05, min: 0, max: 0.15, step: 0.01, unit: 'em', token: '--letter-spacing-caps' },
        ],
    },
    {
        id: 'spacing',
        title: 'Отступы и сетка',
        controls: [
            {
                id: 'space-scale',
                label: 'Плотность (множитель отступов)',
                type: 'range',
                default: 1,
                min: 0.6,
                max: 1.6,
                step: 0.05,
                unit: '×',
                dependsOn: ['space-scale'],
                build(values) {
                    const k = values['space-scale'];
                    return {
                        '--space-1': `${roundCssNumber(0.25 * k)}rem`,
                        '--space-2': `${roundCssNumber(0.5 * k)}rem`,
                        '--space-3': `${roundCssNumber(0.75 * k)}rem`,
                        '--space-4': `${roundCssNumber(1 * k)}rem`,
                        '--space-5': `${roundCssNumber(1.5 * k)}rem`,
                        '--space-6': `${roundCssNumber(2 * k)}rem`,
                        '--space-7': `${roundCssNumber(2.5 * k)}rem`,
                        '--space-8': `${roundCssNumber(3 * k)}rem`,
                        '--space-10': `${roundCssNumber(4 * k)}rem`,
                    };
                },
            },
            {
                id: 'space-section-scale',
                label: 'Отступ между секциями',
                type: 'range',
                default: 1,
                min: 0.5,
                max: 1.75,
                step: 0.05,
                unit: '×',
                dependsOn: ['space-section-scale'],
                build(values) {
                    const k = values['space-section-scale'];
                    return {
                        '--space-section': `clamp(${roundCssNumber(4 * k)}rem, ${roundCssNumber(7.5 * k)}vw, ${roundCssNumber(7 * k)}rem)`,
                    };
                },
            },
            { id: 'container-xl', label: 'Ширина контейнера (xl)', type: 'range', default: 1200, min: 960, max: 1440, step: 20, unit: 'px', token: '--container-xl' },
            { id: 'container-2xl', label: 'Ширина контейнера (2xl)', type: 'range', default: 1320, min: 960, max: 1440, step: 20, unit: 'px', token: '--container-2xl' },
        ],
    },
    {
        id: 'shadows',
        title: 'Тени',
        controls: [
            {
                id: 'shadow-color',
                label: 'Цвет тени',
                type: 'color',
                default: '#1b1b1d',
                dependsOn: ['shadow-color', 'shadow-strength', 'shadow-size'],
                build(values) {
                    const { r, g, b } = hexToRgb(values['shadow-color']);
                    const strength = values['shadow-strength'];
                    const size = values['shadow-size'];

                    const makeShadow = (y, blur, baseAlpha) => {
                        const alpha = roundCssNumber(Math.min(1, baseAlpha * strength));
                        return `0 ${roundCssNumber(y * size)}px ${roundCssNumber(blur * size)}px rgb(${r} ${g} ${b} / ${alpha})`;
                    };

                    return {
                        '--shadow-sm': makeShadow(8, 24, 0.06),
                        '--shadow-md': makeShadow(20, 45, 0.07),
                        '--shadow-lg': makeShadow(28, 64, 0.12),
                        '--drop-shadow-product': `drop-shadow(${makeShadow(16, 24, 0.14)})`,
                    };
                },
            },
            { id: 'shadow-strength', label: 'Сила теней', type: 'range', default: 1, min: 0, max: 3, step: 0.1, unit: '×' },
            { id: 'shadow-size', label: 'Размер теней', type: 'range', default: 1, min: 0.5, max: 2, step: 0.1, unit: '×' },
        ],
    },
    {
        id: 'animations',
        title: 'Анимации',
        controls: [
            {
                id: 'transition-scale',
                label: 'Скорость переходов',
                type: 'range',
                default: 1,
                min: 0,
                max: 3,
                step: 0.25,
                unit: '×',
                dependsOn: ['transition-scale'],
                build(values) {
                    const k = values['transition-scale'];
                    return {
                        '--transition-fast': `${roundCssNumber(160 * k)}ms ease`,
                        '--transition-base': `${roundCssNumber(240 * k)}ms ease`,
                    };
                },
            },
        ],
    },
    {
        id: 'debug',
        title: 'Отладка',
        controls: [
            { id: 'debug-outlines', label: 'Контуры блоков', type: 'toggle', default: false },
        ],
    },
];

export const CONTRAST_PAIRS = [
    { label: 'Текст на странице', fg: 'color-text-primary', bg: 'color-bg-page' },
    { label: 'Вторичный текст на карточке', fg: 'color-text-secondary', bg: 'color-bg-surface' },
    { label: 'Вторичный текст на hero', fg: 'color-text-secondary', bg: 'color-bg-hero' },
    { label: 'Текст основной кнопки', fg: 'color-text-inverse', bg: 'color-accent' },
    { label: 'Ошибка', fg: 'color-danger', bg: 'color-danger-soft' },
    { label: 'Успех', fg: 'color-success', bg: 'color-success-soft' },
];
