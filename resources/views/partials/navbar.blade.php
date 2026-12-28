@php
    $navItems = [
        ['label' => 'نبذة عن المؤلف', 'path' => '/about', 'pattern' => 'about'],
        ['label' => 'الأعمال الأدبية', 'path' => '/literature', 'pattern' => 'literature*'],
        ['label' => 'الأعمال الفنية', 'path' => '/artworks', 'pattern' => 'artworks*'],
        ['label' => 'مقابلات مرئية', 'path' => '/interviews', 'pattern' => 'interviews*'],
        ['label' => 'تواصل معنا', 'path' => '/contact', 'pattern' => 'contact*'],
        ['label' => 'سياسة الخصوصية', 'path' => '/privacy', 'pattern' => 'privacy*'],
    ];
@endphp
<nav class="navbar navbar-expand-lg navbar-custom sticky-top">
    <div class="container">
        <a class="navbar-brand" href="/">د. عبد الكريم الشويطر</a>
        <div class="navbar-actions-left">
            <div class="search-wrapper" id="searchWrapper">
                <button class="nav-link search-toggle" id="searchToggle" type="button" aria-label="بحث">
                    <i class="fas fa-search"></i>
                </button>
                <div class="search-expand" id="searchExpand">
                    <input type="text" id="globalSearchInput" class="search-global-input" placeholder="ابحث في الموقع..." autocomplete="off" aria-label="بحث في الموقع">
                    <div class="search-results" id="searchResults"></div>
                </div>
            </div>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="القائمة">
                <span class="navbar-toggler-icon"></span>
            </button>
        </div>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto">
                <li class="nav-item">
                    <a class="nav-link {{ request()->is('/') ? 'active' : '' }}" href="/">الرئيسية</a>
                </li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                        منافذ التصفح
                    </a>
                    <ul class="dropdown-menu scrollable-menu shadow" aria-labelledby="navbarDropdown">
                        @foreach ($navItems as $item)
                            <li>
                                <a class="dropdown-item {{ request()->is($item['pattern']) ? 'active fw-bold' : '' }}" href="{{ $item['path'] }}">
                                    {{ $item['label'] }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </li>
            </ul>
        </div>
    </div>
</nav>
