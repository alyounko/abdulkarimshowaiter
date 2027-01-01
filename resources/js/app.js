/**
 * Shared client-side utilities for every public page:
 * batched scroll reveal, navbar state, lazy backgrounds,
 * instant zero-reload view switcher, global search, and PDF download toasts.
 */

import { initDownloadToasts } from './download-toast.js';
import { initGlobalSearch } from './search.js';

function initScrollReveal() {
    const cards = document.querySelectorAll(
        '.article-card, .letter-card, .hub-card, .interview-card, .artwork-card, .book-card, .diwan-card, .about-wrapper, .contact-card, .poems-hub-wrapper',
    );
    if (!cards.length || !('IntersectionObserver' in window)) {
        return;
    }

    if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        return;
    }

    const preloadBoundary = window.innerHeight + 200;

    // Batch all layout reads first to avoid read/write layout thrashing
    const belowFold = [];
    cards.forEach((card) => {
        if (card.getBoundingClientRect().top > preloadBoundary) {
            belowFold.push(card);
        }
    });

    if (!belowFold.length) {
        return;
    }

    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.remove('is-reveal-pending');
                    entry.target.classList.add('is-revealed');
                    observer.unobserve(entry.target);
                }
            });
        },
        { rootMargin: '200px 0px', threshold: 0.01 },
    );

    // Batch all DOM writes together after reads
    belowFold.forEach((card) => {
        card.classList.add('is-reveal-pending');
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

function detectNaturalView() {
    const root = document.documentElement;
    // When viewport meta is forced to width=1140 on a phone, window.innerWidth reports 1140.
    // Rely on coarse pointer + physical screen width so phones always know their natural view is 'mobile'.
    const coarsePointer = Boolean(window.matchMedia && window.matchMedia('(pointer: coarse)').matches);
    const physicalShortSide = Math.min(window.screen.width || window.innerWidth, window.screen.height || window.innerHeight);

    if (coarsePointer && physicalShortSide <= 768) {
        return 'mobile';
    }

    if (root.classList.contains('view-desktop') && physicalShortSide <= 768) {
        return 'mobile';
    }

    return window.innerWidth <= 768 ? 'mobile' : 'desktop';
}

function initViewSwitcher() {
    const STORAGE_KEY = 'site-view-mode';
    const fab = document.getElementById('viewFab');
    const panel = document.getElementById('viewPanel');
    const closeBtn = document.getElementById('viewPanelClose');
    const options = document.querySelectorAll('.view-option');
    const root = document.documentElement;
    const viewportEl = document.querySelector('meta[name="viewport"]');

    if (!fab || !panel) {
        return;
    }

    const getCurrentView = () => {
        if (root.classList.contains('view-mobile')) {
            return 'mobile';
        }
        if (root.classList.contains('view-desktop')) {
            return 'desktop';
        }
        const param = new URLSearchParams(window.location.search).get('view');
        if (param === 'mobile' || param === 'desktop') {
            return param;
        }
        return null;
    };

    const setActiveOption = (view) => {
        options.forEach((opt) => {
            const isActive = opt.getAttribute('data-view') === view;
            opt.classList.toggle('active', isActive);
            opt.setAttribute('aria-pressed', isActive ? 'true' : 'false');
        });
    };

    const openPanel = () => {
        panel.classList.add('show');
        fab.classList.add('active');
        fab.setAttribute('aria-expanded', 'true');
    };

    const closePanel = () => {
        panel.classList.remove('show');
        fab.classList.remove('active');
        fab.setAttribute('aria-expanded', 'false');
    };

    const persistSessionMode = (mode) => {
        const syncUrl = new URL(window.location.href);
        syncUrl.searchParams.set('view', mode);

        const controller = typeof AbortController !== 'undefined' ? new AbortController() : null;
        const timeoutId = controller ? window.setTimeout(() => controller.abort(), 4000) : null;

        fetch(syncUrl.toString(), {
            method: 'GET',
            credentials: 'same-origin',
            signal: controller?.signal,
            headers: {
                'X-View-Mode-Sync': '1',
                'X-Requested-With': 'XMLHttpRequest',
            },
        })
            .catch(() => {
                // Silent fallback: client-side class + localStorage already applied
            })
            .finally(() => {
                if (timeoutId !== null) {
                    window.clearTimeout(timeoutId);
                }
            });
    };

    const applyViewInstantly = (targetView) => {
        const natural = detectNaturalView();
        const isOverride = targetView !== natural;

        root.classList.toggle('view-mobile', isOverride && targetView === 'mobile');
        root.classList.toggle('view-desktop', isOverride && targetView === 'desktop');

        if (viewportEl) {
            viewportEl.setAttribute(
                'content',
                isOverride && targetView === 'desktop'
                    ? 'width=1140'
                    : 'width=device-width, initial-scale=1.0',
            );
        }

        // Collapse mobile nav drawer if switching away from mobile view
        const collapseEl = document.querySelector('.navbar-collapse.show');
        if (collapseEl && targetView === 'desktop') {
            window.bootstrap?.Collapse?.getInstance(collapseEl)?.hide();
        }

        try {
            if (isOverride) {
                localStorage.setItem(STORAGE_KEY, targetView);
            } else {
                localStorage.removeItem(STORAGE_KEY);
            }
        } catch {
            // Ignore storage restrictions
        }

        // Keep address bar clean (remove any stale ?view= query param without reloading)
        const currentUrl = new URL(window.location.href);
        if (currentUrl.searchParams.has('view')) {
            currentUrl.searchParams.delete('view');
            window.history.replaceState(null, '', currentUrl.pathname + currentUrl.search + currentUrl.hash);
        }

        setActiveOption(targetView);
        persistSessionMode(isOverride ? targetView : 'natural');

        // Notify listeners (e.g. scroll progress fallback) that geometry changed
        window.dispatchEvent(new Event('resize'));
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

    const currentView = getCurrentView() || detectNaturalView();
    setActiveOption(currentView);
    fab.setAttribute('aria-expanded', 'false');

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
            applyViewInstantly(view);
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

    let isScrolled = false;
    const update = () => {
        const next = window.scrollY > 20;
        if (next !== isScrolled) {
            isScrolled = next;
            navbar.classList.toggle('navbar-scrolled', next);
        }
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
    initDownloadToasts();
    initBackButton();
});
