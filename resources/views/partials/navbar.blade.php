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
<nav class="navbar navbar-expand-lg navbar-custom sticky-top" aria-label="التنقل الرئيسي">
    <div class="container">
        <a class="navbar-brand" href="/">د. عبد الكريم الشويطر</a>
        <div class="navbar-actions-left">
            <div class="search-wrapper" id="searchWrapper">
                <button class="nav-link search-toggle" id="searchToggle" type="button" aria-label="بحث" aria-expanded="false" aria-controls="searchExpand">
                    <i class="fas fa-search" aria-hidden="true"></i>
                </button>
                <div class="search-expand" id="searchExpand">
                    <input type="search" id="globalSearchInput" class="search-global-input" placeholder="ابحث في المقالات والكتب والقصائد..." autocomplete="off" aria-label="بحث في الموقع">
                    <div class="search-results" id="searchResults" role="region" aria-live="polite"></div>
                </div>
            </div>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="القائمة">
                <span class="navbar-toggler-icon"></span>
            </button>
        </div>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto">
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
    </div>
</nav>
