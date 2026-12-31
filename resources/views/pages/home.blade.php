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
    $ssrWritings = $initialWritings ?? null;
    $initialItems = $ssrWritings?->items ?? [];
    $initialCount = count($initialItems);
    $totalWritings = $ssrWritings?->total ?? $home->writingsCount;
    $hasMoreWritings = $ssrWritings?->hasMore ?? false;
@endphp

@section('title', 'موقع د. عبد الكريم الشويطر')
@section('meta_description', 'موقع الدكتور عبد الكريم الشويطر - طبيب وشاعر وفنان تشكيلي يمني. كتب، دواوين شعر، مقالات، ولوحات فنية.')
@section('canonical', $canonicalBase.'/')
@section('og_title', 'د. عبد الكريم الشويطر - طبيب وشاعر وفنان تشكيلي')
@section('og_description', 'موقع الدكتور عبد الكريم الشويطر - طبيب وشاعر وفنان تشكيلي يمني. كتب، دواوين شعر، مقالات، ولوحات فنية.')
@section('og_image', $canonicalBase.'/media/theme/og-share.jpg')
@section('og_image_type', 'image/jpeg')
@section('og_image_width', '1200')
@section('og_image_height', '630')
@section('og_image_alt', 'د. عبد الكريم الشويطر — الطبيب والأديب')
@section('body_class', 'home-page')

@push('head')
    <link rel="preload" as="image" href="/media/theme/hero-bg.webp" type="image/webp" fetchpriority="high">
@endpush

@push('structured_data')
    @include('partials.structured-data', ['schemas' => $structuredData ?? []])
@endpush

@section('content')
    <!-- Hero Section — Full Uncropped Banner Artwork + Minimal Editorial Caption -->
    <section class="hero-section" id="hero">
        <div class="container">
            <div class="hero-simple-wrap">
                <figure class="hero-artwork-frame hero-enter-media archival-sheen-host mb-0">
                    <picture>
                        <source srcset="/media/theme/hero-bg.webp" type="image/webp">
                        <source srcset="/media/theme/hero-bg.png" type="image/png">
                        <img src="/media/theme/hero-bg.png" alt="د. عبد الكريم الشويطر — الطبيب والأديب" width="1000" height="467" class="hero-artwork-img" fetchpriority="high" decoding="async">
                    </picture>
                    <span class="archival-sheen" aria-hidden="true"></span>
                </figure>

                <div class="hero-simple-caption" id="hero-panel">
                    <h1 class="brand-font fw-bold hero-title hero-enter-lead mb-1">د. عبد الكريم الشويطر</h1>
                    <p class="hero-roles mb-0" id="heroTyping">
                        <span class="hero-role-item" style="--role-delay: 170ms">طبيب</span>
                        <span class="hero-role-sep" aria-hidden="true">&bull;</span>
                        <span class="hero-role-item" style="--role-delay: 225ms">شاعر</span>
                        <span class="hero-role-sep" aria-hidden="true">&bull;</span>
                        <span class="hero-role-item" style="--role-delay: 265ms">فنان تشكيلي</span>
                    </p>
                </div>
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
                            <img src="{{ $portraitFallbackPath }}" alt="{{ $portraitAlt }}" width="640" height="960" class="img-fluid rounded-4 about-img parallax-img" loading="lazy" decoding="async">
                        </picture>
                        <div class="decorative-border"></div>
                    </div>
                </div>
                <div class="col-lg-7 ps-lg-5 text-center text-lg-start px-4 px-lg-0 reveal-right">
                    <h2 class="section-title mb-3 brand-font display-4 text-primary-custom">نبذة</h2>
                    <div class="title-divider justify-content-center justify-content-lg-start mb-4">
                        <span></span><i class="fas fa-leaf" aria-hidden="true"></i><span class="d-none d-lg-block"></span>
                    </div>
                    @foreach ($aboutPreviewParagraphs as $paragraph)
                        <p class="lead text-muted lh-lg mb-4 text-start fs-5 about-preview-copy">{{ $paragraph }}</p>
                    @endforeach
                    <a href="/about" class="btn btn-outline-primary-custom rounded-pill px-4 py-2 mt-2 fw-bold hover-lift">اقرأ السيرة الذاتية كاملة <i class="fas fa-arrow-left ms-2" aria-hidden="true"></i></a>
                </div>
            </div>
        </div>
    </section>

    <!-- Stats Counter Section (Choreographed Non-Uniform Wave) -->
    @if ($home->careerStats !== [])
        <section class="stats-section py-5" id="statsSection">
            <div class="container">
                <div class="stats-grid">
                    @foreach ($home->careerStats as $index => $stat)
                        <div class="stat-wave-item" style="--wave-delay: {{ [0, 60, 105, 135][$index] ?? 150 }}ms">
                            <div class="stat-item">
                                <div class="stat-icon"><i class="{{ $stat->icon }}" aria-hidden="true"></i></div>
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
                    <span></span><i class="fas fa-gem" aria-hidden="true"></i><span></span>
                </div>
                <p class="text-muted fs-5">نوافذ تطل على إبداعات الدكتور في مختلف المجالات</p>
            </div>

            <div class="row g-4 justify-content-center">
                @foreach ($home->hubCards as $index => $card)
                    <div class="col-md-6 col-lg-4 reveal-up delay-{{ $index + 1 }}">
                        <a href="{{ $card->url }}" class="hub-preview-card archival-sheen-host text-decoration-none d-block shadow-lg rounded-4 overflow-hidden position-relative group">
                            <div class="hub-img-wrap overflow-hidden position-relative">
                                <picture>
                                    <source srcset="{{ $card->imageWebpPath }}" type="image/webp">
                                    <source srcset="{{ $card->imageFallbackPath }}" type="{{ $card->imageFallbackMimeType }}">
                                    <img src="{{ $card->imageFallbackPath }}" alt="{{ $card->imageAlt }}" width="440" height="585" class="img-fluid w-100 hub-zoom" loading="lazy" decoding="async">
                                </picture>
                                <div class="hub-overlay d-flex flex-column align-items-center justify-content-center">
                                    <h3 class="brand-font text-white display-6 fw-bold hub-overlay-title">{{ $card->title }}</h3>
                                </div>
                                <span class="archival-sheen" aria-hidden="true"></span>
                            </div>
                            <div class="hub-preview-body text-center p-4 bg-white">
                                <p class="text-muted mb-0 fs-5">{{ $card->description }}</p>
                                <span class="btn btn-gold rounded-pill mt-3 px-4 py-2 btn-reveal">استكشف <i class="fas fa-arrow-left ms-1" aria-hidden="true"></i></span>
                            </div>
                        </a>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <!-- Editorial Quote Section -->
    @if ($curatedQuotes !== [])
        <div class="quote-pin-wrapper" id="quotePinWrapper">
            <section class="parallax-quote-section" id="quoteSection" aria-label="مقولات مختارة">
                <div class="parallax-quote-bg bg-lazy" data-bg="/media/theme/arabic-pattern.webp"></div>
                <div class="parallax-quote-overlay"></div>
                <div class="quote-content">
                    <i class="fas fa-quote-right quote-icon mb-4" aria-hidden="true"></i>
                    <div class="quote-carousel" id="quoteCarousel">
                        @foreach ($curatedQuotes as $index => $quote)
                            <blockquote class="quote-text brand-font quote-slide{{ $index === 0 ? ' active' : '' }}">
                                {{ $quote }}
                            </blockquote>
                        @endforeach
                    </div>
                    <div class="quote-controls">
                        <button type="button" class="quote-nav-btn" id="quotePrevBtn" aria-label="المقولة السابقة">
                            <i class="fas fa-chevron-right" aria-hidden="true"></i>
                        </button>
                        <div class="quote-dots" id="quoteDots" role="tablist" aria-label="المقولات">
                            @foreach ($curatedQuotes as $index => $quote)
                                <button type="button" class="quote-dot{{ $index === 0 ? ' active' : '' }}" data-index="{{ $index }}" aria-label="المقولة {{ $index + 1 }}" aria-pressed="{{ $index === 0 ? 'true' : 'false' }}"></button>
                            @endforeach
                        </div>
                        <button type="button" class="quote-nav-btn" id="quoteNextBtn" aria-label="المقولة التالية">
                            <i class="fas fa-chevron-left" aria-hidden="true"></i>
                        </button>
                    </div>
                    <div class="quote-progress-bar" id="quoteProgressBar" aria-hidden="true"></div>
                    <div class="quote-divider mx-auto my-4"></div>
                    <p class="quote-author">— الدكتور عبد الكريم الشويطر</p>
                </div>
            </section>
        </div>
    @endif

    <!-- Articles Section (Page 1 server-rendered for zero CLS; page 2+ loaded progressively via home.js) -->
    <section id="articles" class="articles-section py-5">
        <div class="container py-5">
            <div class="row align-items-end mb-5 reveal-up">
                <div class="col-lg-8 text-center text-lg-start">
                    <h2 class="section-title mb-0 brand-font display-5 text-primary-custom">أحدث المقالات والكتابات</h2>
                    <p class="text-muted mt-2 mb-0 fs-5">مختارات من المقالات الفكرية والأدبية والقراءات النقدية</p>
                </div>
                <div class="col-lg-4 text-center text-lg-end mt-4 mt-lg-0">
                    <span class="badge bg-gold px-4 py-2 rounded-pill shadow-sm fs-6" id="totalItemsBadge">
                        @if ($initialCount > 0)
                            عرض {{ $initialCount }} من {{ $totalWritings }} عملاً
                        @endif
                    </span>
                </div>
            </div>

            <div class="row g-4" id="articles-container" data-ssr="{{ $initialCount > 0 ? '1' : '0' }}" data-has-more="{{ $hasMoreWritings ? '1' : '0' }}" data-total="{{ $totalWritings }}">
                @foreach ($initialItems as $item)
                    <div class="col-lg-4 col-md-6 mb-4">
                        <div class="article-card card h-100">
                            <div class="card-body d-flex flex-column">
                                @if ($item->publishedDate !== null)
                                    <div class="small text-muted mb-2"><i class="far fa-calendar-alt ms-1" aria-hidden="true"></i> {{ $item->publishedDate }}</div>
                                @endif
                                <h3 class="card-title h5">
                                    <a href="{{ $item->url }}">{{ $item->title }}</a>
                                </h3>
                                <p class="card-text text-muted flex-grow-1">{{ $item->excerpt }}</p>
                                <div class="mt-3">
                                    <a href="{{ $item->url }}" class="btn btn-gold w-100" aria-label="اقرأ: {{ $item->title }}">اقرأ المقال</a>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="text-center mt-5 pt-3 reveal-up delay-1">
                <div class="loader" id="loader"></div>
                <button id="load-more-btn" type="button" class="btn btn-gold mt-3 px-5 py-3 fs-5 shadow-lg rounded-pill hover-lift"@if (! $hasMoreWritings) style="display:none;"@endif>
                    تحميل المزيد من المقالات <i class="fas fa-chevron-down ms-2" aria-hidden="true"></i>
                </button>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
    @vite(['resources/js/home-scroll.js', 'resources/js/home.js'])
@endpush
