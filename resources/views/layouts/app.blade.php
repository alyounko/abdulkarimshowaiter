<!DOCTYPE html>
@php
    $resolvedViewMode = $viewMode ?? null;
    $resolvedViewport = $viewportMeta ?? 'width=device-width, initial-scale=1.0';
    $canonicalBase = rtrim(is_string(config('app.url')) ? config('app.url') : 'http://localhost', '/');
    $defaultOgImage = $canonicalBase.'/media/archive/author-portrait.png';
@endphp
<html lang="ar" dir="rtl"@if ($resolvedViewMode === 'mobile') class="view-mobile"@elseif ($resolvedViewMode === 'desktop') class="view-desktop"@endif>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="{{ $resolvedViewport }}">
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <title>@yield('title', 'موقع د. عبد الكريم الشويطر')</title>
    <meta name="description" content="@yield('meta_description', 'موقع الدكتور عبد الكريم الشويطر - طبيب وشاعر وفنان تشكيلي يمني. كتب، دواوين شعر، مقالات، ولوحات فنية.')">
    @hasSection('canonical')
        <link rel="canonical" href="@yield('canonical')">
    @endif
    <meta property="og:title" content="@yield('og_title', 'د. عبد الكريم الشويطر - طبيب وشاعر وفنان تشكيلي')">
    <meta property="og:description" content="@yield('og_description', 'موقع الدكتور عبد الكريم الشويطر - طبيب وشاعر وفنان تشكيلي يمني. كتب، دواوين شعر، مقالات، ولوحات فنية.')">
    <meta property="og:image" content="@yield('og_image', $defaultOgImage)">
    <meta property="og:url" content="@yield('canonical', $canonicalBase)">
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:locale" content="ar_AR">
    <meta property="og:site_name" content="د. عبد الكريم الشويطر">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="@yield('og_title', 'د. عبد الكريم الشويطر - طبيب وشاعر وفنان تشكيلي')">
    <meta name="twitter:description" content="@yield('og_description', 'موقع الدكتور عبد الكريم الشويطر - طبيب وشاعر وفنان تشكيلي يمني. كتب، دواوين شعر، مقالات، ولوحات فنية.')">
    <meta name="twitter:image" content="@yield('og_image', $defaultOgImage)">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
    @stack('head')
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Amiri:wght@400;700&family=Tajawal:wght@400;500;700&display=swap">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.0/css/all.min.css">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="expect" href="#siteNavbar" blocking="render">
    @stack('styles')
    @stack('structured_data')
</head>
<body class="@yield('body_class')">
    @yield('before_navbar')

    @include('partials.navbar')

    @yield('content')

    @include('partials.footer')

    <script type="speculationrules">
    {
        "prerender": [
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
                "eagerness": "moderate"
            }
        ]
    }
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js" defer></script>
    @stack('scripts')
</body>
</html>
