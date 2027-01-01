<?php

declare(strict_types=1);

use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;
use Symfony\Component\Yaml\Yaml;

/**
 * Create a minimal valid staged InfinityFree deploy fixture in a temporary directory.
 */
function createStagedBundleFixture(): string
{
    $dir = sys_get_temp_dir().DIRECTORY_SEPARATOR.'aks-if-bundle-'.bin2hex(random_bytes(6));

    File::ensureDirectoryExists($dir.'/public/build/assets');
    File::ensureDirectoryExists($dir.'/vendor/composer');
    File::ensureDirectoryExists($dir.'/bootstrap/cache');
    File::ensureDirectoryExists($dir.'/storage/framework/views');

    File::put($dir.'/.htaccess', "Options -Indexes\nRewriteEngine On\nRewriteRule ^(.*)$ public/$1 [L]\n");
    File::put($dir.'/public/.htaccess', "RewriteEngine On\nRewriteRule ^ index.php [L]\n");
    File::put($dir.'/public/index.php', "<?php\n");
    File::put($dir.'/public/build/manifest.json', json_encode([
        'resources/js/app.js' => ['file' => 'assets/app-abc123.js', 'isEntry' => true],
    ], JSON_THROW_ON_ERROR));
    File::put($dir.'/public/build/assets/app-abc123.js', "console.log('ok');\n");
    File::put($dir.'/vendor/composer/autoload_classmap.php', "<?php return [];\n");
    File::put($dir.'/vendor/composer/autoload_static.php', "<?php namespace Composer\\Autoload; class ComposerStaticInit {}\n");
    File::put($dir.'/bootstrap/cache/.gitignore', "*\n!.gitignore\n");
    File::put($dir.'/storage/framework/views/.gitignore', "*\n!.gitignore\n");

    return $dir;
}

/**
 * Run the standalone InfinityFree bundle verification CLI script.
 *
 * @param  list<string>  $extraArgs
 * @return array{exitCode: int, output: string}
 */
function runBundleVerifier(string $targetDir, array $extraArgs = []): array
{
    $scriptPath = base_path('scripts/verify-infinityfree-bundle.php');
    $process = new Process([PHP_BINARY, $scriptPath, $targetDir, ...$extraArgs]);
    $process->run();

    return [
        'exitCode' => $process->getExitCode() ?? 1,
        'output' => $process->getOutput().$process->getErrorOutput(),
    ];
}

describe('Two-file .htaccess isolation layer', function (): void {
    it('places a hardened root .htaccess under InfinityFree 10 kB cap that isolates internal directories and sensitive files', function (): void {
        $rootHtaccess = base_path('.htaccess');

        expect($rootHtaccess)->toBeFile();

        $size = filesize($rootHtaccess);
        expect($size)->toBeInt()->toBeGreaterThan(0)->toBeLessThan(10_000);

        $contents = (string) file_get_contents($rootHtaccess);

        expect($contents)
            ->toContain('Options -Indexes')
            ->toContain('<FilesMatch')
            ->toContain('Require all denied')
            ->toContain('RewriteEngine On')
            ->toContain('RewriteRule ^(.*)$ public/$1 [L]');

        foreach ([
            'app',
            'bootstrap',
            'config',
            'content',
            'database',
            'docs',
            'resources',
            'routes',
            'scripts',
            'src',
            'storage',
            'tests',
            'vendor',
            '\.github',
            '\.git',
        ] as $internalDir) {
            expect($contents)->toContain($internalDir);
        }

        // Verify the <FilesMatch> regex actually blocks every sensitive file/extension and allows public media.
        expect(preg_match('/<FilesMatch\s+"([^"]+)">/', $contents, $matches))->toBe(1);
        $filesMatchPattern = '#'.$matches[1].'#';

        foreach ([
            '.env',
            '.env.production',
            'composer.json',
            'composer.lock',
            'package.json',
            'package-lock.json',
            'artisan',
            'phpunit.xml',
            'phpstan.neon',
            'pint.json',
            'vite.config.js',
            '.gitignore',
            'database.sqlite',
            'database.sqlite-wal',
            'dump.sql',
            'laravel.log',
            'README.md',
            'ci.yml',
            'config.yaml',
            'tool.py',
            'deploy.sh',
        ] as $blockedFile) {
            expect(preg_match($filesMatchPattern, $blockedFile))
                ->toBe(1, "Expected root .htaccess <FilesMatch> to block {$blockedFile}");
        }

        foreach (['index.php', 'favicon.svg', 'app-abc123.js', 'cover.webp', 'book.pdf'] as $allowedFile) {
            expect(preg_match($filesMatchPattern, $allowedFile))
                ->toBe(0, "Expected root .htaccess <FilesMatch> to allow {$allowedFile}");
        }
    });

    it('hardens public/.htaccess under 10 kB with direct /public/ blocking, Laravel 13 Arabic-safe redirects, and static caching', function (): void {
        $publicHtaccess = public_path('.htaccess');

        expect($publicHtaccess)->toBeFile();

        $size = filesize($publicHtaccess);
        expect($size)->toBeInt()->toBeGreaterThan(0)->toBeLessThan(10_000);

        $contents = (string) file_get_contents($publicHtaccess);

        expect($contents)
            ->toContain('Options -MultiViews -Indexes')
            ->toContain('RewriteCond %{THE_REQUEST} \s/+public(/|\s|\?) [NC]')
            ->toContain('RewriteRule ^ - [R=404,L]')
            ->toContain('RewriteCond %{THE_REQUEST} \s/+index\.php[\s?] [NC]')
            ->toContain('RewriteRule ^index\.php$ / [R=301,L,QSA]')
            ->toContain('HTTP_AUTHORIZATION')
            ->toContain('HTTP_X_XSRF_TOKEN')
            ->toContain('[L,R=308,NE]')
            ->toContain('RewriteRule ^ index.php [L]')
            ->toContain('<IfModule mod_deflate.c>')
            ->toContain('<IfModule mod_expires.c>')
            ->toContain('<IfModule mod_headers.c>')
            ->toContain('immutable');
    });
});

describe('Production dependency hygiene', function (): void {
    it('keeps composer.json production require free of dev and banned packages and wires deploy:verify', function (): void {
        $composer = json_decode((string) file_get_contents(base_path('composer.json')), true, 512, JSON_THROW_ON_ERROR);

        expect($composer)->toBeArray()->toHaveKey('require');

        /** @var array<string, string> $require */
        $require = $composer['require'];
        $requiredPackages = array_keys($require);

        foreach ([
            'livewire/livewire',
            'laravel/tinker',
            'intervention/image',
            'intervention/image-laravel',
            'spatie/laravel-sitemap',
            'spatie/laravel-translatable',
        ] as $bannedPackage) {
            expect($requiredPackages)->not->toContain($bannedPackage);
        }

        foreach ($requiredPackages as $package) {
            expect($package)->not->toStartWith('intervention/image');
        }

        expect($composer['scripts'] ?? [])->toHaveKey('deploy:verify');
    });
});

describe('InfinityFree pre-upload bundle verifier', function (): void {
    it('passes on a clean staged bundle fixture', function (): void {
        $dir = createStagedBundleFixture();

        try {
            $result = runBundleVerifier($dir);

            expect($result['exitCode'])->toBe(0, $result['output']);
            expect($result['output'])->toContain('PASS');
        } finally {
            File::deleteDirectory($dir);
        }
    });

    it('fails when any .js, .php, or .html file exceeds 1,000,000 bytes', function (string $relativePath): void {
        $dir = createStagedBundleFixture();

        try {
            $fullPath = $dir.'/'.$relativePath;
            File::ensureDirectoryExists(dirname($fullPath));
            File::put($fullPath, str_repeat('a', 1_050_000));

            $result = runBundleVerifier($dir);

            expect($result['exitCode'])->not->toBe(0);
            expect($result['output'])->toContain('1,000,000');
        } finally {
            File::deleteDirectory($dir);
        }
    })->with([
        'oversized Vite JS bundle' => ['public/build/assets/oversized.js'],
        'oversized Composer classmap PHP' => ['vendor/composer/autoload_classmap.php'],
        'oversized HTML file' => ['public/oversized.html'],
    ]);

    it('fails when any .htaccess file exceeds 10,000 bytes', function (): void {
        $dir = createStagedBundleFixture();

        try {
            File::put($dir.'/public/.htaccess', str_repeat("# comment\n", 1_100));

            $result = runBundleVerifier($dir);

            expect($result['exitCode'])->not->toBe(0);
            expect($result['output'])->toContain('10,000');
        } finally {
            File::deleteDirectory($dir);
        }
    });

    it('fails when any file exceeds 10,000,000 bytes', function (): void {
        $dir = createStagedBundleFixture();

        try {
            File::ensureDirectoryExists($dir.'/public/media');
            $handle = fopen($dir.'/public/media/huge.pdf', 'wb');
            expect($handle)->not->toBeFalse();
            fseek($handle, 10_500_000 - 1);
            fwrite($handle, "\0");
            fclose($handle);

            $result = runBundleVerifier($dir);

            expect($result['exitCode'])->not->toBe(0);
            expect($result['output'])->toContain('10,000,000');
        } finally {
            File::deleteDirectory($dir);
        }
    });

    it('fails when staged inode count exceeds the configured limit', function (): void {
        $dir = createStagedBundleFixture();

        try {
            $result = runBundleVerifier($dir, ['--max-inodes=5']);

            expect($result['exitCode'])->not->toBe(0);
            expect($result['output'])->toContain('inode');
        } finally {
            File::deleteDirectory($dir);
        }
    });

    it('fails when Windows-baked config cache or compiled Blade views exist', function (string $relativePath, string $contents): void {
        $dir = createStagedBundleFixture();

        try {
            File::put($dir.'/'.$relativePath, $contents);

            $result = runBundleVerifier($dir);

            expect($result['exitCode'])->not->toBe(0);
            expect($result['output'])->toContain('optimize:clear');
        } finally {
            File::deleteDirectory($dir);
        }
    })->with([
        'cached config.php' => ['bootstrap/cache/config.php', "<?php return ['app' => ['path' => 'C:\\\\wamp64']];\n"],
        'compiled Blade view' => ['storage/framework/views/abcdef123456.php', "<?php echo 'compiled';\n"],
    ]);

    it('fails when Vite dev-server file public/hot exists in the staged bundle', function (): void {
        $dir = createStagedBundleFixture();

        try {
            File::put($dir.'/public/hot', "http://127.0.0.1:5173\n");

            $result = runBundleVerifier($dir);

            expect($result['exitCode'])->not->toBe(0);
            expect($result['output'])->toContain('public/hot');
        } finally {
            File::deleteDirectory($dir);
        }
    });

    it('fails when forbidden stray or non-live files exist in the staged bundle', function (string $relativePath): void {
        $dir = createStagedBundleFixture();

        try {
            $fullPath = $dir.'/'.$relativePath;
            File::ensureDirectoryExists(dirname($fullPath));
            File::put($fullPath, 'forbidden');

            $result = runBundleVerifier($dir);

            expect($result['exitCode'])->not->toBe(0);
            expect($result['output'])->toContain('Forbidden');
        } finally {
            File::deleteDirectory($dir);
        }
    })->with([
        'stray Arabic file وذو' => ['public/وذو'],
        'unused PDF.js asset' => ['public/js/pdfjs/pdf.worker.min.js'],
        'SQLite database file' => ['database/database.sqlite'],
        'legacy contact text log' => ['data/contact-messages.txt'],
        'unpublished m4a audio' => ['public/media/poem.m4a'],
        'unpublished wav audio' => ['public/media/poem.wav'],
        'unlinked Word doc' => ['public/media/dossier.doc'],
    ]);

    it('fails when public/build/manifest.json is missing', function (): void {
        $dir = createStagedBundleFixture();

        try {
            File::delete($dir.'/public/build/manifest.json');

            $result = runBundleVerifier($dir);

            expect($result['exitCode'])->not->toBe(0);
            expect($result['output'])->toContain('public/build/manifest.json');
        } finally {
            File::deleteDirectory($dir);
        }
    });

    it('passes against the real curated public media, Vite build assets, and production vendor tree', function (): void {
        // Clear Blade views compiled by earlier Feature tests in this suite (enforcing the optimize:clear precondition).
        $this->artisan('view:clear')->assertSuccessful();

        $result = runBundleVerifier(base_path(), ['--exclude-dev-vendor']);

        expect($result['exitCode'])->toBe(0, $result['output']);
        expect($result['output'])->toContain('PASS');
    });
});

describe('GitHub Actions CI and Explicit FTPS deploy workflows', function (): void {
    it('defines ci.yml with PHP 8.4, Node 22, composer check, and a --no-dev deploy-gate job', function (): void {
        $workflowPath = base_path('.github/workflows/ci.yml');

        expect($workflowPath)->toBeFile();

        $raw = (string) file_get_contents($workflowPath);
        $parsed = Yaml::parseFile($workflowPath);

        expect($parsed)->toBeArray()
            ->toHaveKeys(['on', 'jobs']);

        expect($parsed['on'])->toHaveKeys(['push', 'pull_request']);
        expect($parsed['jobs'])->toHaveKey('deploy-gate');

        expect($raw)
            ->toContain('8.4')
            ->toContain('22')
            ->toContain('composer install')
            ->toContain('npm ci')
            ->toContain('npm run build')
            ->toContain('composer check')
            ->toContain('--no-dev')
            ->toContain('--optimize-autoloader')
            ->toContain('900000')
            ->toContain('CACHE_STORE=array php artisan optimize:clear')
            ->toContain('bootstrap/cache/config.php')
            ->toContain('storage/framework/views')
            ->toContain('php scripts/verify-infinityfree-bundle.php');
    });

    it('defines deploy-infinityfree.yml with manual/tag trigger, pre-upload gate, and Explicit FTPS upload exclusions', function (): void {
        $workflowPath = base_path('.github/workflows/deploy-infinityfree.yml');

        expect($workflowPath)->toBeFile();

        $raw = (string) file_get_contents($workflowPath);
        $parsed = Yaml::parseFile($workflowPath);

        expect($parsed)->toBeArray()
            ->toHaveKeys(['on', 'jobs']);

        /** @var array<string, mixed> $triggers */
        $triggers = $parsed['on'];
        expect($triggers)->toHaveKey('workflow_dispatch');

        // Normal branch pushes must never trigger live production deployments.
        if (array_key_exists('push', $triggers)) {
            expect($triggers['push'])->toBeArray()->toHaveKey('tags')->not->toHaveKey('branches');
        }

        $deployerPath = base_path('scripts/deploy-infinityfree-ftps.py');
        expect($deployerPath)->toBeFile();
        $deployerRaw = (string) file_get_contents($deployerPath);

        expect($raw)
            ->toContain('python3 scripts/deploy-infinityfree-ftps.py')
            ->toContain('${{ secrets.INFINITYFREE_FTP_SERVER }}')
            ->toContain('${{ secrets.INFINITYFREE_FTP_USERNAME }}')
            ->toContain('${{ secrets.INFINITYFREE_FTP_PASSWORD }}')
            ->toContain('${{ secrets.INFINITYFREE_SERVER_DIR }}')
            ->toContain('CACHE_STORE=array php artisan optimize:clear')
            ->toContain('php scripts/verify-infinityfree-bundle.php');

        expect($deployerRaw)
            ->toContain('ftplib.FTP_TLS')
            ->toContain('socket.AF_INET')
            ->toContain('ssl.CERT_REQUIRED')
            ->toContain('prot_p()')
            ->toContain('CONNECT_TIMEOUT_SECONDS')
            ->toContain('MAX_ATTEMPTS');

        foreach ([
            '".env"',
            '"storage/logs/"',
            '"storage/framework/views/"',
            '"storage/framework/cache/data/"',
            '"storage/framework/sessions/"',
            '"bootstrap/cache/config.php"',
            '"*.sqlite*"',
            '"tests"',
            '"docs"',
            '"scripts"',
            '"node_modules"',
            '"phpunit.xml"',
            '"phpstan.neon"',
            '"pint.json"',
            '"package.json"',
            '"package-lock.json"',
            '"vite.config.js"',
            '"AGENTS.md"',
            '"GLOSSARY-MAP.md"',
            '".editorconfig"',
            '".git"',
            '".github"',
        ] as $excludedPattern) {
            expect($deployerRaw)->toContain($excludedPattern);
        }
    });
});
