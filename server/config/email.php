<?php

declare(strict_types=1);

// Значения hex скопированы из базовых токенов assets/css/base/vars.css,
// потому что почтовые клиенты не поддерживают CSS-переменные.
return [
    'layout' => [
        'page_bg' => '#f8f8fa',        // --color-bg-page
        'card_bg' => '#ffffff',        // --color-bg-surface
        'footer_bg' => '#eeeff1',      // --color-bg-hero
        'border_color' => '#e5e6ea',   // --color-border
        'text_primary' => '#1b1b1d',   // --color-text-primary
        'text_secondary' => '#64646a', // --color-text-secondary
        'logo_bg' => '#1b1b1d',        // --color-accent
        'logo_color' => '#ffffff',     // --color-text-inverse
    ],
    'styles' => [
        'sale' => [
            'badge_bg' => '#fdecec',     // --color-danger-soft
            'badge_color' => '#d64545',  // --color-danger
            'button_bg' => '#1b1b1d',    // --color-accent
            'button_color' => '#ffffff', // --color-text-inverse
            'accent_bar' => '#d64545',   // --color-danger
        ],
        'promo' => [
            'badge_bg' => '#eef6e5',     // --color-brand-green-soft
            'badge_color' => '#2f7d32',  // --color-success
            'button_bg' => '#1b1b1d',    // --color-accent
            'button_color' => '#ffffff', // --color-text-inverse
            'accent_bar' => '#78a942',   // --color-brand-green
        ],
        'news' => [
            'badge_bg' => '#edf4ff',     // --color-info-soft
            'badge_color' => '#2563eb',  // --color-info
            'button_bg' => '#1b1b1d',    // --color-accent
            'button_color' => '#ffffff', // --color-text-inverse
            'accent_bar' => '#2563eb',   // --color-info
        ],
        'plain' => [
            'badge_bg' => '',
            'badge_color' => '',
            'button_bg' => '#1b1b1d',    // --color-accent
            'button_color' => '#ffffff', // --color-text-inverse
            'accent_bar' => '',
        ],
    ],
];
