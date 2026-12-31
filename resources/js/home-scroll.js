/**
 * home-scroll.js — Compositor-first scroll progress (CSS scroll-timeline with JS fallback),
 * choreographed stats wave, reveal animations, direction-aware quote carousel,
 * and fine-pointer archival gallery sheen.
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

    // Native CSS Scroll-Driven Animation handles this 100% off the main thread when supported
    if (
        !prefersReducedMotion() &&
        typeof CSS !== 'undefined' &&
        typeof CSS.supports === 'function' &&
        CSS.supports('animation-timeline', 'scroll()')
    ) {
        return;
    }

    let ticking = false;

    const updateProgress = () => {
        const scrollTop = window.pageYOffset || document.documentElement.scrollTop;
        const docHeight = document.documentElement.scrollHeight - document.documentElement.clientHeight;
        const ratio = docHeight > 0 ? Math.max(0, Math.min(1, scrollTop / docHeight)) : 0;
        progressBar.style.transform = `scaleX(${ratio})`;
        ticking = false;
    };

    const scheduleUpdate = () => {
        if (!ticking) {
            window.requestAnimationFrame(updateProgress);
            ticking = true;
        }
    };

    window.addEventListener('scroll', scheduleUpdate, { passive: true });
    window.addEventListener('resize', scheduleUpdate, { passive: true });
    updateProgress();
}

function initArchivalSheen() {
    if (
        prefersReducedMotion() ||
        !window.matchMedia ||
        !window.matchMedia('(hover: hover) and (pointer: fine)').matches
    ) {
        return;
    }

    const hosts = document.querySelectorAll('.archival-sheen-host');
    if (!hosts.length) {
        return;
    }

    hosts.forEach((host) => {
        const sheen = host.querySelector('.archival-sheen');
        if (!sheen) {
            return;
        }

        let rafId = null;
        let nextX = 50;
        let nextY = 50;

        const commit = () => {
            rafId = null;
            // Mutate only the leaf sheen element so no children suffer style recalculation
            sheen.style.setProperty('--sheen-x', `${nextX.toFixed(1)}%`);
            sheen.style.setProperty('--sheen-y', `${nextY.toFixed(1)}%`);
        };

        host.addEventListener('pointermove', (event) => {
            const rect = host.getBoundingClientRect();
            if (rect.width <= 0 || rect.height <= 0) {
                return;
            }
            nextX = Math.max(0, Math.min(100, ((event.clientX - rect.left) / rect.width) * 100));
            nextY = Math.max(0, Math.min(100, ((event.clientY - rect.top) / rect.height) * 100));
            if (rafId === null) {
                rafId = window.requestAnimationFrame(commit);
            }
        }, { passive: true });

        host.addEventListener('pointerleave', () => {
            if (rafId !== null) {
                window.cancelAnimationFrame(rafId);
                rafId = null;
            }
        }, { passive: true });
    });
}

function initShowcaseTilt() {
    if (
        prefersReducedMotion() ||
        !window.matchMedia ||
        !window.matchMedia('(hover: hover) and (pointer: fine)').matches
    ) {
        return;
    }

    const cards = document.querySelectorAll('.hub-preview-card');
    if (!cards.length) {
        return;
    }

    const MAX_TILT_DEG = 3.2;
    const LERP = 0.14;

    cards.forEach((card) => {
        let targetRx = 0;
        let targetRy = 0;
        let currentRx = 0;
        let currentRy = 0;
        let hovering = false;
        let rafId = null;

        const tick = () => {
            currentRx += (targetRx - currentRx) * LERP;
            currentRy += (targetRy - currentRy) * LERP;

            const settled = !hovering && Math.abs(currentRx) < 0.03 && Math.abs(currentRy) < 0.03;
            if (settled) {
                card.style.transform = '';
                card.style.transition = '';
                rafId = null;
                return;
            }

            const lift = hovering ? -4 : 0;
            card.style.transform = `perspective(900px) rotateX(${currentRx.toFixed(2)}deg) rotateY(${currentRy.toFixed(2)}deg) translateY(${lift}px)`;
            rafId = window.requestAnimationFrame(tick);
        };

        card.addEventListener('pointerenter', () => {
            hovering = true;
            card.style.transition = 'box-shadow var(--duration-ui) var(--ease-out)';
            if (rafId === null) {
                rafId = window.requestAnimationFrame(tick);
            }
        }, { passive: true });

        card.addEventListener('pointermove', (event) => {
            const rect = card.getBoundingClientRect();
            if (rect.width <= 0 || rect.height <= 0) {
                return;
            }
            const nx = ((event.clientX - rect.left) / rect.width) * 2 - 1;
            const ny = ((event.clientY - rect.top) / rect.height) * 2 - 1;
            targetRy = nx * MAX_TILT_DEG;
            targetRx = -ny * MAX_TILT_DEG;
        }, { passive: true });

        card.addEventListener('pointerleave', () => {
            hovering = false;
            targetRx = 0;
            targetRy = 0;
            if (rafId === null) {
                rafId = window.requestAnimationFrame(tick);
            }
        }, { passive: true });
    });
}

function animateCounter(el, delayMs) {
    const target = Number.parseInt(el.getAttribute('data-target') || '0', 10);
    if (!Number.isFinite(target) || target <= 0) {
        el.textContent = '0';
        return;
    }

    if (prefersReducedMotion()) {
        el.textContent = String(target);
        return;
    }

    const run = () => {
        const duration = 650;
        const startTime = performance.now();

        const step = (now) => {
            const elapsed = now - startTime;
            const t = Math.min(1, elapsed / duration);
            // Exponential ease-out matching --ease-out feel
            const eased = 1 - Math.pow(1 - t, 4);
            el.textContent = String(Math.round(target * eased));

            if (t < 1) {
                window.requestAnimationFrame(step);
            } else {
                el.textContent = String(target);
            }
        };

        window.requestAnimationFrame(step);
    };

    if (delayMs > 0) {
        window.setTimeout(run, delayMs);
    } else {
        run();
    }
}

function initStatsWave() {
    const section = document.getElementById('statsSection');
    const statNumbers = document.querySelectorAll('.stat-number[data-target]');
    if (!statNumbers.length) {
        return;
    }

    const waveDelays = [0, 60, 105, 135];

    const triggerAll = () => {
        section?.classList.add('is-visible');
        statNumbers.forEach((el, index) => {
            animateCounter(el, prefersReducedMotion() ? 0 : (waveDelays[index] ?? 150));
        });
    };

    if (prefersReducedMotion() || !('IntersectionObserver' in window) || !section) {
        triggerAll();
        return;
    }

    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    triggerAll();
                    observer.unobserve(entry.target);
                }
            });
        },
        { threshold: 0.25 },
    );

    observer.observe(section);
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
    const carousel = document.getElementById('quoteCarousel');
    const dots = document.querySelectorAll('.quote-dot');
    const slides = document.querySelectorAll('.quote-slide');
    const prevBtn = document.getElementById('quotePrevBtn');
    const nextBtn = document.getElementById('quoteNextBtn');
    const quoteProgressBar = document.getElementById('quoteProgressBar');
    const totalQuotes = slides.length;

    if (totalQuotes === 0) {
        return;
    }

    let currentQuote = 0;
    let touchStartX = 0;

    const clearSlideStateClasses = (slide) => {
        slide.classList.remove('active', 'is-exit-next', 'is-exit-prev', 'is-enter-next', 'is-enter-prev');
    };

    const updateIndicators = (index) => {
        dots.forEach((d, i) => {
            const isActive = i === index;
            d.classList.toggle('active', isActive);
            d.setAttribute('aria-pressed', isActive ? 'true' : 'false');
        });
        if (quoteProgressBar) {
            const pct = ((index + 1) / totalQuotes) * 100;
            quoteProgressBar.style.setProperty('--progress', `${pct}%`);
        }
    };

    const goToQuote = (targetIndex, explicitDirection = null) => {
        const nextIndex = ((targetIndex % totalQuotes) + totalQuotes) % totalQuotes;
        if (nextIndex === currentQuote) {
            return;
        }

        const direction = explicitDirection ?? (nextIndex > currentQuote ? 'next' : 'prev');
        const leaving = slides[currentQuote];
        const entering = slides[nextIndex];
        currentQuote = nextIndex;

        // Clean any in-flight animations so rapid clicks never stack or stall
        slides.forEach((slide) => {
            if (slide !== leaving && slide !== entering) {
                clearSlideStateClasses(slide);
            }
        });

        updateIndicators(nextIndex);

        if (prefersReducedMotion()) {
            clearSlideStateClasses(leaving);
            clearSlideStateClasses(entering);
            entering.classList.add('active');
            return;
        }

        clearSlideStateClasses(leaving);
        leaving.classList.add(direction === 'next' ? 'is-exit-next' : 'is-exit-prev');

        clearSlideStateClasses(entering);
        entering.classList.add(direction === 'next' ? 'is-enter-next' : 'is-enter-prev');

        // Force layout start frame, then transition cleanly to settled active state
        void entering.offsetWidth;
        window.requestAnimationFrame(() => {
            entering.classList.remove('is-enter-next', 'is-enter-prev');
            entering.classList.add('active');
        });
    };

    dots.forEach((dot, i) => {
        dot.addEventListener('click', () => goToQuote(i));
    });

    prevBtn?.addEventListener('click', () => goToQuote(currentQuote - 1, 'prev'));
    nextBtn?.addEventListener('click', () => goToQuote(currentQuote + 1, 'next'));

    // Touch swipe support on the quote stage (RTL: swipe left -> next, swipe right -> prev)
    carousel?.addEventListener(
        'touchstart',
        (event) => {
            touchStartX = event.changedTouches[0].screenX;
        },
        { passive: true },
    );

    carousel?.addEventListener(
        'touchend',
        (event) => {
            const diff = touchStartX - event.changedTouches[0].screenX;
            if (Math.abs(diff) > 40) {
                if (diff > 0) {
                    goToQuote(currentQuote + 1, 'next');
                } else {
                    goToQuote(currentQuote - 1, 'prev');
                }
            }
        },
        { passive: true },
    );

    // Initialize first slide cleanly
    slides.forEach((s, i) => {
        clearSlideStateClasses(s);
        if (i === 0) {
            s.classList.add('active');
        }
    });
    updateIndicators(0);
}

document.addEventListener('DOMContentLoaded', () => {
    initSmoothScrollLinks();
    initScrollProgress();
    initArchivalSheen();
    initShowcaseTilt();
    initStatsWave();
    initRevealAnimations();
    initQuoteCarousel();
});
