/**
 * home-scroll.js — Homepage scroll progress, stat counters, reveal, and editorial quote carousel.
 */

const prefersReducedMotion = () =>
    Boolean(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);

function initSmoothScrollLinks() {
    document.querySelectorAll('.smooth-scroll').forEach((anchor) => {
        anchor.addEventListener('click', (e) => {
            const href = anchor.getAttribute('href');
            if (!href) {
                return;
            }
            const target = document.querySelector(href);
            if (!target) {
                return;
            }
            e.preventDefault();
            target.scrollIntoView({ behavior: prefersReducedMotion() ? 'auto' : 'smooth' });
        });
    });
}

function initScrollProgress() {
    const progressBar = document.getElementById('scrollProgress');
    if (!progressBar) {
        return;
    }

    let ticking = false;

    const updateProgress = () => {
        const scrollTop = window.pageYOffset || document.documentElement.scrollTop;
        const docHeight = document.documentElement.scrollHeight - document.documentElement.clientHeight;
        const ratio = docHeight > 0 ? Math.max(0, Math.min(1, scrollTop / docHeight)) : 0;
        progressBar.style.transform = `scaleY(${ratio})`;
        ticking = false;
    };

    window.addEventListener(
        'scroll',
        () => {
            if (!ticking) {
                window.requestAnimationFrame(updateProgress);
                ticking = true;
            }
        },
        { passive: true },
    );

    updateProgress();
}

function animateCounter(el) {
    const target = Number.parseInt(el.getAttribute('data-target') || '0', 10);
    if (!Number.isFinite(target) || target <= 0) {
        el.textContent = '0';
        return;
    }

    if (prefersReducedMotion()) {
        el.textContent = String(target);
        return;
    }

    const duration = 600;
    const startTime = performance.now();

    const step = (now) => {
        const elapsed = now - startTime;
        const t = Math.min(1, elapsed / duration);
        // Cubic ease-out
        const eased = 1 - Math.pow(1 - t, 3);
        el.textContent = String(Math.round(target * eased));

        if (t < 1) {
            window.requestAnimationFrame(step);
        } else {
            el.textContent = String(target);
        }
    };

    window.requestAnimationFrame(step);
}

function initStatsCounters() {
    const statNumbers = document.querySelectorAll('.stat-number[data-target]');
    if (!statNumbers.length) {
        return;
    }

    if (prefersReducedMotion() || !('IntersectionObserver' in window)) {
        statNumbers.forEach((el) => {
            el.textContent = el.getAttribute('data-target') || '0';
        });
        return;
    }

    const statsObserver = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    animateCounter(entry.target);
                    statsObserver.unobserve(entry.target);
                }
            });
        },
        { threshold: 0.35 },
    );

    statNumbers.forEach((el) => statsObserver.observe(el));
}

function initRevealAnimations() {
    const revealEls = document.querySelectorAll('.reveal-up, .reveal-scale, .reveal-left, .reveal-right');
    if (!revealEls.length) {
        return;
    }

    if (prefersReducedMotion() || !('IntersectionObserver' in window)) {
        revealEls.forEach((el) => el.classList.add('visible'));
        return;
    }

    const scrollObserver = new IntersectionObserver(
        (entries, observer) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('visible');
                    observer.unobserve(entry.target);
                }
            });
        },
        {
            root: null,
            rootMargin: '80px 0px',
            threshold: 0.08,
        },
    );

    revealEls.forEach((el) => scrollObserver.observe(el));
}

function initQuoteCarousel() {
    const dots = document.querySelectorAll('.quote-dot');
    const slides = document.querySelectorAll('.quote-slide');
    const prevBtn = document.getElementById('quotePrevBtn');
    const nextBtn = document.getElementById('quoteNextBtn');
    const quoteProgressBar = document.getElementById('quoteProgressBar');
    const totalQuotes = slides.length;

    if (totalQuotes === 0) {
        return;
    }

    let currentQuote = -1;

    const setActiveQuote = (index) => {
        const normalized = ((index % totalQuotes) + totalQuotes) % totalQuotes;
        if (normalized === currentQuote) {
            return;
        }
        currentQuote = normalized;
        slides.forEach((s, i) => {
            s.classList.toggle('active', i === normalized);
        });
        dots.forEach((d, i) => {
            const isActive = i === normalized;
            d.classList.toggle('active', isActive);
            d.setAttribute('aria-pressed', isActive ? 'true' : 'false');
        });
        if (quoteProgressBar) {
            const pct = ((normalized + 1) / totalQuotes) * 100;
            quoteProgressBar.style.setProperty('--progress', `${pct}%`);
        }
    };

    dots.forEach((dot, i) => {
        dot.addEventListener('click', () => setActiveQuote(i));
    });

    prevBtn?.addEventListener('click', () => setActiveQuote(currentQuote - 1));
    nextBtn?.addEventListener('click', () => setActiveQuote(currentQuote + 1));

    setActiveQuote(0);
}

document.addEventListener('DOMContentLoaded', () => {
    initSmoothScrollLinks();
    initScrollProgress();
    initStatsCounters();
    initRevealAnimations();
    initQuoteCarousel();
});
