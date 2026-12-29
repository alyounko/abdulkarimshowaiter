#!/usr/bin/env php
<?php

declare(strict_types=1);

/**
 * Pre-upload InfinityFree deploy bundle verifier.
 *
 * Usage:
 *   php scripts/verify-infinityfree-bundle.php [<target-dir>] [--exclude-dev-vendor] [--max-inodes=15000]
 */
const MAX_WEB_CODE_BYTES = 1_000_000;
const MAX_HTACCESS_BYTES = 10_000;
const MAX_FILE_BYTES = 10_000_000;
const DEFAULT_MAX_INODES = 15_000;

/** @var list<string> */
const WEB_CODE_EXTENSIONS = ['php', 'js', 'html'];

/** @var list<string> */
const FORBIDDEN_EXTENSIONS = ['m4a', 'wav', 'doc'];

/** @var list<string> */
const ALWAYS_SKIPPED_TOP_LEVEL_DIRS = [
    '.git',
    '.github',
    'node_modules',
    'tests',
    'docs',
    '.idea',
    '.vscode',
    '.fleet',
    '.nova',
    '.zed',
];

/** @var list<string> */
const ALWAYS_SKIPPED_TOP_LEVEL_FILES = [
    '.env',
    '.env.backup',
    '.env.production',
    '.phpunit.result.cache',
    '.ftp-deploy-sync-state.json',
];

/**
 * @param  list<string>  $argv
 * @return array{targetDir: string, excludeDevVendor: bool, maxInodes: int}
 */
function parseCliArguments(array $argv): array
{
    $targetDir = dirname(__DIR__);
    $excludeDevVendor = false;
    $maxInodes = DEFAULT_MAX_INODES;

    foreach (array_slice($argv, 1) as $arg) {
        if ($arg === '--exclude-dev-vendor') {
            $excludeDevVendor = true;

            continue;
        }

        if (str_starts_with($arg, '--max-inodes=')) {
            $parsed = (int) substr($arg, strlen('--max-inodes='));
            if ($parsed <= 0) {
                fwrite(STDERR, "Invalid --max-inodes value: {$arg}\n");
                exit(2);
            }
            $maxInodes = $parsed;

            continue;
        }

        if (str_starts_with($arg, '--')) {
            fwrite(STDERR, "Unknown option: {$arg}\n");
            exit(2);
        }

        $targetDir = $arg;
    }

    return [
        'targetDir' => $targetDir,
        'excludeDevVendor' => $excludeDevVendor,
        'maxInodes' => $maxInodes,
    ];
}

/**
 * Load dev-only Composer package relative paths (vendor/<org>/<pkg>) from composer.lock.
 *
 * @return array<string, true>
 */
function loadDevVendorPaths(string $rootDir): array
{
    $lockPath = $rootDir.DIRECTORY_SEPARATOR.'composer.lock';
    if (! is_file($lockPath)) {
        return [];
    }

    $decoded = json_decode((string) file_get_contents($lockPath), true);
    if (! is_array($decoded) || ! isset($decoded['packages-dev']) || ! is_array($decoded['packages-dev'])) {
        return [];
    }

    $paths = ['vendor/bin' => true];
    foreach ($decoded['packages-dev'] as $package) {
        if (is_array($package) && isset($package['name']) && is_string($package['name'])) {
            $paths['vendor/'.$package['name']] = true;
        }
    }

    return $paths;
}

function normalizeRelativePath(string $rootDir, string $absolutePath): string
{
    $normalizedRoot = rtrim(str_replace('\\', '/', $rootDir), '/');
    $normalizedPath = str_replace('\\', '/', $absolutePath);

    if (str_starts_with($normalizedPath, $normalizedRoot.'/')) {
        return substr($normalizedPath, strlen($normalizedRoot) + 1);
    }

    return ltrim($normalizedPath, '/');
}

/**
 * @param  array<string, true>  $devVendorPaths
 */
function shouldSkipPath(string $relativePath, bool $isDir, bool $excludeDevVendor, array $devVendorPaths): bool
{
    $topLevel = explode('/', $relativePath, 2)[0];

    if ($isDir && in_array($topLevel, ALWAYS_SKIPPED_TOP_LEVEL_DIRS, true)) {
        return true;
    }

    if (! $isDir && $relativePath === $topLevel && in_array($topLevel, ALWAYS_SKIPPED_TOP_LEVEL_FILES, true)) {
        return true;
    }

    if (! $excludeDevVendor) {
        return false;
    }

    if ($relativePath === 'storage/framework/cache/phpstan' || str_starts_with($relativePath, 'storage/framework/cache/phpstan/')) {
        return true;
    }

    if ($relativePath === 'storage/logs' || str_starts_with($relativePath, 'storage/logs/')) {
        return true;
    }

    if (in_array($relativePath, ['database/database.sqlite', 'database/database.sqlite-shm', 'database/database.sqlite-wal'], true)) {
        return true;
    }

    foreach (array_keys($devVendorPaths) as $devPath) {
        if ($relativePath === $devPath || str_starts_with($relativePath, $devPath.'/')) {
            return true;
        }
    }

    return false;
}

function detectForbiddenEntry(string $relativePath, bool $isDir): ?string
{
    $basename = basename($relativePath);

    if (str_contains($relativePath, 'وذو')) {
        return "Forbidden stray file/directory detected: {$relativePath}";
    }

    if (preg_match('#(^|/)js/pdfjs(/|$)#i', $relativePath) === 1) {
        return "Forbidden unused PDF.js asset detected: {$relativePath}";
    }

    if ($isDir) {
        return null;
    }

    if (preg_match('/\.sqlite([0-9a-zA-Z_-]*)?$/i', $basename) === 1) {
        return "Forbidden SQLite database artifact detected: {$relativePath}";
    }

    if (strcasecmp($relativePath, 'data/contact-messages.txt') === 0 || strcasecmp($basename, 'contact-messages.txt') === 0) {
        return "Forbidden legacy contact messages log detected: {$relativePath}";
    }

    $extension = strtolower(pathinfo($basename, PATHINFO_EXTENSION));
    if (in_array($extension, FORBIDDEN_EXTENSIONS, true)) {
        return "Forbidden non-live media/document extension (.{$extension}) detected: {$relativePath}";
    }

    return null;
}

/**
 * @param  list<string>  $violations
 */
function checkRequiredArtifacts(string $rootDir, array &$violations): void
{
    foreach (['.htaccess', 'public/.htaccess', 'public/build/manifest.json'] as $requiredFile) {
        $fullPath = $rootDir.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $requiredFile);
        if (! is_file($fullPath)) {
            $violations[] = "Missing required deploy artifact: {$requiredFile}";
        }
    }
}

/**
 * @param  list<string>  $violations
 */
function checkCacheHygiene(string $rootDir, array &$violations): void
{
    $cachedConfig = $rootDir.DIRECTORY_SEPARATOR.'bootstrap'.DIRECTORY_SEPARATOR.'cache'.DIRECTORY_SEPARATOR.'config.php';
    if (is_file($cachedConfig)) {
        $violations[] = 'Cached bootstrap/cache/config.php must not be deployed (run php artisan optimize:clear).';
    }

    $viteHotFile = $rootDir.DIRECTORY_SEPARATOR.'public'.DIRECTORY_SEPARATOR.'hot';
    if (is_file($viteHotFile)) {
        $violations[] = 'Vite dev-server file public/hot must not be deployed (remove it and run npm run build).';
    }

    $viewsDir = $rootDir.DIRECTORY_SEPARATOR.'storage'.DIRECTORY_SEPARATOR.'framework'.DIRECTORY_SEPARATOR.'views';
    if (! is_dir($viewsDir)) {
        return;
    }

    $entries = scandir($viewsDir);
    if (! is_array($entries)) {
        return;
    }

    foreach ($entries as $entry) {
        if ($entry === '.' || $entry === '..') {
            continue;
        }

        if (strtolower(pathinfo($entry, PATHINFO_EXTENSION)) === 'php') {
            $violations[] = "Compiled Blade view found in storage/framework/views/{$entry} (run php artisan optimize:clear).";
        }
    }
}

function formatBytes(int $bytes): string
{
    return number_format($bytes).' B';
}

/**
 * @return array{
 *     inodes: int,
 *     largestWebCode: array{path: string, bytes: int},
 *     largestFile: array{path: string, bytes: int},
 *     watchedFiles: array<string, int>,
 *     htaccessFiles: array<string, int>,
 *     violations: list<string>
 * }
 */
function verifyBundle(string $rootDir, bool $excludeDevVendor, int $maxInodes): array
{
    $violations = [];
    checkRequiredArtifacts($rootDir, $violations);
    checkCacheHygiene($rootDir, $violations);

    $devVendorPaths = $excludeDevVendor ? loadDevVendorPaths($rootDir) : [];

    $inodes = 0;
    $largestWebCode = ['path' => '(none)', 'bytes' => 0];
    $largestFile = ['path' => '(none)', 'bytes' => 0];
    $watchedFiles = [];
    $htaccessFiles = [];

    $directoryIterator = new RecursiveDirectoryIterator($rootDir, FilesystemIterator::SKIP_DOTS);
    $filterIterator = new RecursiveCallbackFilterIterator(
        $directoryIterator,
        static function (SplFileInfo $current) use ($rootDir, $excludeDevVendor, $devVendorPaths): bool {
            $relativePath = normalizeRelativePath($rootDir, $current->getPathname());

            return ! shouldSkipPath($relativePath, $current->isDir(), $excludeDevVendor, $devVendorPaths);
        }
    );
    $iterator = new RecursiveIteratorIterator($filterIterator, RecursiveIteratorIterator::SELF_FIRST);

    /** @var SplFileInfo $item */
    foreach ($iterator as $item) {
        $inodes++;
        $relativePath = normalizeRelativePath($rootDir, $item->getPathname());
        $isDir = $item->isDir();

        $forbiddenReason = detectForbiddenEntry($relativePath, $isDir);
        if ($forbiddenReason !== null) {
            $violations[] = $forbiddenReason;
        }

        if ($isDir) {
            continue;
        }

        $size = (int) $item->getSize();
        $basename = $item->getFilename();
        $extension = strtolower(pathinfo($basename, PATHINFO_EXTENSION));

        if ($size > $largestFile['bytes']) {
            $largestFile = ['path' => $relativePath, 'bytes' => $size];
        }

        if ($size > MAX_FILE_BYTES) {
            $violations[] = sprintf(
                'File exceeds InfinityFree %s byte cap: %s (%s)',
                number_format(MAX_FILE_BYTES),
                $relativePath,
                formatBytes($size)
            );
        }

        if ($basename === '.htaccess') {
            $htaccessFiles[$relativePath] = $size;
            if ($size > MAX_HTACCESS_BYTES) {
                $violations[] = sprintf(
                    '.htaccess exceeds InfinityFree %s byte cap: %s (%s)',
                    number_format(MAX_HTACCESS_BYTES),
                    $relativePath,
                    formatBytes($size)
                );
            }
        }

        if (in_array($extension, WEB_CODE_EXTENSIONS, true)) {
            if ($size > $largestWebCode['bytes']) {
                $largestWebCode = ['path' => $relativePath, 'bytes' => $size];
            }

            if ($size > MAX_WEB_CODE_BYTES) {
                $violations[] = sprintf(
                    'Web-code file (.%s) exceeds InfinityFree %s byte cap: %s (%s)',
                    $extension,
                    number_format(MAX_WEB_CODE_BYTES),
                    $relativePath,
                    formatBytes($size)
                );
            }
        }

        if (
            $relativePath === 'vendor/composer/autoload_classmap.php'
            || $relativePath === 'vendor/composer/autoload_static.php'
            || (str_starts_with($relativePath, 'public/build/assets/') && $extension === 'js')
        ) {
            $watchedFiles[$relativePath] = $size;
        }
    }

    if ($inodes > $maxInodes) {
        $violations[] = sprintf(
            'Total staged inodes (%s) exceed configured cap (%s inodes).',
            number_format($inodes),
            number_format($maxInodes)
        );
    }

    return [
        'inodes' => $inodes,
        'largestWebCode' => $largestWebCode,
        'largestFile' => $largestFile,
        'watchedFiles' => $watchedFiles,
        'htaccessFiles' => $htaccessFiles,
        'violations' => $violations,
    ];
}

$options = parseCliArguments($argv);
$resolvedTarget = realpath($options['targetDir']);

if ($resolvedTarget === false || ! is_dir($resolvedTarget)) {
    fwrite(STDERR, "Target directory does not exist: {$options['targetDir']}\n");
    exit(2);
}

$report = verifyBundle($resolvedTarget, $options['excludeDevVendor'], $options['maxInodes']);

fwrite(STDOUT, "InfinityFree Deploy Bundle Gate\n");
fwrite(STDOUT, "Target: {$resolvedTarget}\n");
fwrite(STDOUT, sprintf("Staged inodes: %s / %s\n", number_format($report['inodes']), number_format($options['maxInodes'])));
fwrite(STDOUT, sprintf("Largest .php/.js/.html: %s (%s / %s)\n", $report['largestWebCode']['path'], formatBytes($report['largestWebCode']['bytes']), formatBytes(MAX_WEB_CODE_BYTES)));
fwrite(STDOUT, sprintf("Largest file overall: %s (%s / %s)\n", $report['largestFile']['path'], formatBytes($report['largestFile']['bytes']), formatBytes(MAX_FILE_BYTES)));

foreach ($report['htaccessFiles'] as $path => $bytes) {
    fwrite(STDOUT, sprintf("  .htaccess: %s (%s / %s)\n", $path, formatBytes($bytes), formatBytes(MAX_HTACCESS_BYTES)));
}

ksort($report['watchedFiles']);
foreach ($report['watchedFiles'] as $path => $bytes) {
    fwrite(STDOUT, sprintf("  watched: %s (%s)\n", $path, formatBytes($bytes)));
}

if ($report['violations'] !== []) {
    fwrite(STDERR, "\nFAIL — ".count($report['violations'])." violation(s) found:\n");
    foreach ($report['violations'] as $violation) {
        fwrite(STDERR, "  - {$violation}\n");
    }
    exit(1);
}

fwrite(STDOUT, "\nPASS — InfinityFree deploy bundle verified with zero violations.\n");
exit(0);
