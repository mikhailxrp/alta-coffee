<?php

declare(strict_types=1);

function showContentEditor(): void
{
    renderLandingPage(true);
}

function saveContentEditorBlocks(): void
{
    $validation = validateContentBlocksPayload($_POST['blocks'] ?? null);

    if ($validation['errors'] !== []) {
        sendJson([
            'success' => false,
            'errors' => $validation['errors'],
        ], 422);
    }

    saveContentBlockOverrides(
        $validation['valuesToSave'],
        $validation['keysToDelete']
    );

    sendJson([
        'success' => true,
        'data' => [
            'saved' => count($validation['normalizedValues']),
            'values' => $validation['normalizedValues'],
        ],
    ], 200);
}
