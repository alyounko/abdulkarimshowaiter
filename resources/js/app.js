/**
 * Shared client-side utilities ported from legacy main.js, lazy-load.js,
 * search.js, and view-switcher.js for every public page.
 */

import { initGlobalSearch } from './search.js';

function initScrollReveal() {
    const cards = document.querySelectorAll(
        '.article-card, .letter-card, .hub-card, .interview-card, .artwork-card, .book-card, .diwan-card, .about-wrapper, .privacy-panel, .contact-card, .poems-hub-wrapper',
    );
    if (!cards.length || !('IntersectionObserver' in window)) {
        return;
    }

    if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        return;
    }

    const reveal = (el) => {
        el.style.opacity = '1';
        el.style.transform = 'translateY(0)';
    };

    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    reveal(entry.target);
                    observer.unobserve(entry.target);
                }
            });
        },
        { rootMargin: '200px 0px', threshold: 0.01 },
    );

    const preloadBoundary = window.innerHeight + 200;
    cards.forEach((card) => {
        const rect = card.getBoundingClientRect();
        if (rect.top <= preloadBoundary) {
            return;
        }
        card.style.opacity = '0';
        card.style.transform = 'translateY(20px)';
        card.style.transition = 'opacity 0.35s ease, transform 0.35s ease';
        observer.observe(card);
    });
}

function initNavbarAutoClose() {
    const collapseEl = document.querySelector('.navbar-collapse');
    if (!collapseEl) {
        return;
    }

    const hideNavbar = () => {
        if (!collapseEl.classList.contains('show')) {
            return;
        }
        const bsCollapse = window.bootstrap?.Collapse?.getInstance(collapseEl);
        if (bsCollapse) {
            bsCollapse.hide();
        }
    };

    document.querySelectorAll('.navbar-nav .nav-link').forEach((link) => {
        link.addEventListener('click', () => {
            if (link.classList.contains('dropdown-toggle')) {
                return;
            }
            hideNavbar();
        });
    });

    document.querySelectorAll('.dropdown-menu .dropdown-item').forEach((item) => {
        item.addEventListener('click', hideNavbar);
    });
}

function highlightActiveDropdownItem() {
    const currentPath = window.location.pathname.replace(/\/+$/, '') || '/';
    document.querySelectorAll('.dropdown-menu .dropdown-item').forEach((el) => {
        try {
            const targetPath = new URL(el.href, window.location.origin).pathname.replace(/\/+$/, '') || '/';
            if (targetPath === currentPath) {
                el.classList.add('active', 'fw-bold');
            }
        } catch {
            // Ignore malformed hrefs
        }
    });
}

function initBgLazyLoad() {
    const lazyEls = document.querySelectorAll('.bg-lazy');
    if (!lazyEls.length) {
        return;
    }

    const applyBg = (el) => {
        if (el.dataset.bg) {
            el.style.backgroundImage = `url('${el.dataset.bg}')`;
        }
        el.classList.remove('bg-lazy');
    };

    if (!('IntersectionObserver' in window)) {
        lazyEls.forEach(applyBg);
        return;
    }

    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    applyBg(entry.target);
                    observer.unobserve(entry.target);
                }
            });
        },
        { rootMargin: '200px 0px' },
    );

    lazyEls.forEach((el) => observer.observe(el));
}

function initViewSwitcher() {
    const STORAGE_KEY = 'site-view-mode';
    const fab = document.getElementById('viewFab');
    const panel = document.getElementById('viewPanel');
    const closeBtn = document.getElementById('viewPanelClose');
    const options = document.querySelectorAll('.view-option');

    if (!fab || !panel) {
        return;
    }

    const isMobileDevice = () => window.innerWidth <= 768;
    const naturalView = () => (isMobileDevice() ? 'mobile' : 'desktop');

    const getCurrentView = () => {
        const param = new URLSearchParams(window.location.search).get('view');
        if (param === 'mobile' || param === 'desktop') {
            return param;
        }
        const root = document.documentElement;
        if (root.classList.contains('view-mobile')) {
            return 'mobile';
        }
        if (root.classList.contains('view-desktop')) {
            return 'desktop';
        }
        return null;
    };

    const buildUrl = (view) => {
        const url = new URL(window.location.href);
        url.searchParams.set('view', view);
        return url.toString();
    };

    const setActiveOption = (view) => {
        options.forEach((opt) => {
            opt.classList.toggle('active', opt.getAttribute('data-view') === view);
        });
    };

    const openPanel = () => {
        panel.classList.add('show');
        fab.classList.add('active');
    };

    const closePanel = () => {
        panel.classList.remove('show');
        fab.classList.remove('active');
    };

    const urlParam = new URLSearchParams(window.location.search).get('view');
    if (urlParam === 'natural') {
        try {
            localStorage.removeItem(STORAGE_KEY);
        } catch {
            // Ignore storage restrictions
        }
    } else if (urlParam === 'mobile' || urlParam === 'desktop') {
        try {
            localStorage.setItem(STORAGE_KEY, urlParam);
        } catch {
            // Ignore storage restrictions
        }
    }

    const currentView = getCurrentView() || naturalView();
    setActiveOption(currentView);

    fab.addEventListener('click', () => {
        if (panel.classList.contains('show')) {
            closePanel();
        } else {
            openPanel();
        }
    });

    if (closeBtn) {
        closeBtn.addEventListener('click', closePanel);
    }

    document.addEventListener('click', (e) => {
        if (!panel.contains(e.target) && !fab.contains(e.target)) {
            closePanel();
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            closePanel();
        }
    });

    options.forEach((option) => {
        option.addEventListener('click', () => {
            const view = option.getAttribute('data-view');
            if (!view) {
                return;
            }
            closePanel();

            if (view !== naturalView()) {
                try {
                    localStorage.setItem(STORAGE_KEY, view);
                } catch {
                    // Ignore storage restrictions
                }
                window.location.href = buildUrl(view);
            } else {
                try {
                    localStorage.removeItem(STORAGE_KEY);
                } catch {
                    // Ignore storage restrictions
                }
                window.location.href = buildUrl('natural');
            }
        });
    });
}

function initBackButton() {
    const backBtn = document.getElementById('back-btn');
    if (!backBtn) {
        return;
    }

    backBtn.addEventListener('click', (e) => {
        if (window.history.length > 1 && document.referrer && document.referrer.startsWith(window.location.origin)) {
            e.preventDefault();
            window.history.back();
        }
    });
}

function initNavbarScrollState() {
    const navbar = document.getElementById('siteNavbar');
    if (!navbar) {
        return;
    }

    const update = () => {
        navbar.classList.toggle('navbar-scrolled', window.scrollY > 20);
    };

    window.addEventListener('scroll', update, { passive: true });
    update();
}

document.addEventListener('DOMContentLoaded', () => {
    initScrollReveal();
    initNavbarScrollState();
    initNavbarAutoClose();
    highlightActiveDropdownItem();
    initBgLazyLoad();
    initViewSwitcher();
    initGlobalSearch();
    initBackButton();
});
