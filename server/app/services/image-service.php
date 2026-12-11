<?php

declare(strict_types=1);

function getImageUploadConfig(): array
{
    static $config = null;

    if (!is_array($config)) {
        $config = require dirname(__DIR__, 2) . '/config/images.php';
    }

    return $config;
}

function hasUploadedImageFile(?array $file): bool
{
    if (!is_array($file)) {
        return false;
    }

    $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;

    return $error !== UPLOAD_ERR_NO_FILE;
}

function validateUploadedImageFile(?array $file, bool $isRequired): array
{
    $config = getImageUploadConfig();

    if (!hasUploadedImageFile($file)) {
        if ($isRequired) {
            return ['error' => 'Загрузи изображение (JPG, PNG или WebP, до 5 МБ).', 'mime' => null];
        }

        return ['error' => null, 'mime' => null];
    }

    $uploadError = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($uploadError !== UPLOAD_ERR_OK) {
        if ($uploadError === UPLOAD_ERR_INI_SIZE || $uploadError === UPLOAD_ERR_FORM_SIZE) {
            return ['error' => 'Файл слишком большой. Максимум — 5 МБ.', 'mime' => null];
        }

        return ['error' => 'Не удалось загрузить файл. Попробуй ещё раз.', 'mime' => null];
    }

    $tmpPath = (string) ($file['tmp_name'] ?? '');
    if ($tmpPath === '' || !is_file($tmpPath) || !is_uploaded_file($tmpPath)) {
        return ['error' => 'Не удалось проверить загруженный файл.', 'mime' => null];
    }

    $fileSize = (int) ($file['size'] ?? 0);
    if ($fileSize <= 0 || $fileSize > (int) $config['max_size_bytes']) {
        return ['error' => 'Размер файла не должен превышать 5 МБ.', 'mime' => null];
    }

    $originalName = (string) ($file['name'] ?? '');
    $extension = strtolower((string) pathinfo($originalName, PATHINFO_EXTENSION));
    if (!in_array($extension, $config['allowed_extensions'], true)) {
        return ['error' => 'Допустимы только файлы JPG, PNG и WebP.', 'mime' => null];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $detectedMime = (string) $finfo->file($tmpPath);
    if (!in_array($detectedMime, $config['allowed_mime_types'], true)) {
        return ['error' => 'Файл должен быть изображением JPG, PNG или WebP.', 'mime' => null];
    }

    if (($config['extension_mime_types'][$extension] ?? null) !== $detectedMime) {
        return ['error' => 'Расширение файла не соответствует формату изображения.', 'mime' => null];
    }

    $imageInfo = getimagesize($tmpPath);
    if (!is_array($imageInfo) || (int) $imageInfo[0] < 1 || (int) $imageInfo[1] < 1) {
        return ['error' => 'Файл повреждён или не является изображением.', 'mime' => null];
    }

    if ((int) $imageInfo[0] > (int) $config['max_dimension']
        || (int) $imageInfo[1] > (int) $config['max_dimension']
        || (int) $imageInfo[0] * (int) $imageInfo[1] > (int) $config['max_pixels']) {
        return ['error' => 'Изображение слишком большое: максимум 6000 пикселей на сторону и 12 мегапикселей.', 'mime' => null];
    }

    return ['error' => null, 'mime' => $detectedMime];
}

function saveUploadedImage(array $file, string $mimeType, string $targetKey): array
{
    $config = getImageUploadConfig();
    $targetConfig = $config['targets'][$targetKey] ?? null;
    if (!is_array($targetConfig)) {
        throw new InvalidArgumentException('Неизвестная цель загрузки изображений: ' . $targetKey);
    }

    $tmpPath = (string) ($file['tmp_name'] ?? '');
    $sourceImage = createGdImageFromFile($tmpPath, $mimeType);
    if ($sourceImage === null) {
        throw new RuntimeException('Не удалось прочитать изображение через GD.');
    }

    $sourceWidth = imagesx($sourceImage);
    $sourceHeight = imagesy($sourceImage);
    $maxWidth = (int) $targetConfig['max_width'];

    if ($sourceWidth > $maxWidth) {
        $targetWidth = $maxWidth;
        $targetHeight = max(1, (int) round($sourceHeight * ($maxWidth / $sourceWidth)));
    } else {
        $targetWidth = $sourceWidth;
        $targetHeight = $sourceHeight;
    }

    $canvas = imagecreatetruecolor($targetWidth, $targetHeight);
    if ($canvas === false) {
        imagedestroy($sourceImage);
        throw new RuntimeException('Не удалось создать холст GD.');
    }

    imagealphablending($canvas, false);
    imagesavealpha($canvas, true);
    $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
    imagefilledrectangle($canvas, 0, 0, $targetWidth, $targetHeight, $transparent);

    imagecopyresampled(
        $canvas,
        $sourceImage,
        0,
        0,
        0,
        0,
        $targetWidth,
        $targetHeight,
        $sourceWidth,
        $sourceHeight
    );
    imagedestroy($sourceImage);

    $relativeDir = trim((string) $targetConfig['directory'], '/');
    $absoluteDir = APP_CONFIG['root_path'] . '/' . $relativeDir;
    if (!is_dir($absoluteDir) && !mkdir($absoluteDir, 0775, true) && !is_dir($absoluteDir)) {
        imagedestroy($canvas);
        throw new RuntimeException('Не удалось создать каталог для загрузок: ' . $relativeDir);
    }

    $filename = bin2hex(random_bytes(16)) . '.webp';
    $relativePath = $relativeDir . '/' . $filename;
    $absolutePath = $absoluteDir . '/' . $filename;

    $saved = imagewebp($canvas, $absolutePath, (int) $config['webp_quality']);
    imagedestroy($canvas);

    if (!$saved || !is_file($absolutePath)) {
        throw new RuntimeException('Не удалось сохранить изображение в WebP.');
    }

    return [
        'path' => $relativePath,
        'width' => $targetWidth,
        'height' => $targetHeight,
    ];
}

function createGdImageFromFile(string $filePath, string $mimeType): ?GdImage
{
    $image = match ($mimeType) {
        'image/jpeg' => imagecreatefromjpeg($filePath),
        'image/png' => imagecreatefrompng($filePath),
        'image/webp' => imagecreatefromwebp($filePath),
        default => false,
    };

    if (!$image instanceof GdImage) {
        return null;
    }

    if (!imageistruecolor($image)) {
        imagepalettetotruecolor($image);
    }

    imagealphablending($image, true);
    imagesavealpha($image, true);

    return $image;
}

function deleteUploadedImage(string $relativePath): void
{
    $normalized = ltrim(str_replace('\\', '/', trim($relativePath)), '/');
    if (!str_starts_with($normalized, 'uploads/')) {
        return;
    }

    $uploadsRoot = realpath(APP_CONFIG['root_path'] . '/uploads');
    if ($uploadsRoot === false) {
        return;
    }

    $targetRealPath = realpath(APP_CONFIG['root_path'] . '/' . $normalized);
    if ($targetRealPath === false || !is_file($targetRealPath)) {
        return;
    }

    $uploadsRootPrefix = rtrim(str_replace('\\', '/', $uploadsRoot), '/') . '/';
    $normalizedTarget = str_replace('\\', '/', $targetRealPath);
    if (!str_starts_with($normalizedTarget, $uploadsRootPrefix)) {
        return;
    }

    unlink($targetRealPath);
}
