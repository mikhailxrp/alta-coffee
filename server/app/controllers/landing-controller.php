<?php

declare(strict_types=1);

function showLanding(): void
{
    $landingData = getLandingData();
    $data = [
        ...$landingData,
        'csrfToken' => getCsrfToken(),
        'jsonLd' => renderTemplate('landing/json-ld', ['jsonLdContent' => $landingData['jsonLdContent']]),
    ];

    $sections = [];
    foreach (['head', 'header', 'hero', 'categories', 'story', 'showcase', 'home-ritual', 'faq', 'reviews', 'footer', 'modals'] as $section) {
        $sections[$section] = renderTemplate('landing/' . $section, $data);
    }

    echo renderTemplate('layouts/landing', [
        'sections' => $sections,
        'flashMessages' => pullFlashMessages(),
    ]);
}
