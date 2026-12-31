@php
    $navItems = [
        ['label' => 'الرئيسية', 'path' => '/', 'patterns' => ['/']],
        ['label' => 'نبذة', 'path' => '/about', 'patterns' => ['about']],
        ['label' => 'الأعمال الأدبية', 'path' => '/literature', 'patterns' => ['literature*', 'books*', 'diwans*', 'articles*', 'poems*', 'essays*', 'publications*']],
        ['label' => 'الأعمال الفنية', 'path' => '/artworks', 'patterns' => ['artworks*']],
        ['label' => 'تحوّلات فنية', 'path' => '/ai-portraits', 'patterns' => ['ai-portraits*']],
        ['label' => 'المقابلات', 'path' => '/interviews', 'patterns' => ['interviews*']],
        ['label' => 'تواصل معنا', 'path' => '/contact', 'patterns' => ['contact*']],
    ];
@endphp
<nav class="navbar navbar-expand-lg navbar-custom sticky-top" id="siteNavbar" aria-label="التنقل الرئيسي">
    <div class="container navbar-shell">
        <a class="navbar-brand navbar-brand-lockup" href="/">
            <span class="navbar-brand-emblem" aria-hidden="true">
                <picture>
                    <source srcset="/media/theme/logo.webp" type="image/webp">
                    <source srcset="/media/theme/logo.png" type="image/png">
                    <img src="/media/theme/logo.png" alt="" width="34" height="34" decoding="async">
                </picture>
            </span>
            <span class="navbar-brand-text">
                <span class="navbar-brand-name">د. عبد الكريم الشويطر</span>
                <span class="navbar-brand-tag d-none d-xl-block">الأرشيف الأدبي والفني</span>
            </span>
        </a>

        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav mx-auto">
                @foreach ($navItems as $item)
                    @php
                        $isActive = request()->is(...$item['patterns']);
                    @endphp
                    <li class="nav-item">
                        <a class="nav-link {{ $isActive ? 'active fw-bold' : '' }}" href="{{ $item['path'] }}"@if ($isActive) aria-current="page"@endif>
                            {{ $item['label'] }}
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>

        <div class="navbar-actions-left">
            <div class="search-wrapper" id="searchWrapper">
                <button class="search-trigger" id="searchToggle" type="button" aria-label="بحث في الموقع" aria-expanded="false" aria-controls="searchExpand">
                    <i class="fas fa-search search-trigger-icon" aria-hidden="true"></i>
                    <span class="search-trigger-label d-none d-md-inline">بحث</span>
                    <kbd class="search-trigger-kbd d-none d-lg-inline-flex" aria-hidden="true">/</kbd>
                </button>
                <div class="search-expand" id="searchExpand">
                    <div class="search-expand-inner">
                        <div class="search-input-wrap">
                            <i class="fas fa-search search-input-icon" aria-hidden="true"></i>
                            <input type="search" id="globalSearchInput" class="search-global-input" placeholder="ابحث في المقالات، الدواوين، الكتب، والقصائد..." autocomplete="off" aria-label="بحث في الموقع">
                            <button type="button" class="search-close-btn" id="searchCloseBtn" aria-label="إغلاق البحث">&times;</button>
                        </div>
                        <div class="search-results" id="searchResults" role="region" aria-live="polite"></div>
                    </div>
                </div>
            </div>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="القائمة">
                <span class="navbar-toggler-icon"></span>
            </button>
        </div>
    </div>
    @if (request()->is('/'))
        <div class="scroll-progress" id="scrollProgress" aria-hidden="true"></div>
    @endif
</nav>
