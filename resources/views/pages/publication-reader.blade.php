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
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <title>قراءة - {{ $publication->title }}</title>
    <meta name="description" content="{{ $readerDescription }}">
    <link rel="canonical" href="{{ $canonicalUrl }}">
    <meta property="og:title" content="{{ $readerOgTitle }}">
    <meta property="og:description" content="{{ $readerDescription }}">
    <meta property="og:image" content="{{ $coverImageUrl }}">
    <meta property="og:url" content="{{ $canonicalUrl }}">
    <meta property="og:type" content="book">
    <meta property="og:locale" content="ar_AR">
    <meta property="og:site_name" content="د. عبد الكريم الشويطر">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $readerOgTitle }}">
    <meta name="twitter:description" content="{{ $readerDescription }}">
    <meta name="twitter:image" content="{{ $coverImageUrl }}">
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
    <div class="reader-toolbar">
        <div class="toolbar-right">
            <a href="{{ $publication->backPath() }}" class="btn-toolbar-action" aria-label="{{ $publication->backAriaLabel() }}">
                <i class="fas fa-arrow-right"></i>
                <span class="toolbar-label">العودة</span>
            </a>
            <span class="toolbar-divider"></span>
            <span class="toolbar-title">{{ $publication->title }}</span>
        </div>
        <div class="toolbar-left">
            <a href="{{ $publication->downloadPath() }}" class="btn-toolbar-action" download="{{ $publication->downloadFilename() }}" data-pdf-download data-download-title="{{ $publication->title }}" data-download-size="{{ $publication->formattedPdfSize() ?? '' }}" aria-label="تنزيل {{ $publication->title }}">
                <i class="fas fa-download" aria-hidden="true"></i>
                <span class="toolbar-label">تنزيل</span>
            </a>
        </div>
    </div>

    <div class="reader-loading" id="loading">
        <div class="spinner-border text-warning" role="status">
            <span class="visually-hidden">جاري التحميل...</span>
        </div>
        <p class="mt-2 text-muted">جاري تحميل الكتاب...</p>
    </div>

    <div class="reader-container" id="readerContainer">
        <iframe src="{{ $publication->pdfPath }}" id="pdfFrame" title="عرض {{ $publication->title }}"></iframe>
        <div class="reader-fallback" id="readerFallback" style="display:none;">
            <i class="fas fa-file-pdf fa-3x text-danger mb-3"></i>
            <p class="text-white mb-3">لا يمكن عرض الكتاب في المتصفح</p>
            <a href="{{ $publication->downloadPath() }}" class="btn btn-warning px-4 py-2 rounded-pill" download="{{ $publication->downloadFilename() }}" data-pdf-download data-download-title="{{ $publication->title }}" data-download-size="{{ $publication->formattedPdfSize() ?? '' }}">
                <i class="fas fa-download ms-2" aria-hidden="true"></i> تحميل الكتاب
            </a>
            <a href="{{ $publication->pdfPath }}" class="btn btn-outline-light px-4 py-2 rounded-pill ms-2" target="_blank" rel="noopener noreferrer">
                <i class="fas fa-external-link-alt ms-2"></i> فتح في نافذة جديدة
            </a>
        </div>
    </div>
</body>
</html>
