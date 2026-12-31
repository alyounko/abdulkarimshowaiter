<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class ResolveViewMode
{
    public const SESSION_KEY = 'view_mode';

    private const MODE_MOBILE = 'mobile';

    private const MODE_DESKTOP = 'desktop';

    private const MODE_NATURAL = 'natural';

    private const VIEWPORT_DESKTOP = 'width=1140';

    private const VIEWPORT_DEFAULT = 'width=device-width, initial-scale=1.0';

    public function __construct(
        private readonly ViewFactory $views,
    ) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $viewMode = $this->resolveMode($request);
        $viewportMeta = $viewMode === self::MODE_DESKTOP
            ? self::VIEWPORT_DESKTOP
            : self::VIEWPORT_DEFAULT;

        $request->attributes->set(self::SESSION_KEY, $viewMode);
        $this->views->share('viewMode', $viewMode);
        $this->views->share('viewportMeta', $viewportMeta);

        if ($request->headers->get('X-View-Mode-Sync') === '1' && $request->query('view') !== null) {
            return response()->noContent();
        }

        return $next($request);
    }

    private function resolveMode(Request $request): ?string
    {
        $requested = $request->query('view');

        if ($requested === self::MODE_MOBILE || $requested === self::MODE_DESKTOP) {
            if ($request->hasSession()) {
                $request->session()->put(self::SESSION_KEY, $requested);
            }

            return $requested;
        }

        if ($requested === self::MODE_NATURAL) {
            if ($request->hasSession()) {
                $request->session()->forget(self::SESSION_KEY);
            }

            return null;
        }

        if (! $request->hasSession()) {
            return null;
        }

        $stored = $request->session()->get(self::SESSION_KEY);

        return ($stored === self::MODE_MOBILE || $stored === self::MODE_DESKTOP)
            ? $stored
            : null;
    }
}
