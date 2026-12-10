<?php

declare(strict_types=1);

function showLanding(): void
{
    $data = [
        'csrfToken' => getCsrfToken(),
        'jsonLd' => renderTemplate('landing/json-ld'),
    ];
    $sections = [];
    foreach (['head', 'header', 'hero', 'categories', 'story', 'showcase', 'home-ritual', 'faq', 'reviews', 'footer', 'modals'] as $section) {
        $sections[$section] = renderTemplate('landing/' . $section, $data);
    }

    echo renderTemplate('layouts/landing', ['sections' => $sections]);
}
