<?php

declare(strict_types=1);

return [
    'max_size_bytes' => 5 * 1024 * 1024,
    'max_dimension' => 6000,
    'max_pixels' => 12_000_000,
    'webp_quality' => 82,
    'allowed_extensions' => ['jpg', 'jpeg', 'png', 'webp'],
    'allowed_mime_types' => [
        'image/jpeg',
        'image/png',
        'image/webp',
    ],
    'extension_mime_types' => [
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'webp' => 'image/webp',
    ],
    'targets' => [
        'products' => [
            'directory' => 'uploads/products',
            'max_width' => 640,
        ],
        'reviews' => [
            'directory' => 'uploads/reviews',
            'max_width' => 940,
        ],
    ],
];
