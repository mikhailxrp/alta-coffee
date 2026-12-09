<?php

declare(strict_types=1);

require_once __DIR__ . '/build-assets.php';

const SITE_ORIGIN = 'https://landing.nakode.online';

/**
 * Собирает готовый к выгрузке на хостинг дистрибутив в папке dist/.
 *
 * @return array{
 *     distDir: string,
 *     bundles: array{css: array<int, array<string, mixed>>, js: array<int, array<string, mixed>>},
 *     copiedImages: array<int, string>,
 *     skippedImages: array<int, string>,
 *     copiedFonts: array<int, string>,
 *     skippedFonts: array<int, string>,
 *     copiedRootFiles: array<int, string>,
 *     totalFiles: int,
 *     totalBytes: int
 * }
 */
function buildDistribution(string $projectRoot): array
{
    $root = normalizeFsPath(realpath($projectRoot) ?: $projectRoot);
    $bundles = buildAllAssets($root);

    $htaccessAbs = $root . '/.htaccess';
    if (!is_file($htaccessAbs)) {
        throw new RuntimeException('Missing root .htaccess file.');
    }
    $htaccessContent = file_get_contents($htaccessAbs);
    if ($htaccessContent === false || stripos($htaccessContent, 'Cache-Control') === false) {
        throw new RuntimeException('Root .htaccess must contain Cache-Control directives.');
    }

    $llmsAbs = $root . '/llms.txt';
    if (!is_file($llmsAbs)) {
        throw new RuntimeException('Missing root llms.txt file for AI-agent indexing.');
    }
    $llmsContent = file_get_contents($llmsAbs);
    if ($llmsContent === false || trim($llmsContent) === '') {
        throw new RuntimeException('Root llms.txt must not be empty.');
    }

    $robotsAbs = $root . '/robots.txt';
    if (!is_file($robotsAbs) || trim((string) file_get_contents($robotsAbs)) === '') {
        throw new RuntimeException('Missing or empty root robots.txt file.');
    }

    $sitemapAbs = $root . '/sitemap.xml';
    $sitemapContent = is_file($sitemapAbs) ? file_get_contents($sitemapAbs) : false;
    if ($sitemapContent === false || trim($sitemapContent) === '') {
        throw new RuntimeException('Missing or empty root sitemap.xml file.');
    }
    $prevXmlErrors = libxml_use_internal_errors(true);
    $parsedSitemap = simplexml_load_string($sitemapContent);
    libxml_clear_errors();
    libxml_use_internal_errors($prevXmlErrors);
    if ($parsedSitemap === false) {
        throw new RuntimeException('Invalid XML syntax in root sitemap.xml.');
    }

    $manifestAbs = $root . '/site.webmanifest';
    $manifestContent = is_file($manifestAbs) ? file_get_contents($manifestAbs) : false;
    if ($manifestContent === false || trim($manifestContent) === '') {
        throw new RuntimeException('Missing or empty root site.webmanifest file.');
    }
    $manifestAssetRefs = extractManifestAssetReferences($manifestContent, $root);

    $cssMap = [];
    foreach ($bundles['css'] as $item) {
        $cssMap[$item['entry']] = $item;
    }

    $jsMap = [];
    foreach ($bundles['js'] as $item) {
        $jsMap[$item['entry']] = $item;
    }

    $htmlFiles = ['index.html', '404.html'];
    $transformedHtml = [];
    $htmlAssetRefs = [];

    foreach ($htmlFiles as $htmlRel) {
        $htmlAbs = $root . '/' . $htmlRel;
        if (!is_file($htmlAbs)) {
            throw new RuntimeException("Missing HTML entry file: {$htmlRel}");
        }

        $rawHtml = file_get_contents($htmlAbs);
        if ($rawHtml === false) {
            throw new RuntimeException("Failed to read HTML file: {$htmlRel}");
        }

        $updatedHtml = rewriteHtmlBundleReferences($rawHtml, $cssMap, $jsMap, $htmlRel);
        $transformedHtml[$htmlRel] = $updatedHtml;

        $refs = extractHtmlLocalAssetReferences($updatedHtml);
        foreach ($refs as $ref) {
            if (str_starts_with($ref, 'assets/css/') || str_starts_with($ref, 'assets/js/')) {
                throw new RuntimeException("Unbundled CSS/JS reference remains in {$htmlRel}: {$ref}");
            }

            if (!is_file($root . '/' . $ref)) {
                throw new RuntimeException("Missing asset referenced in {$htmlRel}: {$ref}");
            }

            if (!str_starts_with($ref, 'assets/build/')) {
                $htmlAssetRefs[] = $ref;
            }
        }
    }

    $cssAssetRefs = [];
    foreach ($bundles['css'] as $cssItem) {
        foreach ($cssItem['assets'] as $assetRel) {
            $cssAssetRefs[] = $assetRel;
        }
    }

    $jsAssetRefs = [];
    foreach ($bundles['js'] as $jsItem) {
        $bundlePaths = [$jsItem['output']];
        foreach ($jsItem['extraOutputs'] as $extra) {
            $bundlePaths[] = $extra['output'];
        }

        foreach ($bundlePaths as $bundleRel) {
            $jsCode = file_get_contents($root . '/' . $bundleRel);
            if ($jsCode === false) {
                continue;
            }
            foreach (extractJsMediaAssetReferences($jsCode) as $assetRel) {
                if (is_file($root . '/' . $assetRel)) {
                    $jsAssetRefs[] = $assetRel;
                }
            }
        }
    }

    $usedAssets = array_values(array_unique(array_merge($htmlAssetRefs, $cssAssetRefs, $jsAssetRefs, $manifestAssetRefs)));
    sort($usedAssets);
    $usedLookup = array_fill_keys($usedAssets, true);

    $allImages = listDirectoryFiles($root, 'assets/img');
    $allFonts = listDirectoryFiles($root, 'assets/fonts');

    $copiedImages = [];
    $skippedImages = [];
    foreach ($allImages as $imgRel) {
        if (isset($usedLookup[$imgRel])) {
            $copiedImages[] = $imgRel;
        } else {
            $skippedImages[] = $imgRel;
        }
    }

    $copiedFonts = [];
    $skippedFonts = [];
    foreach ($allFonts as $fontRel) {
        if (isset($usedLookup[$fontRel])) {
            $copiedFonts[] = $fontRel;
        } else {
            $skippedFonts[] = $fontRel;
        }
    }

    $distAbs = $root . '/dist';
    recreateDirectory($distAbs);

    copyFileToDist($htaccessAbs, $distAbs . '/.htaccess');
    copyFileToDist($llmsAbs, $distAbs . '/llms.txt');
    copyFileToDist($robotsAbs, $distAbs . '/robots.txt');
    copyFileToDist($sitemapAbs, $distAbs . '/sitemap.xml');
    copyFileToDist($manifestAbs, $distAbs . '/site.webmanifest');
    $copiedRootFiles = ['.htaccess', 'llms.txt', 'robots.txt', 'sitemap.xml', 'site.webmanifest'];

    foreach ($transformedHtml as $htmlRel => $content) {
        writeOutputFile($distAbs . '/' . $htmlRel, $content);
    }

    foreach ($bundles['css'] as $cssItem) {
        copyFileToDist($root . '/' . $cssItem['output'], $distAbs . '/' . $cssItem['output']);
    }

    foreach ($bundles['js'] as $jsItem) {
        copyFileToDist($root . '/' . $jsItem['output'], $distAbs . '/' . $jsItem['output']);
        foreach ($jsItem['extraOutputs'] as $extra) {
            copyFileToDist($root . '/' . $extra['output'], $distAbs . '/' . $extra['output']);
        }
    }

    foreach ($usedAssets as $assetRel) {
        copyFileToDist($root . '/' . $assetRel, $distAbs . '/' . $assetRel);
    }

    verifyDistIntegrity($distAbs, $htmlFiles, $bundles['css']);
    $stats = measureDirectory($distAbs);

    return [
        'distDir' => 'dist',
        'bundles' => $bundles,
        'copiedImages' => $copiedImages,
        'skippedImages' => $skippedImages,
        'copiedFonts' => $copiedFonts,
        'skippedFonts' => $skippedFonts,
        'copiedRootFiles' => $copiedRootFiles,
        'totalFiles' => $stats['files'],
        'totalBytes' => $stats['bytes'],
    ];
}

/**
 * Подменяет подключения исходных CSS и JS точек входа на собранные бандлы с ?v=хэшем.
 *
 * @param array<string, array<string, mixed>> $cssMap
 * @param array<string, array<string, mixed>> $jsMap
 */
function rewriteHtmlBundleReferences(string $html, array $cssMap, array $jsMap, string $htmlRel): string
{
    $cssHits = 0;
    foreach ($cssMap as $entryRel => $bundle) {
        $quotedEntry = preg_quote($entryRel, '/');
        $pattern = '/(<link\b[^>]*\bhref=["\']\/?)(?:\.\/)?' . $quotedEntry . '(?:\?[^"\']*)?(["\'][^>]*>)/i';
        $replaced = preg_replace(
            $pattern,
            '$1' . $bundle['output'] . '?v=' . $bundle['hash'] . '$2',
            $html,
            -1,
            $count
        );
        if ($replaced === null) {
            throw new RuntimeException("Regex failed while rewriting CSS link in {$htmlRel}");
        }
        $html = $replaced;
        $cssHits += $count;
    }

    $jsHits = 0;
    foreach ($jsMap as $entryRel => $bundle) {
        $quotedEntry = preg_quote($entryRel, '/');
        $pattern = '/(<script\b[^>]*\bsrc=["\']\/?)(?:\.\/)?' . $quotedEntry . '(?:\?[^"\']*)?(["\'][^>]*>)/i';
        $replaced = preg_replace(
            $pattern,
            '$1' . $bundle['output'] . '?v=' . $bundle['hash'] . '$2',
            $html,
            -1,
            $count
        );
        if ($replaced === null) {
            throw new RuntimeException("Regex failed while rewriting JS script in {$htmlRel}");
        }
        $html = $replaced;
        $jsHits += $count;
    }

    if ($cssHits === 0) {
        throw new RuntimeException("Failed to find CSS entry link to rewrite in {$htmlRel}");
    }
    if ($jsHits === 0) {
        throw new RuntimeException("Failed to find JS entry script to rewrite in {$htmlRel}");
    }

    return $html;
}

/**
 * Извлекает все локальные ссылки на ассеты из HTML-атрибутов.
 *
 * @return array<int, string>
 */
function extractHtmlLocalAssetReferences(string $html): array
{
    $refs = [];

    if (preg_match_all('/\b(?:src|href|poster|data-src)\s*=\s*"([^"]+)"/i', $html, $attrMatches) > 0) {
        foreach ($attrMatches[1] as $rawValue) {
            $normalized = normalizeLocalAssetReference($rawValue);
            if ($normalized !== null) {
                $refs[] = $normalized;
            }
        }
    }

    if (preg_match_all('/\bsrcset\s*=\s*"([^"]+)"/i', $html, $srcsetMatches) > 0) {
        foreach ($srcsetMatches[1] as $srcsetVal) {
            foreach (explode(',', $srcsetVal) as $candidate) {
                $parts = preg_split('/\s+/', trim($candidate));
                $url = $parts[0] ?? '';
                $normalized = normalizeLocalAssetReference($url);
                if ($normalized !== null) {
                    $refs[] = $normalized;
                }
            }
        }
    }

    if (preg_match_all('/<meta\b[^>]*\bcontent\s*=\s*"([^"]+)"/i', $html, $metaMatches) > 0) {
        foreach ($metaMatches[1] as $contentVal) {
            $normalized = normalizeLocalAssetReference($contentVal);
            if ($normalized !== null) {
                $refs[] = $normalized;
            }
        }
    }

    if (preg_match_all('/<script\b[^>]*type\s*=\s*"application\/ld\+json"[^>]*>(.*?)<\/script>/is', $html, $ldMatches) > 0) {
        foreach ($ldMatches[1] as $jsonText) {
            $quotedOrigin = preg_quote(SITE_ORIGIN, '#');
            if (preg_match_all('#' . $quotedOrigin . '/assets/[A-Za-z0-9._/\-]+#i', $jsonText, $urlMatches) > 0) {
                foreach ($urlMatches[0] as $assetUrl) {
                    $normalized = normalizeLocalAssetReference($assetUrl);
                    if ($normalized !== null) {
                        $refs[] = $normalized;
                    }
                }
            }
        }
    }

    return array_values(array_unique($refs));
}

/**
 * Извлекает и проверяет пути к иконкам из site.webmanifest.
 *
 * @return array<int, string>
 */
function extractManifestAssetReferences(string $manifestContent, string $projectRoot): array
{
    try {
        $data = json_decode($manifestContent, true, 512, JSON_THROW_ON_ERROR);
    } catch (JsonException $error) {
        throw new RuntimeException('Invalid JSON in site.webmanifest: ' . $error->getMessage());
    }

    if (!is_array($data)) {
        throw new RuntimeException('site.webmanifest root must be a JSON object.');
    }

    $refs = [];
    foreach ($data['icons'] ?? [] as $icon) {
        if (!is_array($icon) || !isset($icon['src']) || !is_string($icon['src'])) {
            continue;
        }
        $normalized = normalizeLocalAssetReference($icon['src']);
        if ($normalized === null) {
            continue;
        }
        if (!is_file($projectRoot . '/' . $normalized)) {
            throw new RuntimeException("Missing icon referenced in site.webmanifest: {$normalized}");
        }
        $refs[] = $normalized;
    }

    return array_values(array_unique($refs));
}

/**
 * Приводит локальную ссылку к проектному пути или возвращает null для внешних/якорных ссылок.
 */
function normalizeLocalAssetReference(string $rawUrl): ?string
{
    $url = trim($rawUrl);
    if ($url === '' || str_starts_with($url, '#')) {
        return null;
    }

    $originPrefix = SITE_ORIGIN . '/';
    if (stripos($url, $originPrefix) === 0) {
        $url = substr($url, strlen(SITE_ORIGIN));
    } elseif (preg_match('#^(?:[a-z][a-z0-9+.-]*:|//)#i', $url) === 1) {
        return null;
    }

    $queryOrHash = strcspn($url, '?#');
    if ($queryOrHash < strlen($url)) {
        $url = substr($url, 0, $queryOrHash);
    }

    if ($url === '') {
        return null;
    }

    $normalized = normalizeRelativePath($url);
    if (!str_starts_with($normalized, 'assets/')) {
        return null;
    }

    return $normalized;
}

/**
 * Ищет строковые упоминания медиа/графики/шрифтов в собранном JS (вне комментариев).
 *
 * @return array<int, string>
 */
function extractJsMediaAssetReferences(string $jsCode): array
{
    $withoutComments = stripJsCommentsOnly($jsCode);
    $refs = [];

    if (preg_match_all('#assets/(?:img|images|icons|media|fonts)/[A-Za-z0-9._/\-]+#', $withoutComments, $matches) > 0) {
        foreach ($matches[0] as $match) {
            $refs[] = normalizeRelativePath($match);
        }
    }

    return array_values(array_unique($refs));
}

/**
 * Удаляет JS-комментарии, не затрагивая строковые литералы.
 */
function stripJsCommentsOnly(string $code): string
{
    $len = strlen($code);
    $out = '';
    $state = 'code';

    for ($i = 0; $i < $len; $i++) {
        $ch = $code[$i];
        $next = $i + 1 < $len ? $code[$i + 1] : '';

        if ($state === 'line_comment') {
            if ($ch === "\n") {
                $state = 'code';
                $out .= $ch;
            }
            continue;
        }

        if ($state === 'block_comment') {
            if ($ch === '*' && $next === '/') {
                $i++;
                $state = 'code';
            } elseif ($ch === "\n") {
                $out .= "\n";
            }
            continue;
        }

        if ($state === 'single' || $state === 'double' || $state === 'template') {
            $out .= $ch;
            if ($ch === '\\' && $i + 1 < $len) {
                $i++;
                $out .= $code[$i];
                continue;
            }
            if (
                ($state === 'single' && $ch === "'")
                || ($state === 'double' && $ch === '"')
                || ($state === 'template' && $ch === '`')
            ) {
                $state = 'code';
            }
            continue;
        }

        if ($ch === '/' && $next === '/') {
            $i++;
            $state = 'line_comment';
            continue;
        }

        if ($ch === '/' && $next === '*') {
            $i++;
            $state = 'block_comment';
            continue;
        }

        if ($ch === "'") {
            $state = 'single';
        } elseif ($ch === '"') {
            $state = 'double';
        } elseif ($ch === '`') {
            $state = 'template';
        }

        $out .= $ch;
    }

    return $out;
}

/**
 * Возвращает отсортированный список файлов в директории относительно корня проекта.
 *
 * @return array<int, string>
 */
function listDirectoryFiles(string $projectRoot, string $relDir): array
{
    $dirAbs = $projectRoot . '/' . $relDir;
    if (!is_dir($dirAbs)) {
        return [];
    }

    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($dirAbs, FilesystemIterator::SKIP_DOTS)
    );

    $files = [];
    foreach ($iterator as $fileInfo) {
        if (!$fileInfo->isFile()) {
            continue;
        }
        $files[] = makeRelativePath($projectRoot, $fileInfo->getPathname());
    }

    sort($files);
    return $files;
}

/**
 * Удаляет папку (если есть) и создаёт её заново.
 */
function recreateDirectory(string $dirAbs): void
{
    if (is_dir($dirAbs)) {
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dirAbs, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );

        foreach ($iterator as $item) {
            $path = $item->getPathname();
            if ($item->isDir()) {
                if (!rmdir($path)) {
                    throw new RuntimeException("Failed to remove directory: {$path}");
                }
            } elseif (!unlink($path)) {
                throw new RuntimeException("Failed to remove file: {$path}");
            }
        }

        if (!rmdir($dirAbs)) {
            throw new RuntimeException("Failed to remove dist root: {$dirAbs}");
        }
    }

    if (!mkdir($dirAbs, 0775, true) && !is_dir($dirAbs)) {
        throw new RuntimeException("Failed to create dist directory: {$dirAbs}");
    }
}

/**
 * Копирует файл в dist/, создавая родительские директории.
 */
function copyFileToDist(string $srcAbs, string $dstAbs): void
{
    $dstDir = dirname($dstAbs);
    if (!is_dir($dstDir) && !mkdir($dstDir, 0775, true) && !is_dir($dstDir)) {
        throw new RuntimeException("Failed to create dist subdirectory: {$dstDir}");
    }

    if (!copy($srcAbs, $dstAbs)) {
        throw new RuntimeException("Failed to copy {$srcAbs} to {$dstAbs}");
    }
}

/**
 * Проверяет целостность собранной папки dist/.
 *
 * @param array<int, string> $htmlFiles
 * @param array<int, array<string, mixed>> $cssBundles
 */
function verifyDistIntegrity(string $distAbs, array $htmlFiles, array $cssBundles): void
{
    foreach (['.htaccess', 'llms.txt', 'robots.txt', 'sitemap.xml', 'site.webmanifest'] as $requiredFile) {
        $path = $distAbs . '/' . $requiredFile;
        if (!is_file($path) || trim((string) file_get_contents($path)) === '') {
            throw new RuntimeException("dist/ must contain a non-empty {$requiredFile}.");
        }
    }

    $distManifest = (string) file_get_contents($distAbs . '/site.webmanifest');
    extractManifestAssetReferences($distManifest, $distAbs);

    if (is_dir($distAbs . '/assets/css') || is_dir($distAbs . '/assets/js')) {
        throw new RuntimeException('dist/ must not contain unbundled assets/css or assets/js directories.');
    }

    foreach ($htmlFiles as $htmlRel) {
        $htmlContent = file_get_contents($distAbs . '/' . $htmlRel);
        if ($htmlContent === false) {
            throw new RuntimeException("Missing {$htmlRel} in dist/");
        }

        foreach (extractHtmlLocalAssetReferences($htmlContent) as $ref) {
            if (!is_file($distAbs . '/' . $ref)) {
                throw new RuntimeException("Missing file in dist/ referenced by {$htmlRel}: {$ref}");
            }
        }
    }

    foreach ($cssBundles as $cssItem) {
        $cssAbs = $distAbs . '/' . $cssItem['output'];
        $cssDirAbs = dirname($cssAbs);
        $cssContent = file_get_contents($cssAbs);
        if ($cssContent === false) {
            throw new RuntimeException("Missing CSS bundle in dist/: {$cssItem['output']}");
        }

        if (preg_match_all('/url\(\s*["\']?([^"\'\)]+)["\']?\s*\)/i', $cssContent, $matches) > 0) {
            foreach ($matches[1] as $rawUrl) {
                $url = trim($rawUrl);
                if (
                    $url === ''
                    || str_starts_with($url, '#')
                    || str_starts_with($url, '/')
                    || preg_match('#^(?:data:|blob:|https?:|//)#i', $url) === 1
                ) {
                    continue;
                }

                $suffixPos = strcspn($url, '?#');
                $clean = $suffixPos < strlen($url) ? substr($url, 0, $suffixPos) : $url;
                $targetAbs = normalizeFsPath($cssDirAbs . '/' . $clean);
                if (!is_file($targetAbs)) {
                    throw new RuntimeException("Missing asset in dist/ referenced by {$cssItem['output']}: {$clean}");
                }
            }
        }
    }
}

/**
 * Подсчитывает количество файлов и общий размер директории.
 *
 * @return array{files: int, bytes: int}
 */
function measureDirectory(string $dirAbs): array
{
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($dirAbs, FilesystemIterator::SKIP_DOTS)
    );

    $files = 0;
    $bytes = 0;
    foreach ($iterator as $item) {
        if ($item->isFile()) {
            $files++;
            $bytes += $item->getSize();
        }
    }

    return ['files' => $files, 'bytes' => $bytes];
}

if (isMainScript(__FILE__)) {
    $projectRoot = dirname(__DIR__);

    try {
        $report = buildDistribution($projectRoot);

        foreach ($report['bundles']['css'] as $item) {
            echo "[CSS]  {$item['output']}?v={$item['hash']} ({$item['bytes']} bytes)\n";
        }

        foreach ($report['bundles']['js'] as $item) {
            echo "[JS]   {$item['output']}?v={$item['hash']} ({$item['bytes']} bytes)\n";
        }

        $copiedImgCount = count($report['copiedImages']);
        $skippedImgCount = count($report['skippedImages']);
        $copiedFontCount = count($report['copiedFonts']);
        $kb = number_format($report['totalBytes'] / 1024, 1, '.', '');

        echo "[IMG]  Copied: {$copiedImgCount}, skipped unused: {$skippedImgCount}\n";
        foreach ($report['skippedImages'] as $skipped) {
            echo "       - skipped: {$skipped}\n";
        }

        echo "[FONT] Copied: {$copiedFontCount}\n";
        echo '[META] Copied: ' . implode(', ', $report['copiedRootFiles']) . "\n";
        echo "[DIST] Built {$report['totalFiles']} files ({$kb} KB) into {$report['distDir']}/\n";
    } catch (Throwable $error) {
        fwrite(STDERR, 'Distribution build failed: ' . $error->getMessage() . "\n");
        exit(1);
    }
}
