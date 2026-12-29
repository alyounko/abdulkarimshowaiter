<?php

declare(strict_types=1);

namespace Src\Inquiries\Infrastructure;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Src\Inquiries\Application\Port\InquiryClock;
use Src\Inquiries\Application\Port\InquiryEventDispatcher;
use Src\Inquiries\Application\SubmitInquiry\SubmitInquiry;
use Src\Inquiries\Application\SubmitInquiry\SubmitInquiryHandler;
use Src\Inquiries\Domain\InquiryReceived;
use Src\Inquiries\Domain\InquiryRepository;
use Src\Inquiries\Infrastructure\Clock\SystemInquiryClock;
use Src\Inquiries\Infrastructure\Events\LaravelInquiryEventDispatcher;
use Src\Inquiries\Infrastructure\Mail\SendInquiryReceivedNotification;
use Src\Inquiries\Infrastructure\Persistence\EloquentInquiryRepository;
use Symfony\Component\HttpFoundation\Response;

final class InquiriesServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(InquiryClock::class, SystemInquiryClock::class);
        $this->app->bind(InquiryEventDispatcher::class, LaravelInquiryEventDispatcher::class);
        $this->app->bind(InquiryRepository::class, EloquentInquiryRepository::class);
        $this->app->bind(SubmitInquiry::class, SubmitInquiryHandler::class);
    }

    public function boot(Dispatcher $events): void
    {
        $this->loadMigrationsFrom(database_path('migrations/inquiries'));
        $this->loadRoutesFrom(__DIR__.'/Http/routes.php');

        $events->listen(InquiryReceived::class, SendInquiryReceivedNotification::class);

        RateLimiter::for('inquiries', function (Request $request): Limit {
            $maxAttempts = max(1, (int) config('inquiries.rate_limit.max_attempts', 5));
            $decaySeconds = max(1, (int) config('inquiries.rate_limit.decay_seconds', 600));

            return Limit::perSecond($maxAttempts, $decaySeconds)
                ->by((string) $request->ip())
                ->response(function (Request $request, array $headers): Response {
                    if ($request->expectsJson()) {
                        return response()->json([
                            'message' => 'تم تجاوز الحد المسموح من الرسائل. يرجى المحاولة بعد قليل.',
                        ], Response::HTTP_TOO_MANY_REQUESTS, $headers);
                    }

                    return response(
                        view()->first(
                            ['errors.429', 'pages.contact-throttled'],
                            ['retryAfter' => (int) ($headers['Retry-After'] ?? 600)],
                        ),
                        Response::HTTP_TOO_MANY_REQUESTS,
                        $headers,
                    );
                });
        });
    }
}
