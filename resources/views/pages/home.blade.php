@extends('layouts.app')

@php
    $authorProfile = $home->authorProfile;
    $portraitFallbackPath = $authorProfile?->portraitFallbackPath ?? '/media/archive/author-portrait.png';
    $portraitWebpPath = $authorProfile?->portraitWebpPath ?? '/media/archive/author-portrait.webp';
    $portraitAlt = $authorProfile?->portraitAlt ?? 'د. عبد الكريم الشويطر';
    $aboutPreviewParagraphs = $authorProfile !== null
        ? array_slice($authorProfile->biographyParagraphs, 0, 2)
        : [];
    $curatedQuotes = $authorProfile?->curatedQuotes ?? [];
    $canonicalBase = rtrim(is_string(config('app.url')) ? config('app.url') : 'http://localhost', '/');
@endphp

@section('title', 'موقع د.عبد الكريم الشويطر')
@section('meta_description', 'موقع الدكتور عبد الكريم الشويطر - طبيب وشاعر وفنان تشكيلي يمني. كتب، دواوين شعر، مقالات، ولوحات فنية.')
@section('canonical', $canonicalBase.'/')
@section('og_title', 'د. عبد الكريم الشويطر - طبيب وشاعر وفنان تشكيلي')
@section('og_description', 'موقع الدكتور عبد الكريم الشويطر - طبيب وشاعر وفنان تشكيلي يمني. كتب، دواوين شعر، مقالات، ولوحات فنية.')
@section('og_image', $canonicalBase.$portraitFallbackPath)
@section('body_class', 'home-page')

@push('structured_data')
    @include('partials.structured-data', ['schemas' => $structuredData ?? []])
@endpush

@section('before_navbar')
    <!-- Scroll Progress Bar -->
    <div class="scroll-progress" id="scrollProgress">
        <i class="fas fa-feather-pointed scroll-pen-icon"></i>
    </div>
    <div class="scroll-particles" id="scrollParticles"></div>
@endsection

@section('content')
    <!-- Hero Section -->
    <section class="hero-section" id="hero">
        <div class="hero-bg parallax-window"></div>
        <div class="container h-100 d-flex flex-column justify-content-end align-items-start pb-5 reveal-scale">
            <div class="hero-glass-panel shadow-lg text-center" id="hero-panel" style="max-width: 520px; margin-bottom: 5px;">
                <button class="hero-close-btn" id="hero-close" type="button" aria-label="إغلاق">&times;</button>
                <h1 class="display-3 brand-font fw-bold hero-title mb-3">د. عبد الكريم الشويطر</h1>
                <p class="lead fw-medium fs-3 text-primary-custom hero-typing-wrap">
                    <span id="heroTyping"></span><span class="typing-cursor">|</span>
                </p>
                <p class="hero-subtext mt-3">بوابة شخصية مباشرة إلى عالم الدكتور عبد الكريم الشويطر</p>
                <a href="#about" class="btn btn-gold mt-4 rounded-pill px-4 py-2 fs-5 shadow smooth-scroll d-inline-flex align-items-center gap-2">
                    اكتشف المزيد <i class="fas fa-chevron-down slide-down-anim"></i>
                </a>
            </div>
        </div>
    </section>

    <!-- About Preview Section -->
    <section id="about" class="about-preview-section py-5">
        <div class="container py-5">
            <div class="row align-items-center">
                <div class="col-lg-5 mb-5 mb-lg-0 text-center text-lg-end position-relative reveal-left">
                    <div class="about-img-frame shadow-xl">
                        <picture>
                            <source srcset="{{ $portraitWebpPath }}" type="image/webp">
                            <source srcset="{{ $portraitFallbackPath }}" type="image/png">
                            <img src="{{ $portraitFallbackPath }}" alt="{{ $portraitAlt }}" class="img-fluid rounded-4 about-img parallax-img" loading="lazy">
                        </picture>
                        <div class="decorative-border"></div>
                    </div>
                </div>
                <div class="col-lg-7 ps-lg-5 text-center text-lg-start px-4 px-lg-0 reveal-right">
                    <h2 class="section-title mb-3 brand-font display-4 text-primary-custom">نبذة</h2>
                    <div class="title-divider justify-content-center justify-content-lg-start mb-4">
                        <span></span><i class="fas fa-leaf"></i><span class="d-none d-lg-block"></span>
                    </div>
                    @foreach ($aboutPreviewParagraphs as $paragraph)
                        <p class="lead text-muted lh-lg mb-4 text-justify fs-5">{{ $paragraph }}</p>
                    @endforeach
                    <a href="/about" class="btn btn-outline-primary-custom rounded-pill px-4 py-2 mt-2 fw-bold hover-lift">اقرأ السيرة الذاتية كاملة <i class="fas fa-arrow-left ms-2"></i></a>
                </div>
            </div>
        </div>
    </section>

    <!-- Stats Counter Section -->
    @if ($home->careerStats !== [])
        <section class="stats-section py-5">
            <div class="container">
                <div class="row g-4 text-center">
                    @foreach ($home->careerStats as $index => $stat)
                        @php
                            $delayClass = match ($index % 3) {
                                0 => 'delay-1',
                                1 => 'delay-2',
                                default => 'delay-3',
                            };
                        @endphp
                        <div class="col-6 col-lg-3 reveal-up {{ $delayClass }}">
                            <div class="stat-item">
                                <div class="stat-icon"><i class="{{ $stat->icon }}"></i></div>
                                <div class="stat-number" data-target="{{ $stat->value }}">0</div>
                                <div class="stat-label">{{ $stat->label }}</div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <!-- Hubs Section -->
    <section class="hubs-section py-5 bg-light-pattern bg-lazy" data-bg="/media/theme/arabic-pattern.webp">
        <div class="container py-5">
            <div class="text-center mb-5 reveal-up">
                <h2 class="section-title brand-font display-4 text-primary-custom">الأعمال الأدبية والفنية</h2>
                <div class="title-divider mx-auto mb-4">
                    <span></span><i class="fas fa-gem"></i><span></span>
                </div>
                <p class="text-muted fs-5">نوافذ تطل على إبداعات الدكتور في مختلف المجالات</p>
            </div>

            <div class="row g-4 justify-content-center">
                @foreach ($home->hubCards as $index => $card)
                    <div class="col-md-6 col-lg-4 reveal-up delay-{{ $index + 1 }}">
                        <a href="{{ $card->url }}" class="hub-preview-card text-decoration-none d-block shadow-lg rounded-4 overflow-hidden position-relative group">
                            <div class="hub-img-wrap overflow-hidden position-relative">
                                <picture>
                                    <source srcset="{{ $card->imageWebpPath }}" type="image/webp">
                                    <source srcset="{{ $card->imageFallbackPath }}" type="{{ $card->imageFallbackMimeType }}">
                                    <img src="{{ $card->imageFallbackPath }}" alt="{{ $card->imageAlt }}" class="img-fluid w-100 hub-zoom" loading="lazy">
                                </picture>
                                <div class="hub-overlay d-flex flex-column align-items-center justify-content-center">
                                    <h3 class="brand-font text-white display-6 fw-bold" style="text-shadow: 2px 2px 8px rgba(0,0,0,0.8); letter-spacing: 1px;">{{ $card->title }}</h3>
                                </div>
                            </div>
                            <div class="hub-preview-body text-center p-4 bg-white">
                                <p class="text-muted mb-0 fs-5">{{ $card->description }}</p>
                                <span class="btn btn-gold rounded-pill mt-3 px-4 py-2 opacity-0 btn-reveal">استكشف <i class="fas fa-arrow-left ms-1"></i></span>
                            </div>
                        </a>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <!-- Parallax Quote Section (Scroll-Pinned) -->
    @if ($curatedQuotes !== [])
        <div class="quote-pin-wrapper" id="quotePinWrapper">
            <section class="parallax-quote-section" id="quoteSection">
                <div class="parallax-quote-bg bg-lazy" data-bg="/media/theme/arabic-pattern.webp"></div>
                <div class="parallax-quote-overlay"></div>
                <div class="quote-content">
                    <i class="fas fa-quote-right quote-icon mb-4"></i>
                    <div class="quote-carousel" id="quoteCarousel">
                        @foreach ($curatedQuotes as $index => $quote)
                            <blockquote class="quote-text brand-font quote-slide{{ $index === 0 ? ' active' : '' }}">
                                {{ $quote }}
                            </blockquote>
                        @endforeach
                    </div>
                    <div class="quote-dots" id="quoteDots" role="tablist" aria-label="المقولات">
                        @foreach ($curatedQuotes as $index => $quote)
                            <button type="button" class="quote-dot{{ $index === 0 ? ' active' : '' }}" data-index="{{ $index }}" aria-label="المقولة {{ $index + 1 }}" aria-pressed="{{ $index === 0 ? 'true' : 'false' }}"></button>
                        @endforeach
                    </div>
                    <div class="quote-progress-bar" id="quoteProgressBar"></div>
                    <div class="quote-divider mx-auto my-4"></div>
                    <p class="quote-author">— الدكتور عبد الكريم الشويطر</p>
                </div>
            </section>
        </div>
    @endif

    <!-- Articles Section -->
    <section id="articles" class="articles-section py-5">
        <div class="container py-5">
            <div class="row align-items-end mb-5 reveal-up">
                <div class="col-lg-8 text-center text-lg-start">
                    <h2 class="section-title mb-0 brand-font display-5 text-primary-custom">أحدث المقالات والكتــابات</h2>
                    <p class="text-muted mt-2 mb-0 fs-5">جميع الملفات المحفوظة من النسخة القديمة</p>
                </div>
                <div class="col-lg-4 text-center text-lg-end mt-4 mt-lg-0">
                    <span class="badge bg-gold px-4 py-2 rounded-pill shadow-sm fs-6" id="totalItemsBadge"></span>
                </div>
            </div>

            <!-- Cards injected by home.js -->
            <div class="row g-4" id="articles-container"></div>

            <div class="text-center mt-5 pt-3 reveal-up delay-1">
                <div class="loader" id="loader"></div>
                <button id="load-more-btn" type="button" class="btn btn-gold mt-3 px-5 py-3 fs-5 shadow-lg rounded-pill hover-lift" style="display:none;">
                    تحميل المزيد من المقالات <i class="fas fa-sync-alt ms-2"></i>
                </button>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
    @vite(['resources/js/home-scroll.js', 'resources/js/home.js'])
@endpush
