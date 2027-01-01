<!DOCTYPE html>
@php
    $resolvedViewMode = $viewMode ?? null;
    $resolvedViewport = $viewportMeta ?? 'width=device-width, initial-scale=1.0';
    $canonicalBase = rtrim(is_string(config('app.url')) ? config('app.url') : 'http://localhost', '/');
    $defaultOgImage = $canonicalBase.'/media/theme/og-share.jpg';
    $resolvedOgImage = trim((string) $__env->yieldContent('og_image', $defaultOgImage));
    $resolvedOgImageType = trim((string) $__env->yieldContent('og_image_type', 'image/jpeg'));
    $resolvedOgImageWidth = trim((string) $__env->yieldContent('og_image_width', '1200'));
    $resolvedOgImageHeight = trim((string) $__env->yieldContent('og_image_height', '630'));
    $resolvedOgImageAlt = trim((string) $__env->yieldContent('og_image_alt', 'د. عبد الكريم الشويطر — طبيب وشاعر وفنان تشكيلي'));
    $resolvedCanonical = trim((string) $__env->yieldContent('canonical', ''));
@endphp
<html lang="ar" dir="rtl"@if ($resolvedViewMode === 'mobile') class="view-mobile"@elseif ($resolvedViewMode === 'desktop') class="view-desktop"@endif>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="{{ $resolvedViewport }}">
    <meta name="theme-color" content="#5c4033">
    <meta name="robots" content="@yield('robots', 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1')">
    <meta http-equiv="content-language" content="ar">
    <meta name="author" content="د. عبد الكريم الشويطر">
    <link rel="icon" href="/favicon.ico" sizes="48x48">
    <link rel="icon" type="image/png" sizes="48x48" href="/favicon-48x48.png">
    <link rel="icon" type="image/png" sizes="192x192" href="/favicon-192x192.png">
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png">
    <title>@yield('title', 'موقع د. عبد الكريم الشويطر')</title>
    <meta name="description" content="@yield('meta_description', 'موقع الدكتور عبد الكريم الشويطر - طبيب وشاعر وفنان تشكيلي يمني. كتب، دواوين شعر، مقالات، ولوحات فنية.')">
    @if ($resolvedCanonical !== '')
        <link rel="canonical" href="{{ $resolvedCanonical }}">
        <link rel="alternate" hreflang="ar" href="{{ $resolvedCanonical }}">
        <link rel="alternate" hreflang="x-default" href="{{ $resolvedCanonical }}">
    @endif
    <link rel="alternate" type="text/plain" href="{{ $canonicalBase }}/llms.txt" title="LLM Archive Index">
    <meta property="og:title" content="@yield('og_title', 'د. عبد الكريم الشويطر - طبيب وشاعر وفنان تشكيلي')">
    <meta property="og:description" content="@yield('og_description', 'موقع الدكتور عبد الكريم الشويطر - طبيب وشاعر وفنان تشكيلي يمني. كتب، دواوين شعر، مقالات، ولوحات فنية.')">
    <meta property="og:image" content="{{ $resolvedOgImage }}">
    @if (str_starts_with($resolvedOgImage, 'https://'))
        <meta property="og:image:secure_url" content="{{ $resolvedOgImage }}">
    @endif
    <meta property="og:image:type" content="{{ $resolvedOgImageType }}">
    <meta property="og:image:width" content="{{ $resolvedOgImageWidth }}">
    <meta property="og:image:height" content="{{ $resolvedOgImageHeight }}">
    <meta property="og:image:alt" content="{{ $resolvedOgImageAlt }}">
    <meta property="og:url" content="{{ $resolvedCanonical !== '' ? $resolvedCanonical : $canonicalBase }}">
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:locale" content="ar_AR">
    <meta property="og:site_name" content="د. عبد الكريم الشويطر">
    @stack('og_extra')
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="@yield('og_title', 'د. عبد الكريم الشويطر - طبيب وشاعر وفنان تشكيلي')">
    <meta name="twitter:description" content="@yield('og_description', 'موقع الدكتور عبد الكريم الشويطر - طبيب وشاعر وفنان تشكيلي يمني. كتب، دواوين شعر، مقالات، ولوحات فنية.')">
    <meta name="twitter:image" content="{{ $resolvedOgImage }}">
    <meta name="twitter:image:alt" content="{{ $resolvedOgImageAlt }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
    @stack('head')
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Amiri:wght@400;700&family=Tajawal:wght@400;500;700&display=swap">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.0/css/all.min.css">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
    @stack('structured_data')
</head>
<body class="@yield('body_class')">
    <a href="#main-content" class="skip-to-content">تخطّ إلى المحتوى الرئيسي</a>

    @yield('before_navbar')

    @include('partials.navbar')

    <main id="main-content" class="site-main">
        @yield('content')
    </main>

    @include('partials.footer')

    <script type="speculationrules">
    {
        "prefetch": [
            {
                "where": {
                    "and": [
                        { "href_matches": "/*" },
                        { "not": { "href_matches": "/api/*" } },
                        { "not": { "href_matches": "/publications/*/download" } },
                        { "not": { "href_matches": "/publications/*/read" } },
                        { "not": { "href_matches": "/*.php" } },
                        { "not": { "href_matches": "/contact" } },
                        { "not": { "href_matches": "/*\\?*" } },
                        { "not": { "selector_matches": "[download]" } },
                        { "not": { "selector_matches": "[data-pdf-download]" } }
                    ]
                },
                "eagerness": "conservative"
            }
        ]
    }
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js" defer></script>
    @stack('scripts')
</body>
</html>
