<!DOCTYPE html>
@php
    $resolvedViewMode = $viewMode ?? null;
    $resolvedViewport = $viewportMeta ?? 'width=device-width, initial-scale=1.0';
    $canonicalBase = rtrim(is_string(config('app.url')) ? config('app.url') : 'http://localhost', '/');
    $canonicalUrl = $canonicalBase.$publication->readerPath();
    $coverImageUrl = $canonicalBase.$publication->coverPath;
    $readerDescription = ($publication->type === \Src\Archive\Domain\Publication\PublicationType::Diwan ? 'قراءة ديوان ' : 'قراءة كتاب ')
        .$publication->title
        .' للدكتور عبد الكريم الشويطر عبر الإنترنت.';
    $readerOgTitle = 'قراءة - '.$publication->title.' - د. عبد الكريم الشويطر';
@endphp
<html lang="ar" dir="rtl"@if ($resolvedViewMode === 'mobile') class="view-mobile"@elseif ($resolvedViewMode === 'desktop') class="view-desktop"@endif>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="{{ $resolvedViewport }}">
    <meta name="theme-color" content="#5c4033">
    <meta name="robots" content="index, follow, max-image-preview:large">
    <meta name="author" content="د. عبد الكريم الشويطر">
    <link rel="icon" href="/favicon.ico" sizes="48x48">
    <link rel="icon" type="image/png" sizes="48x48" href="/favicon-48x48.png">
    <link rel="icon" type="image/png" sizes="192x192" href="/favicon-192x192.png">
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png">
    <title>قراءة - {{ $publication->title }}</title>
    <meta name="description" content="{{ $readerDescription }}">
    <link rel="canonical" href="{{ $canonicalUrl }}">
    <link rel="alternate" hreflang="ar" href="{{ $canonicalUrl }}">
    <link rel="alternate" hreflang="x-default" href="{{ $canonicalUrl }}">
    <link rel="alternate" type="text/plain" href="{{ $canonicalBase }}/llms.txt" title="LLM Archive Index">
    <meta property="og:title" content="{{ $readerOgTitle }}">
    <meta property="og:description" content="{{ $readerDescription }}">
    <meta property="og:image" content="{{ $coverImageUrl }}">
    @if (str_starts_with($coverImageUrl, 'https://'))
        <meta property="og:image:secure_url" content="{{ $coverImageUrl }}">
    @endif
    <meta property="og:image:type" content="{{ $publication->coverFallbackMimeType() }}">
    <meta property="og:image:width" content="{{ $publication->coverWidth }}">
    <meta property="og:image:height" content="{{ $publication->coverHeight }}">
    <meta property="og:image:alt" content="غلاف {{ $publication->title }}">
    <meta property="og:url" content="{{ $canonicalUrl }}">
    <meta property="og:type" content="book">
    <meta property="og:locale" content="ar_AR">
    <meta property="og:site_name" content="د. عبد الكريم الشويطر">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $readerOgTitle }}">
    <meta name="twitter:description" content="{{ $readerDescription }}">
    <meta name="twitter:image" content="{{ $coverImageUrl }}">
    <meta name="twitter:image:alt" content="غلاف {{ $publication->title }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Amiri:wght@400;700&family=Tajawal:wght@400;500;700&display=swap">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.0/css/all.min.css">
    @vite(['resources/css/publication-reader.css', 'resources/js/publication-reader.js'])
    @include('partials.structured-data', ['schemas' => $structuredData ?? []])
    @stack('structured_data')
</head>
<body>
    <header class="reader-toolbar" id="readerToolbar">
        <div class="toolbar-right">
            <a href="{{ $publication->backPath() }}" class="btn-toolbar-action" aria-label="{{ $publication->backAriaLabel() }}">
                <i class="fas fa-arrow-right" aria-hidden="true"></i>
                <span class="toolbar-label">العودة</span>
            </a>
            <span class="toolbar-divider" aria-hidden="true"></span>
            <span class="toolbar-title">{{ $publication->title }}</span>
        </div>

        <div class="toolbar-center" id="readerDesktopControls" aria-label="التحكم في القراءة">
            <div class="reader-control-group">
                <button type="button" class="btn-toolbar-icon" data-reader-action="prev" aria-label="الصفحة السابقة" disabled>
                    <i class="fas fa-chevron-right" aria-hidden="true"></i>
                </button>
                <span class="reader-page-indicator" id="desktopPageIndicator" aria-live="polite">— / —</span>
                <button type="button" class="btn-toolbar-icon" data-reader-action="next" aria-label="الصفحة التالية" disabled>
                    <i class="fas fa-chevron-left" aria-hidden="true"></i>
                </button>
            </div>
            <span class="toolbar-divider" aria-hidden="true"></span>
            <div class="reader-control-group">
                <button type="button" class="btn-toolbar-icon" data-reader-action="zoom-out" aria-label="تصغير" disabled>
                    <i class="fas fa-magnifying-glass-minus" aria-hidden="true"></i>
                </button>
                <button type="button" class="btn-toolbar-zoom" data-reader-action="zoom-reset" id="desktopZoomLabel" aria-label="ملاءمة عرض الصفحة" disabled>
                    ملاءمة
                </button>
                <button type="button" class="btn-toolbar-icon" data-reader-action="zoom-in" aria-label="تكبير" disabled>
                    <i class="fas fa-magnifying-glass-plus" aria-hidden="true"></i>
                </button>
            </div>
        </div>

        <div class="toolbar-left">
            <a href="{{ $publication->downloadPath() }}" class="btn-toolbar-action" download="{{ $publication->downloadFilename() }}" data-pdf-download data-download-title="{{ $publication->title }}" data-download-size="{{ $publication->formattedPdfSize() ?? '' }}" aria-label="تنزيل {{ $publication->title }}">
                <i class="fas fa-download" aria-hidden="true"></i>
                <span class="toolbar-label">تنزيل</span>
            </a>
        </div>

        <div class="reader-progress-track" aria-hidden="true">
            <div class="reader-progress-bar" id="readerProgressBar"></div>
        </div>
    </header>

    <div class="reader-loading" id="loading" role="status" aria-live="polite">
        <div class="reader-loading-card">
            <div class="spinner-border text-warning" aria-hidden="true"></div>
            <p class="reader-loading-text mt-3 mb-1" id="loadingStatus">جاري تهيئة الكتاب وتدفق الصفحة الأولى...</p>
            @if ($publication->formattedPdfSize() !== null)
                <p class="reader-loading-meta mb-0">الحجم الكلي: {{ $publication->formattedPdfSize() }} &bull; عرض تدريجي صفحة بصفحة</p>
            @endif
        </div>
    </div>

    <main class="reader-container" id="readerContainer" data-pdf-url="{{ $publication->pdfPath }}" data-pdf-title="{{ $publication->title }}">
        <div class="reader-stage" id="readerStage" aria-label="صفحات {{ $publication->title }}"></div>

        <noscript>
            <iframe src="{{ $publication->pdfPath }}" id="pdfFrame" title="عرض {{ $publication->title }}"></iframe>
        </noscript>

        <div class="reader-fallback" id="readerFallback" style="display:none;">
            <i class="fas fa-file-pdf fa-3x text-warning mb-3" aria-hidden="true"></i>
            <p class="text-white mb-2 fs-5">تعذّر عرض الكتاب داخل المتصفح</p>
            <p class="reader-fallback-hint mb-4">يمكنك تنزيل نسخة PDF مباشرة أو فتحها في نافذة جديدة.</p>
            <div class="d-flex flex-wrap gap-2 justify-content-center">
                <a href="{{ $publication->downloadPath() }}" class="btn btn-warning px-4 py-2 rounded-pill fw-semibold" download="{{ $publication->downloadFilename() }}" data-pdf-download data-download-title="{{ $publication->title }}" data-download-size="{{ $publication->formattedPdfSize() ?? '' }}">
                    <i class="fas fa-download ms-2" aria-hidden="true"></i> تحميل الكتاب
                </a>
                <a href="{{ $publication->pdfPath }}" class="btn btn-outline-light px-4 py-2 rounded-pill" target="_blank" rel="noopener noreferrer">
                    <i class="fas fa-external-link-alt ms-2" aria-hidden="true"></i> فتح في نافذة جديدة
                </a>
            </div>
        </div>
    </main>

    <!-- Mobile thumb-reach controls (hidden on desktop where top toolbar holds them) -->
    <nav class="reader-mobile-bar" id="readerMobileBar" aria-label="أدوات القراءة للهاتف">
        <div class="reader-control-group">
            <button type="button" class="btn-toolbar-icon" data-reader-action="prev" aria-label="الصفحة السابقة" disabled>
                <i class="fas fa-chevron-right" aria-hidden="true"></i>
            </button>
            <span class="reader-page-indicator" id="mobilePageIndicator" aria-live="polite">— / —</span>
            <button type="button" class="btn-toolbar-icon" data-reader-action="next" aria-label="الصفحة التالية" disabled>
                <i class="fas fa-chevron-left" aria-hidden="true"></i>
            </button>
        </div>
        <span class="toolbar-divider" aria-hidden="true"></span>
        <div class="reader-control-group">
            <button type="button" class="btn-toolbar-icon" data-reader-action="zoom-out" aria-label="تصغير" disabled>
                <i class="fas fa-magnifying-glass-minus" aria-hidden="true"></i>
            </button>
            <button type="button" class="btn-toolbar-zoom" data-reader-action="zoom-reset" id="mobileZoomLabel" aria-label="ملاءمة عرض الصفحة" disabled>
                ملاءمة
            </button>
            <button type="button" class="btn-toolbar-icon" data-reader-action="zoom-in" aria-label="تكبير" disabled>
                <i class="fas fa-magnifying-glass-plus" aria-hidden="true"></i>
            </button>
        </div>
    </nav>
</body>
</html>
