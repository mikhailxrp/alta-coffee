<?php

declare(strict_types=1);

/**
 * Сборщик CSS и JS ассетов проекта в assets/build/.
 * Запускается из CLI: php bin/build-assets.php.
 */

/**
 * Конфигурация точек входа для сборки по умолчанию.
 *
 * @return array{css: array<string, string>, js: array<string, string>}
 */
function getDefaultAssetBundles(): array
{
    return [
        'css' => [
            'assets/css/main.css' => 'assets/build/main.css',
            'assets/css/admin.css' => 'assets/build/admin.css',
            'assets/css/editor.css' => 'assets/build/editor.css',
        ],
        'js' => [
            'assets/js/main.js' => 'assets/build/main.js',
            'assets/js/admin.js' => 'assets/build/admin.js',
            'assets/js/editor.js' => 'assets/build/editor.js',
        ],
    ];
}

/**
 * Запускает сборку всех CSS и JS бандлов проекта.
 *
 * @param array{css?: array<string, string>, js?: array<string, string>}|null $bundles
 * @return array{
 *     css: array<int, array{entry: string, output: string, hash: string, bytes: int, sources: array<int, string>, assets: array<int, string>}>,
 *     js: array<int, array{entry: string, output: string, hash: string, bytes: int, sources: array<int, string>, extraOutputs: array<int, array{entry: string, output: string, hash: string, bytes: int}>}>
 * }
 */
function buildAllAssets(string $projectRoot, ?array $bundles = null): array
{
    $root = normalizeFsPath(realpath($projectRoot) ?: $projectRoot);
    $config = $bundles ?? getDefaultAssetBundles();

    $cssResults = [];
    foreach ($config['css'] ?? [] as $entry => $output) {
        $cssResults[] = buildCssBundle($root, $entry, $output);
    }

    $jsResults = [];
    foreach ($config['js'] ?? [] as $entry => $output) {
        $jsResults[] = buildJsBundle($root, $entry, $output);
    }

    return [
        'css' => $cssResults,
        'js' => $jsResults,
    ];
}

/**
 * Собирает CSS-точку входа: разворачивает @import, переписывает url(), удаляет комментарии.
 *
 * @return array{entry: string, output: string, hash: string, bytes: int, sources: array<int, string>, assets: array<int, string>}
 */
function buildCssBundle(string $projectRoot, string $entryRel, string $outputRel): array
{
    $entryRelNorm = normalizeRelativePath($entryRel);
    $outputRelNorm = normalizeRelativePath($outputRel);
    $outputDirRel = dirname($outputRelNorm);
    if ($outputDirRel === '.') {
        $outputDirRel = '';
    }

    $assetsRootAbs = normalizeFsPath($projectRoot . '/assets');
    $entryAbs = resolveProjectFile($projectRoot, $entryRelNorm, $assetsRootAbs, 'CSS entry');

    $sources = [];
    $referencedAssets = [];
    $stack = [];

    $bundledCss = processCssFile(
        $projectRoot,
        $assetsRootAbs,
        $entryAbs,
        $outputDirRel,
        $stack,
        $sources,
        $referencedAssets
    );

    $cleaned = normalizeCssWhitespace($bundledCss);
    if ($cleaned !== '' && !str_ends_with($cleaned, "\n")) {
        $cleaned .= "\n";
    }

    $outputAbs = $projectRoot . '/' . $outputRelNorm;
    writeOutputFile($outputAbs, $cleaned);

    return [
        'entry' => $entryRelNorm,
        'output' => $outputRelNorm,
        'hash' => substr(hash('sha256', $cleaned), 0, 10),
        'bytes' => strlen($cleaned),
        'sources' => array_values(array_unique($sources)),
        'assets' => array_values(array_unique($referencedAssets)),
    ];
}

/**
 * Рекурсивно обрабатывает один CSS-файл.
 *
 * @param array<string, bool> $stack
 * @param array<int, string> $sources
 * @param array<int, string> $referencedAssets
 */
function processCssFile(
    string $projectRoot,
    string $assetsRootAbs,
    string $fileAbs,
    string $outputDirRel,
    array &$stack,
    array &$sources,
    array &$referencedAssets
): string {
    $fileRel = makeRelativePath($projectRoot, $fileAbs);

    if (isset($stack[$fileAbs])) {
        throw new RuntimeException("Circular CSS @import detected: {$fileRel}");
    }

    $stack[$fileAbs] = true;
    $sources[] = $fileRel;

    $raw = file_get_contents($fileAbs);
    if ($raw === false) {
        throw new RuntimeException("Failed to read CSS file: {$fileRel}");
    }

    $raw = stripUtf8Bom($raw);
    $noComments = stripCssCommentsPreservingLines($raw);
    $fileDirAbs = dirname($fileAbs);

    $lines = preg_split('/\r\n|\r|\n/', $noComments);
    if ($lines === false) {
        throw new RuntimeException("Failed to split CSS lines: {$fileRel}");
    }

    $processedLines = [];
    foreach ($lines as $index => $line) {
        $lineNumber = $index + 1;
        $trimmed = trim($line);

        if (preg_match('/^@import\b/i', $trimmed) === 1) {
            $importTarget = parseCssImportStatement($trimmed, $fileRel, $lineNumber);
            $targetAbs = resolveCssLocalAsset($fileDirAbs, $assetsRootAbs, $importTarget, $fileRel, $lineNumber, '@import');
            $processedLines[] = processCssFile(
                $projectRoot,
                $assetsRootAbs,
                $targetAbs,
                $outputDirRel,
                $stack,
                $sources,
                $referencedAssets
            );
            continue;
        }

        $processedLines[] = rewriteCssUrls(
            $line,
            $projectRoot,
            $assetsRootAbs,
            $fileDirAbs,
            $outputDirRel,
            $fileRel,
            $lineNumber,
            $referencedAssets
        );
    }

    unset($stack[$fileAbs]);

    return implode("\n", $processedLines);
}

/**
 * Разбирает и валидирует @import в CSS.
 */
function parseCssImportStatement(string $statement, string $fileRel, int $lineNumber): string
{
    $urlPattern = '/^@import\s+(?:url\(\s*(["\']?)([^"\'\)]+)\1\s*\)|(["\'])([^"\']+)\3)\s*(.*?);$/i';
    if (preg_match($urlPattern, $statement, $matches) !== 1) {
        throw new RuntimeException("Unsupported CSS @import syntax in {$fileRel}:{$lineNumber}: {$statement}");
    }

    $target = trim($matches[2] !== '' ? $matches[2] : $matches[4]);
    $rest = trim($matches[5]);

    if ($rest !== '') {
        throw new RuntimeException("CSS @import with media/layer conditions is not allowed in {$fileRel}:{$lineNumber}: {$statement}");
    }

    if (
        $target === ''
        || str_starts_with($target, '/')
        || preg_match('#^(?:[a-z][a-z0-9+.-]*:|//)#i', $target) === 1
    ) {
        throw new RuntimeException("Absolute or external CSS @import is not allowed in {$fileRel}:{$lineNumber}: {$target}");
    }

    return $target;
}

/**
 * Переписывает относительные url(...) относительно папки билда и собирает используемые ассеты.
 *
 * @param array<int, string> $referencedAssets
 */
function rewriteCssUrls(
    string $line,
    string $projectRoot,
    string $assetsRootAbs,
    string $fileDirAbs,
    string $outputDirRel,
    string $fileRel,
    int $lineNumber,
    array &$referencedAssets
): string {
    if (stripos($line, 'url(') === false) {
        return $line;
    }

    $outputDirAbs = $outputDirRel === '' ? $projectRoot : $projectRoot . '/' . $outputDirRel;

    $result = preg_replace_callback(
        '/url\(\s*(["\']?)([^"\'\)]+)\1\s*\)/i',
        static function (array $matches) use (
            $projectRoot,
            $assetsRootAbs,
            $fileDirAbs,
            $outputDirAbs,
            $fileRel,
            $lineNumber,
            &$referencedAssets
        ): string {
            $quote = $matches[1];
            $rawUrl = trim($matches[2]);

            if (
                $rawUrl === ''
                || str_starts_with($rawUrl, '#')
                || str_starts_with($rawUrl, '/')
                || preg_match('#^(?:data:|blob:|https?:|//)#i', $rawUrl) === 1
            ) {
                return $matches[0];
            }

            $suffix = '';
            $cleanPath = $rawUrl;
            $suffixPos = strcspn($rawUrl, '?#');
            if ($suffixPos < strlen($rawUrl)) {
                $cleanPath = substr($rawUrl, 0, $suffixPos);
                $suffix = substr($rawUrl, $suffixPos);
            }

            if ($cleanPath === '') {
                return $matches[0];
            }

            $targetAbs = resolveCssLocalAsset($fileDirAbs, $assetsRootAbs, $cleanPath, $fileRel, $lineNumber, 'url()');
            $referencedAssets[] = makeRelativePath($projectRoot, $targetAbs);

            $rewritten = makeRelativePath($outputDirAbs, $targetAbs) . $suffix;
            $usedQuote = $quote !== '' ? $quote : "'";

            return "url({$usedQuote}{$rewritten}{$usedQuote})";
        },
        $line
    );

    if ($result === null) {
        throw new RuntimeException("Failed to rewrite CSS url() in {$fileRel}:{$lineNumber}");
    }

    return $result;
}

/**
 * Проверяет локальный путь из CSS и убеждается, что он внутри assets/ и существует.
 */
function resolveCssLocalAsset(
    string $baseDirAbs,
    string $assetsRootAbs,
    string $relPath,
    string $fileRel,
    int $lineNumber,
    string $context
): string {
    $candidate = normalizeFsPath($baseDirAbs . '/' . str_replace('\\', '/', $relPath));
    $resolved = realpath($candidate);
    if ($resolved === false || !is_file($resolved)) {
        throw new RuntimeException("Missing CSS {$context} target '{$relPath}' in {$fileRel}:{$lineNumber}");
    }

    $resolvedNorm = normalizeFsPath($resolved);
    if (!isPathInsideRoot($resolvedNorm, $assetsRootAbs)) {
        throw new RuntimeException("CSS {$context} path '{$relPath}' escapes assets/ in {$fileRel}:{$lineNumber}");
    }

    return $resolvedNorm;
}

/**
 * Удаляет CSS-комментарии, сохраняя строки в кавычках и переводы строк для точных номеров строк.
 */
function stripCssCommentsPreservingLines(string $css): string
{
    $len = strlen($css);
    $out = '';
    $inSingle = false;
    $inDouble = false;
    $inComment = false;

    for ($i = 0; $i < $len; $i++) {
        $ch = $css[$i];
        $next = $i + 1 < $len ? $css[$i + 1] : '';

        if ($inComment) {
            if ($ch === '*' && $next === '/') {
                $inComment = false;
                $i++;
            } elseif ($ch === "\n") {
                $out .= "\n";
            }
            continue;
        }

        if (!$inSingle && !$inDouble && $ch === '/' && $next === '*') {
            $inComment = true;
            $i++;
            continue;
        }

        if ($ch === '\\' && ($inSingle || $inDouble) && $i + 1 < $len) {
            $out .= $ch . $next;
            $i++;
            continue;
        }

        if ($ch === "'" && !$inDouble) {
            $inSingle = !$inSingle;
        } elseif ($ch === '"' && !$inSingle) {
            $inDouble = !$inDouble;
        }

        $out .= $ch;
    }

    return $out;
}

/**
 * Очищает лишние пустые строки в итоговом CSS.
 */
function normalizeCssWhitespace(string $css): string
{
    $lines = preg_split('/\r\n|\r|\n/', $css);
    if ($lines === false) {
        return trim($css);
    }

    $cleaned = [];
    $blankCount = 0;

    foreach ($lines as $line) {
        $rtrimmed = rtrim($line);
        if ($rtrimmed === '') {
            $blankCount++;
            if ($blankCount <= 1 && $cleaned !== []) {
                $cleaned[] = '';
            }
            continue;
        }

        $blankCount = 0;
        $cleaned[] = $rtrimmed;
    }

    while ($cleaned !== [] && end($cleaned) === '') {
        array_pop($cleaned);
    }

    return implode("\n", $cleaned);
}

/**
 * Собирает JS-точку входа: проверяет синтаксис импортов/экспортов,
 * выстраивает граф зависимостей и оборачивает каждый модуль в изолированную IIFE-область.
 *
 * @return array{entry: string, output: string, hash: string, bytes: int, sources: array<int, string>, extraOutputs: array<int, array{entry: string, output: string, hash: string, bytes: int}>}
 */
function buildJsBundle(string $projectRoot, string $entryRel, string $outputRel): array
{
    $entryRelNorm = normalizeRelativePath($entryRel);
    $outputRelNorm = normalizeRelativePath($outputRel);
    $jsRootAbs = normalizeFsPath($projectRoot . '/assets/js');
    $outputDirRel = dirname($outputRelNorm);
    if ($outputDirRel === '.') {
        $outputDirRel = '';
    }

    $entryAbs = resolveProjectFile($projectRoot, $entryRelNorm, $jsRootAbs, 'JS entry');

    $modules = [];
    $order = [];
    $stack = [];
    $lazyEntries = [];

    collectJsModuleGraph(
        $projectRoot,
        $jsRootAbs,
        $entryAbs,
        $stack,
        $modules,
        $order,
        $lazyEntries
    );

    $extraOutputs = [];
    foreach ($lazyEntries as $lazyAbs => $lazyKey) {
        $lazyRel = makeRelativePath($projectRoot, $lazyAbs);
        $lazyOutRel = $outputDirRel !== '' ? $outputDirRel . '/' . $lazyKey : $lazyKey;
        $lazyResult = buildJsBundle($projectRoot, $lazyRel, $lazyOutRel);
        $extraOutputs[] = [
            'entry' => $lazyResult['entry'],
            'output' => $lazyResult['output'],
            'hash' => $lazyResult['hash'],
            'bytes' => $lazyResult['bytes'],
        ];
        foreach ($lazyResult['extraOutputs'] as $nestedExtra) {
            $extraOutputs[] = $nestedExtra;
        }
    }

    $extraByEntry = [];
    foreach ($extraOutputs as $extra) {
        $extraByEntry[$extra['entry']] = $extra;
    }

    $chunks = [
        "'use strict';",
        'const __modules = Object.create(null);',
    ];

    foreach ($order as $moduleAbs) {
        $module = $modules[$moduleAbs];
        $isEntry = $moduleAbs === $entryAbs;
        $transformedBody = transformJsModuleBody($module, $modules, $extraByEntry, $projectRoot, $outputDirRel);

        if ($isEntry) {
            $chunks[] = "// Entry: {$module['rel']}";
            $chunks[] = "(() => {\n" . indentCode($transformedBody) . "\n})();";
        } else {
            $moduleId = $module['id'];
            $exportLines = [];
            foreach ($module['exports'] as $exportName) {
                $exportLines[] = "    __exports.{$exportName} = {$exportName};";
            }
            $exportsBlock = $exportLines === [] ? '' : "\n" . implode("\n", $exportLines);

            $chunks[] = "// Module: {$module['rel']}";
            $chunks[] = "__modules['{$moduleId}'] = (() => {\n"
                . "    const __exports = Object.create(null);\n"
                . indentCode($transformedBody)
                . $exportsBlock . "\n"
                . "    return __exports;\n"
                . "})();";
        }
    }

    $bundledJs = implode("\n\n", $chunks) . "\n";
    $outputAbs = $projectRoot . '/' . $outputRelNorm;
    writeOutputFile($outputAbs, $bundledJs);

    $sources = [];
    foreach ($order as $moduleAbs) {
        $sources[] = $modules[$moduleAbs]['rel'];
    }

    return [
        'entry' => $entryRelNorm,
        'output' => $outputRelNorm,
        'hash' => substr(hash('sha256', $bundledJs), 0, 10),
        'bytes' => strlen($bundledJs),
        'sources' => $sources,
        'extraOutputs' => $extraOutputs,
    ];
}

/**
 * Рекурсивно обходит граф JS-модулей в глубину (топологический порядок).
 *
 * @param array<string, bool> $stack
 * @param array<string, array<string, mixed>> $modules
 * @param array<int, string> $order
 * @param array<string, string> $lazyEntries
 */
function collectJsModuleGraph(
    string $projectRoot,
    string $jsRootAbs,
    string $fileAbs,
    array &$stack,
    array &$modules,
    array &$order,
    array &$lazyEntries
): void {
    $fileRel = makeRelativePath($projectRoot, $fileAbs);

    if (isset($stack[$fileAbs])) {
        throw new RuntimeException("Circular JS import detected: {$fileRel}");
    }

    if (isset($modules[$fileAbs])) {
        return;
    }

    $stack[$fileAbs] = true;
    $parsed = parseJsModule($projectRoot, $jsRootAbs, $fileAbs);

    foreach ($parsed['imports'] as $importInfo) {
        collectJsModuleGraph(
            $projectRoot,
            $jsRootAbs,
            $importInfo['targetAbs'],
            $stack,
            $modules,
            $order,
            $lazyEntries
        );
    }

    foreach ($parsed['lazyImports'] as $lazyInfo) {
        $lazyTargetAbs = $lazyInfo['targetAbs'];
        if (!isset($lazyEntries[$lazyTargetAbs])) {
            $lazyEntries[$lazyTargetAbs] = 'lazy-' . basename($lazyTargetAbs);
        }
    }

    unset($stack[$fileAbs]);
    $modules[$fileAbs] = $parsed;
    $order[] = $fileAbs;
}

/**
 * Разбирает JS-модуль, проверяет разрешённый синтаксис import/export и находит смещения замен.
 *
 * @return array{
 *     abs: string,
 *     rel: string,
 *     id: string,
 *     raw: string,
 *     imports: array<int, array{start: int, length: int, specifiers: array<int, string>, targetAbs: string, targetId: string}>,
 *     exports: array<int, string>,
 *     exportStrips: array<int, array{start: int, length: int}>,
 *     lazyImports: array<int, array{start: int, length: int, targetAbs: string, targetRel: string}>
 * }
 */
function parseJsModule(string $projectRoot, string $jsRootAbs, string $fileAbs): array
{
    $fileRel = makeRelativePath($projectRoot, $fileAbs);
    $raw = file_get_contents($fileAbs);
    if ($raw === false) {
        throw new RuntimeException("Failed to read JS file: {$fileRel}");
    }

    $raw = stripUtf8Bom($raw);
    $raw = str_replace(["\r\n", "\r"], "\n", $raw);
    $masked = maskJsNonCode($raw);

    validateForbiddenJsSyntax($raw, $masked, $fileRel);

    $fileDirAbs = dirname($fileAbs);
    $imports = [];
    $exportStrips = [];
    $exports = [];
    $lazyImports = [];

    // 1. Статические import'ы с начала строки: import { a, b as c } from './x.js'; или import './x.js';
    $importPattern = '/^[ \t]*import\s+(?:\{([^}]*)\}\s+from\s+|(?=[\'"]))([\'"])([^\'"]+)\2\s*;?[ \t\r]*$/m';
    if (preg_match_all($importPattern, $masked, $matches, PREG_OFFSET_CAPTURE) > 0) {
        foreach ($matches[0] as $idx => $fullMatch) {
            $offset = $fullMatch[1];
            $length = strlen($fullMatch[0]);
            $origSlice = substr($raw, $offset, $length);

            if (preg_match('/^[ \t]*import\s+(?:\{([^}]*)\}\s+from\s+)?([\'"])([^\'"]+)\2\s*;?[ \t\r]*$/', $origSlice, $origParts) !== 1) {
                $line = offsetToLineNumber($raw, $offset);
                throw new RuntimeException("Unsupported JS import syntax in {$fileRel}:{$line}");
            }

            $specifierBlock = $origParts[1];
            $importPath = trim($origParts[3]);
            $line = offsetToLineNumber($raw, $offset);
            $targetAbs = resolveJsLocalModule($fileDirAbs, $jsRootAbs, $importPath, $fileRel, $line);

            $specifiers = [];
            if ($specifierBlock !== '') {
                foreach (explode(',', $specifierBlock) as $part) {
                    $item = trim($part);
                    if ($item === '') {
                        continue;
                    }
                    if (preg_match('/^([A-Za-z_$][A-Za-z0-9_$]*)\s+as\s+([A-Za-z_$][A-Za-z0-9_$]*)$/', $item, $aliasMatch) === 1) {
                        $specifiers[] = "{$aliasMatch[1]}: {$aliasMatch[2]}";
                    } elseif (preg_match('/^[A-Za-z_$][A-Za-z0-9_$]*$/', $item) === 1) {
                        $specifiers[] = $item;
                    } else {
                        throw new RuntimeException("Unsupported JS import specifier '{$item}' in {$fileRel}:{$line}");
                    }
                }
            }

            $imports[] = [
                'start' => $offset,
                'length' => $length,
                'specifiers' => $specifiers,
                'targetAbs' => $targetAbs,
                'targetId' => makeRelativePath($jsRootAbs, $targetAbs),
            ];
        }
    }

    // Проверяем, не осталось ли неразобранных static import'ов с начала строки
    if (preg_match_all('/^[ \t]*import\b(?![ \t]*\()/m', $masked, $leftoverImports, PREG_OFFSET_CAPTURE) > 0) {
        $importedStarts = array_column($imports, 'start');
        foreach ($leftoverImports[0] as $match) {
            if (!in_array($match[1], $importedStarts, true)) {
                $line = offsetToLineNumber($raw, $match[1]);
                throw new RuntimeException("Unsupported JS import form in {$fileRel}:{$line}");
            }
        }
    }

    // 2. Экспорты с начала строки: export function / export async function / export const / export class
    $exportPattern = '/^[ \t]*(export[ \t]+)(?:(async[ \t]+function|function|const|class)[ \t]+([A-Za-z_$][A-Za-z0-9_$]*))/m';
    if (preg_match_all($exportPattern, $masked, $expMatches, PREG_OFFSET_CAPTURE) > 0) {
        foreach ($expMatches[1] as $idx => $exportKeywordMatch) {
            $exportStrips[] = [
                'start' => $exportKeywordMatch[1],
                'length' => strlen($exportKeywordMatch[0]),
            ];
            $exports[] = $expMatches[3][$idx][0];
        }
    }

    // Проверяем, не осталось ли неразобранных export'ов с начала строки
    if (preg_match_all('/^[ \t]*export\b/m', $masked, $leftoverExports, PREG_OFFSET_CAPTURE) > 0) {
        $exportStarts = [];
        foreach ($expMatches[0] ?? [] as $m) {
            $exportStarts[] = $m[1];
        }
        foreach ($leftoverExports[0] as $match) {
            if (!in_array($match[1], $exportStarts, true)) {
                $line = offsetToLineNumber($raw, $match[1]);
                throw new RuntimeException("Unsupported JS export form in {$fileRel}:{$line}");
            }
        }
    }

    // 3. Ленивый import('./path.js') со строковым литералом
    if (preg_match_all('/\bimport\s*\(/', $masked, $dynMatches, PREG_OFFSET_CAPTURE) > 0) {
        foreach ($dynMatches[0] as $dynMatch) {
            $callStart = $dynMatch[1];
            $afterParen = $callStart + strlen($dynMatch[0]);
            $line = offsetToLineNumber($raw, $callStart);

            $restOrig = substr($raw, $afterParen);
            if (preg_match('/^\s*([\'"])([^\'"]+)\1\s*\)/', $restOrig, $litMatch) !== 1) {
                throw new RuntimeException("Dynamic import() with non-literal argument is not allowed in {$fileRel}:{$line}");
            }

            $lazyPath = trim($litMatch[2]);
            $targetAbs = resolveJsLocalModule($fileDirAbs, $jsRootAbs, $lazyPath, $fileRel, $line);

            $lazyImports[] = [
                'start' => $callStart,
                'length' => strlen($dynMatch[0]) + strlen($litMatch[0]),
                'targetAbs' => $targetAbs,
                'targetRel' => makeRelativePath($projectRoot, $targetAbs),
            ];
        }
    }

    return [
        'abs' => $fileAbs,
        'rel' => $fileRel,
        'id' => makeRelativePath($jsRootAbs, $fileAbs),
        'raw' => $raw,
        'imports' => $imports,
        'exports' => array_values(array_unique($exports)),
        'exportStrips' => $exportStrips,
        'lazyImports' => $lazyImports,
    ];
}

/**
 * Проверяет запрещённые формы import/export согласно docs/specs/js.md.
 */
function validateForbiddenJsSyntax(string $raw, string $masked, string $fileRel): void
{
    $checks = [
        '/\bimport\.meta\b/' => 'import.meta is not supported',
        '/^[ \t]*export\s+default\b/m' => 'export default is not supported',
        '/^[ \t]*export\s*\{/m' => 'export { ... } is not supported',
        '/^[ \t]*export\s+\*\s+from\b/m' => 'export * from is not supported',
        '/^[ \t]*export\s+(?:let|var)\b/m' => 'export let/var is not supported',
        '/^[ \t]*import\s+\*\s+as\b/m' => 'import * as is not supported',
        '/^[ \t]*import\s+[A-Za-z_$][A-Za-z0-9_$]*\s+from\b/m' => 'default import is not supported',
    ];

    foreach ($checks as $pattern => $message) {
        if (preg_match($pattern, $masked, $match, PREG_OFFSET_CAPTURE) === 1) {
            $line = offsetToLineNumber($raw, $match[0][1]);
            throw new RuntimeException("{$message} in {$fileRel}:{$line}");
        }
    }
}

/**
 * Применяет замены import / export / lazy import по точным смещениям в исходном тексте модуля.
 *
 * @param array<string, mixed> $module
 * @param array<string, array<string, mixed>> $modules
 * @param array<string, array{entry: string, output: string, hash: string, bytes: int}> $extraByEntry
 */
function transformJsModuleBody(
    array $module,
    array $modules,
    array $extraByEntry,
    string $projectRoot,
    string $outputDirRel
): string {
    $replacements = [];

    foreach ($module['imports'] as $importInfo) {
        if ($importInfo['specifiers'] === []) {
            $replacement = '';
        } else {
            $targetModule = $modules[$importInfo['targetAbs']];
            $specList = implode(', ', $importInfo['specifiers']);
            $replacement = "const { {$specList} } = __modules['{$targetModule['id']}'];";
        }

        $replacements[] = [
            'start' => $importInfo['start'],
            'length' => $importInfo['length'],
            'text' => $replacement,
        ];
    }

    foreach ($module['exportStrips'] as $stripInfo) {
        $replacements[] = [
            'start' => $stripInfo['start'],
            'length' => $stripInfo['length'],
            'text' => '',
        ];
    }

    foreach ($module['lazyImports'] as $lazyInfo) {
        $extra = $extraByEntry[$lazyInfo['targetRel']] ?? null;
        if ($extra === null) {
            throw new RuntimeException("Missing lazy bundle output for {$lazyInfo['targetRel']}");
        }

        $outputDirAbs = $outputDirRel === '' ? $projectRoot : $projectRoot . '/' . $outputDirRel;
        $lazyOutAbs = $projectRoot . '/' . $extra['output'];
        $lazyFromOutput = makeRelativePath($outputDirAbs, $lazyOutAbs);
        if (!str_starts_with($lazyFromOutput, '.')) {
            $lazyFromOutput = './' . $lazyFromOutput;
        }

        $replacements[] = [
            'start' => $lazyInfo['start'],
            'length' => $lazyInfo['length'],
            'text' => "import('{$lazyFromOutput}?v={$extra['hash']}')",
        ];
    }

    usort(
        $replacements,
        static fn(array $a, array $b): int => $b['start'] <=> $a['start']
    );

    $code = $module['raw'];
    foreach ($replacements as $edit) {
        $code = substr_replace($code, $edit['text'], $edit['start'], $edit['length']);
    }

    return trim($code);
}

/**
 * Маскирует содержимое строковых литералов, шаблонных строк (с учётом ${...}) и комментариев
 * пробелами с сохранением точной длины и всех символов новой строки.
 */
function maskJsNonCode(string $code): string
{
    $len = strlen($code);
    $out = $code;
    $state = 'code'; // code | line_comment | block_comment | single | double | template
    $templateBraces = [];

    for ($i = 0; $i < $len; $i++) {
        $ch = $code[$i];
        $next = $i + 1 < $len ? $code[$i + 1] : '';

        if ($state === 'line_comment') {
            if ($ch === "\n") {
                $state = 'code';
            } else {
                $out[$i] = ' ';
            }
            continue;
        }

        if ($state === 'block_comment') {
            if ($ch === '*' && $next === '/') {
                $out[$i] = ' ';
                $out[$i + 1] = ' ';
                $i++;
                $state = 'code';
            } elseif ($ch !== "\n") {
                $out[$i] = ' ';
            }
            continue;
        }

        if ($state === 'single' || $state === 'double') {
            if ($ch === '\\' && $i + 1 < $len) {
                $out[$i] = ' ';
                $i++;
                if ($code[$i] !== "\n") {
                    $out[$i] = ' ';
                }
                continue;
            }
            if (($state === 'single' && $ch === "'") || ($state === 'double' && $ch === '"')) {
                $state = 'code';
                continue;
            }
            if ($ch !== "\n") {
                $out[$i] = ' ';
            }
            continue;
        }

        if ($state === 'template') {
            if ($ch === '\\' && $i + 1 < $len) {
                $out[$i] = ' ';
                $i++;
                if ($code[$i] !== "\n") {
                    $out[$i] = ' ';
                }
                continue;
            }
            if ($ch === '$' && $next === '{') {
                $out[$i] = ' ';
                $out[$i + 1] = ' ';
                $i++;
                $templateBraces[] = 1;
                $state = 'code';
                continue;
            }
            if ($ch === '`') {
                $state = 'code';
                continue;
            }
            if ($ch !== "\n") {
                $out[$i] = ' ';
            }
            continue;
        }

        // $state === 'code'
        if ($ch === '/' && $next === '/') {
            $out[$i] = ' ';
            $out[$i + 1] = ' ';
            $i++;
            $state = 'line_comment';
            continue;
        }

        if ($ch === '/' && $next === '*') {
            $out[$i] = ' ';
            $out[$i + 1] = ' ';
            $i++;
            $state = 'block_comment';
            continue;
        }

        if ($ch === "'") {
            $state = 'single';
            continue;
        }

        if ($ch === '"') {
            $state = 'double';
            continue;
        }

        if ($ch === '`') {
            $state = 'template';
            continue;
        }

        if ($templateBraces !== []) {
            $lastIdx = count($templateBraces) - 1;
            if ($ch === '{') {
                $templateBraces[$lastIdx]++;
            } elseif ($ch === '}') {
                $templateBraces[$lastIdx]--;
                if ($templateBraces[$lastIdx] === 0) {
                    array_pop($templateBraces);
                    $out[$i] = ' ';
                    $state = 'template';
                }
            }
        }
    }

    return $out;
}

/**
 * Проверяет и резолвит относительный путь к JS-модулю внутри assets/js/.
 */
function resolveJsLocalModule(
    string $baseDirAbs,
    string $jsRootAbs,
    string $relPath,
    string $fileRel,
    int $lineNumber
): string {
    if (
        $relPath === ''
        || str_starts_with($relPath, '/')
        || preg_match('#^(?:[a-z][a-z0-9+.-]*:|//)#i', $relPath) === 1
    ) {
        throw new RuntimeException("Absolute or external JS import '{$relPath}' is not allowed in {$fileRel}:{$lineNumber}");
    }

    $candidate = normalizeFsPath($baseDirAbs . '/' . str_replace('\\', '/', $relPath));
    $resolved = realpath($candidate);
    if ($resolved === false || !is_file($resolved)) {
        throw new RuntimeException("Missing JS module '{$relPath}' imported in {$fileRel}:{$lineNumber}");
    }

    $resolvedNorm = normalizeFsPath($resolved);
    if (!isPathInsideRoot($resolvedNorm, $jsRootAbs)) {
        throw new RuntimeException("JS import '{$relPath}' escapes assets/js/ in {$fileRel}:{$lineNumber}");
    }

    return $resolvedNorm;
}

/**
 * Отступ кода на 4 пробела для читаемого вывода внутри IIFE.
 */
function indentCode(string $code): string
{
    if ($code === '') {
        return '';
    }

    $lines = explode("\n", $code);
    foreach ($lines as &$line) {
        if ($line !== '') {
            $line = '    ' . $line;
        }
    }

    return implode("\n", $lines);
}

/**
 * Возвращает номер строки (1-based) по смещению в тексте.
 */
function offsetToLineNumber(string $text, int $offset): int
{
    return substr_count(substr($text, 0, $offset), "\n") + 1;
}

/**
 * Снимает UTF-8 BOM, если присутствует.
 */
function stripUtf8Bom(string $content): string
{
    return str_starts_with($content, "\xEF\xBB\xBF") ? substr($content, 3) : $content;
}

/**
 * Проверяет и резолвит файл проекта в заданной корневой директории.
 */
function resolveProjectFile(string $projectRoot, string $relPath, string $allowedRootAbs, string $label): string
{
    $candidate = normalizeFsPath($projectRoot . '/' . $relPath);
    $resolved = realpath($candidate);
    if ($resolved === false || !is_file($resolved)) {
        throw new RuntimeException("{$label} file not found: {$relPath}");
    }

    $resolvedNorm = normalizeFsPath($resolved);
    if (!isPathInsideRoot($resolvedNorm, $allowedRootAbs)) {
        throw new RuntimeException("{$label} escapes allowed directory: {$relPath}");
    }

    return $resolvedNorm;
}

/**
 * Записывает файл, создавая недостающие директории.
 */
function writeOutputFile(string $pathAbs, string $content): void
{
    $dir = dirname($pathAbs);
    if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
        throw new RuntimeException("Failed to create directory: {$dir}");
    }

    if (file_put_contents($pathAbs, $content) === false) {
        throw new RuntimeException("Failed to write file: {$pathAbs}");
    }
}

/**
 * Нормализует разделители пути к '/'.
 */
function normalizeFsPath(string $path): string
{
    $norm = str_replace('\\', '/', $path);
    $parts = [];
    $prefix = '';

    if (preg_match('#^[A-Za-z]:/#', $norm) === 1) {
        $prefix = substr($norm, 0, 3);
        $norm = substr($norm, 3);
    } elseif (str_starts_with($norm, '/')) {
        $prefix = '/';
        $norm = substr($norm, 1);
    }

    foreach (explode('/', $norm) as $segment) {
        if ($segment === '' || $segment === '.') {
            continue;
        }
        if ($segment === '..') {
            if ($parts !== [] && end($parts) !== '..') {
                array_pop($parts);
            } elseif ($prefix === '') {
                $parts[] = '..';
            }
            continue;
        }
        $parts[] = $segment;
    }

    return $prefix . implode('/', $parts);
}

/**
 * Нормализует относительный путь проекта (без ведущего './' или '/').
 */
function normalizeRelativePath(string $path): string
{
    $norm = ltrim(normalizeFsPath($path), '/');
    return preg_replace('#^(?:\./)+#', '', $norm) ?? $norm;
}

/**
 * Проверяет, находится ли путь внутри корневой директории.
 */
function isPathInsideRoot(string $pathNorm, string $rootNorm): bool
{
    $root = rtrim($rootNorm, '/');
    if (PHP_OS_FAMILY === 'Windows') {
        return stripos($pathNorm, $root . '/') === 0 || strcasecmp($pathNorm, $root) === 0;
    }

    return str_starts_with($pathNorm, $root . '/') || $pathNorm === $root;
}

/**
 * Строит относительный путь от $fromDir к $toPath с прямыми слешами.
 */
function makeRelativePath(string $fromDir, string $toPath): string
{
    $fromParts = explode('/', rtrim(normalizeFsPath($fromDir), '/'));
    $toParts = explode('/', rtrim(normalizeFsPath($toPath), '/'));

    $common = 0;
    $maxCommon = min(count($fromParts), count($toParts));
    while ($common < $maxCommon) {
        $same = PHP_OS_FAMILY === 'Windows'
            ? strcasecmp($fromParts[$common], $toParts[$common]) === 0
            : $fromParts[$common] === $toParts[$common];
        if (!$same) {
            break;
        }
        $common++;
    }

    $upCount = count($fromParts) - $common;
    $relParts = array_merge(
        array_fill(0, $upCount, '..'),
        array_slice($toParts, $common)
    );

    return $relParts === [] ? '.' : implode('/', $relParts);
}

function isMainScript(string $file): bool
{
    if (PHP_SAPI !== 'cli') {
        return false;
    }

    $script = normalizeFsPath(realpath($_SERVER['SCRIPT_FILENAME'] ?? '') ?: '');
    $current = normalizeFsPath(realpath($file) ?: $file);

    return PHP_OS_FAMILY === 'Windows'
        ? strcasecmp($script, $current) === 0
        : $script === $current;
}

if (isMainScript(__FILE__)) {
    $projectRoot = dirname(__DIR__);

    try {
        $results = buildAllAssets($projectRoot);

        foreach ($results['css'] as $item) {
            $count = count($item['sources']);
            echo "[CSS] {$item['entry']} -> {$item['output']}?v={$item['hash']} ({$item['bytes']} bytes, {$count} files)\n";
        }

        foreach ($results['js'] as $item) {
            $count = count($item['sources']);
            echo "[JS]  {$item['entry']} -> {$item['output']}?v={$item['hash']} ({$item['bytes']} bytes, {$count} modules)\n";
            foreach ($item['extraOutputs'] as $extra) {
                echo "[JS+] {$extra['entry']} -> {$extra['output']}?v={$extra['hash']} ({$extra['bytes']} bytes)\n";
            }
        }
    } catch (Throwable $error) {
        fwrite(STDERR, 'Asset build failed: ' . $error->getMessage() . "\n");
        exit(1);
    }
}
