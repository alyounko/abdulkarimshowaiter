<footer>
    <div class="container d-flex justify-content-between align-items-center flex-wrap gap-3">
        <p class="mb-0">&copy; {{ date('Y') }} د. عبد الكريم الشويطر. جميع الحقوق محفوظة.</p>
        <div class="footer-links d-flex align-items-center gap-3 flex-wrap">
            <a href="/privacy" class="footer-link {{ request()->is('privacy*') ? 'active' : '' }}"@if (request()->is('privacy*')) aria-current="page"@endif>سياسة الخصوصية</a>
            <a href="/contact" class="footer-link {{ request()->is('contact*') ? 'active' : '' }}">تواصل معنا</a>
            <picture>
                <source srcset="/media/theme/logo.webp" type="image/webp">
                <source srcset="/media/theme/logo.png" type="image/png">
                <img src="/media/theme/logo.png" alt="شعار الموقع" height="45" width="45" style="border-radius:8px;" loading="lazy" decoding="async">
            </picture>
        </div>
    </div>
</footer>

<!-- Floating View Switcher -->
<button class="view-fab" id="viewFab" type="button" aria-label="تغيير وضع العرض">
    <i class="fas fa-display"></i>
</button>
<div class="view-panel" id="viewPanel">
    <div class="view-panel-header">
        <span class="view-panel-title">وضع العرض</span>
        <button class="view-panel-close" id="viewPanelClose" type="button" aria-label="إغلاق">&times;</button>
    </div>
    <div class="view-panel-body">
        <button class="view-option" type="button" data-view="mobile">
            <div class="view-option-icon mobile-icon">
                <i class="fas fa-mobile-screen-button"></i>
            </div>
            <div class="view-option-text">
                <span class="view-option-title">عرض الهاتف</span>
                <span class="view-option-desc">مُحسَّن للشاشات الصغيرة</span>
            </div>
        </button>
        <button class="view-option" type="button" data-view="desktop">
            <div class="view-option-icon desktop-icon">
                <i class="fas fa-desktop"></i>
            </div>
            <div class="view-option-text">
                <span class="view-option-title">عرض سطح المكتب</span>
                <span class="view-option-desc">التجربة الكاملة</span>
            </div>
        </button>
    </div>
</div>
