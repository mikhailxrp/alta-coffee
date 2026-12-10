<?php

declare(strict_types=1);

function showLanding(): void
{
    renderLandingPage(false);
}

function renderLandingPage(bool $isEditMode = false): void
{
    $landingData = getLandingData($isEditMode);
    $csrfToken = getCsrfToken();
    $data = [
        ...$landingData,
        'csrfToken' => $csrfToken,
        'jsonLd' => renderTemplate('landing/json-ld', ['jsonLdContent' => $landingData['jsonLdContent']]),
    ];

    $sections = [];
    foreach (['head', 'header', 'hero', 'categories', 'story', 'showcase', 'home-ritual', 'faq', 'reviews', 'footer', 'modals'] as $section) {
        $sections[$section] = renderTemplate('landing/' . $section, $data);
    }

    $editorPanelHtml = $isEditMode
        ? renderTemplate('components/content-editor-panel', ['csrfToken' => $csrfToken])
        : '';

    echo renderTemplate('layouts/landing', [
        'isEditMode' => $isEditMode,
        'sections' => $sections,
        'flashMessages' => $isEditMode ? [] : pullFlashMessages(),
        'editorPanelHtml' => $editorPanelHtml,
    ]);
}
