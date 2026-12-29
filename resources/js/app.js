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

    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.style.opacity = '1';
                    entry.target.style.transform = 'translateY(0)';
                    observer.unobserve(entry.target);
                }
            });
        },
        { threshold: 0.08 },
    );

    cards.forEach((card) => {
        card.style.opacity = '0';
        card.style.transform = 'translateY(20px)';
        card.style.transition = 'opacity 0.45s ease, transform 0.45s ease';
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

    const currentView = getCurrentView() || naturalView();
    setActiveOption(currentView);

    if (!localStorage.getItem(STORAGE_KEY)) {
        localStorage.setItem(STORAGE_KEY, naturalView());
    }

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
            localStorage.setItem(STORAGE_KEY, view);
            closePanel();

            if (view !== naturalView()) {
                window.location.href = buildUrl(view);
            } else {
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

document.addEventListener('DOMContentLoaded', () => {
    initScrollReveal();
    initNavbarAutoClose();
    highlightActiveDropdownItem();
    initBgLazyLoad();
    initViewSwitcher();
    initGlobalSearch();
    initBackButton();
});
