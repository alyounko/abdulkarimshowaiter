<?php

declare(strict_types=1);

namespace Src\Archive\Infrastructure\Http\Controller;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Src\Archive\Application\LegacyRedirectResolver;

final readonly class LegacyRedirectController
{
    public function __construct(
        private LegacyRedirectResolver $resolver,
    ) {}

    public function index(Request $request): RedirectResponse
    {
        $target = $this->resolver->resolveLegacyPath('/index.php', self::queryString($request, 'view'));

        abort_if($target === null, 404);

        return redirect()->to($target, 301);
    }

    public function page(Request $request): RedirectResponse
    {
        $slug = self::queryString($request, 'slug');
        if ($slug === null) {
            abort(404);
        }

        $target = $this->resolver->resolveSlug($slug, self::queryString($request, 'view'));

        abort_if($target === null, 404);

        return redirect()->to($target, 301);
    }

    public function pdfReader(Request $request): RedirectResponse
    {
        $file = self::queryString($request, 'file');
        if ($file === null) {
            abort(404);
        }

        $target = $this->resolver->resolvePdfReader($file, self::queryString($request, 'view'));

        abort_if($target === null, 404);

        return redirect()->to($target, 301);
    }

    public function pdfDownload(Request $request): RedirectResponse
    {
        $file = self::queryString($request, 'file');
        if ($file === null) {
            abort(404);
        }

        $target = $this->resolver->resolvePdfDownload($file);

        abort_if($target === null, 404);

        return redirect()->to($target, 301);
    }

    public function fallback(Request $request): RedirectResponse
    {
        $target = $this->resolver->resolveLegacyPath(
            $request->getPathInfo(),
            self::queryString($request, 'view'),
        );

        if ($target === null || $target === $request->getRequestUri()) {
            abort(404);
        }

        return redirect()->to($target, 301);
    }

    private static function queryString(Request $request, string $key): ?string
    {
        $value = $request->query($key);

        return is_string($value) ? $value : null;
    }
}
