<div class="artworks-wrapper">
    <!-- Hero Header -->
    <div class="artworks-header text-center">
        <div class="container py-5">
            <h1 class="artworks-title">{{ $heading }}</h1>
            <div class="title-divider my-3">
                <span></span><i class="{{ $iconClass }}"></i><span></span>
            </div>
            <p class="artworks-subtitle">
                {{ $subtitle }}
            </p>
            <span class="artworks-count-badge">
                {{ count($items) }} {{ $unitLabel }}
            </span>
        </div>
    </div>

    <!-- Gallery Grid -->
    <div class="container py-5">
        <div class="row g-3" id="artworks-grid">
            @foreach ($items as $item)
                <div class="col-6 col-sm-4 col-md-3">
                    <div class="artwork-card" data-src="{{ $item->imagePath }}" data-label="{{ $item->label }}">
                        <div class="artwork-img-wrap">
                            <picture>
                                <source srcset="{{ $item->webpPath }}" type="image/webp">
                                <source srcset="{{ $item->imagePath }}" type="{{ $item->imageMimeType() }}">
                                <img src="{{ $item->imagePath }}" alt="{{ $item->label }}" class="artwork-img" loading="lazy">
                            </picture>
                            <div class="artwork-overlay">
                                <i class="fas fa-search-plus"></i>
                            </div>
                        </div>
                        <p class="artwork-label">{{ $item->label }}</p>
                    </div>
                </div>
            @endforeach
        </div>

        @include('partials.contextual-essays', [
            'essays' => $essays ?? [],
            'heading' => $essaysHeading ?? null,
        ])

        <div class="text-center mt-5">
            <a href="/" class="btn btn-gold rounded-pill px-4">
                <i class="fas fa-arrow-right ms-2"></i> العودة للرئيسية
            </a>
        </div>
    </div>
</div>

<!-- Lightbox -->
<div id="artwork-lightbox" class="artwork-lightbox" style="display:none;" role="dialog" aria-modal="true" aria-label="{{ $heading }}">
    <button type="button" class="artwork-lightbox-close" id="artwork-close" aria-label="إغلاق"><i class="fas fa-times"></i></button>
    <button type="button" class="artwork-lightbox-nav prev" id="artwork-prev" aria-label="السابق"><i class="fas fa-chevron-right"></i></button>
    <div class="artwork-lightbox-inner">
        <img src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7" id="lightbox-img" alt="">
        <p id="lightbox-label"></p>
        <span id="lightbox-counter" class="lightbox-counter"></span>
        <button type="button" id="rotate-btn" class="lightbox-rotate-btn" title="تدوير" aria-label="تدوير 90 درجة"><i class="fas fa-sync-alt"></i></button>
    </div>
    <button type="button" class="artwork-lightbox-nav next" id="artwork-next" aria-label="التالي"><i class="fas fa-chevron-left"></i></button>
</div>
