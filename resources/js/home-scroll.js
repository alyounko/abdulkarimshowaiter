/**
 * home-scroll.js — Homepage scroll effects and hero interactions.
 */

function initHeroPanelClose() {
    const heroClose = document.getElementById('hero-close');
    const heroPanel = document.getElementById('hero-panel');
    if (!heroClose || !heroPanel) {
        return;
    }

    heroClose.addEventListener('click', () => {
        heroPanel.style.transition = 'opacity 0.4s ease, transform 0.4s ease';
        heroPanel.style.opacity = '0';
        heroPanel.style.transform = 'translateY(-20px)';
        window.setTimeout(() => {
            heroPanel.style.display = 'none';
        }, 400);
    });
}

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
            target.scrollIntoView({ behavior: 'smooth' });
        });
    });
}

function initScrollProgress() {
    const progressBar = document.getElementById('scrollProgress');
    const particlesContainer = document.getElementById('scrollParticles');
    if (!progressBar) {
        return;
    }

    let lastScrollY = 0;
    let particleCount = 0;

    window.addEventListener(
        'scroll',
        () => {
            const scrollTop = window.pageYOffset || document.documentElement.scrollTop;
            const docHeight = document.documentElement.scrollHeight - document.documentElement.clientHeight;
            const progress = docHeight > 0 ? (scrollTop / docHeight) * 100 : 0;
            progressBar.style.height = `${progress}%`;

            if (particlesContainer && Math.abs(scrollTop - lastScrollY) > 30 && particleCount < 20) {
                const particle = document.createElement('div');
                particle.className = 'scroll-particle';
                particle.style.top = `${progress}%`;
                particle.style.animationDelay = `${Math.random() * 0.5}s`;
                particlesContainer.appendChild(particle);
                particleCount++;

                window.setTimeout(() => {
                    if (particle.parentNode) {
                        particle.parentNode.removeChild(particle);
                    }
                    particleCount--;
                }, 1500);
            }

            lastScrollY = scrollTop;
        },
        { passive: true },
    );
}

function initHeroTyping() {
    const typingEl = document.getElementById('heroTyping');
    if (!typingEl) {
        return;
    }

    const phrases = ['الطبيب', 'الشاعر', 'والفنان التشكيلي'];
    let phraseIndex = 0;
    let charIndex = 0;
    let isDeleting = false;

    const typeLoop = () => {
        const current = phrases[phraseIndex];
        let typeSpeed;

        if (isDeleting) {
            charIndex--;
            typeSpeed = 50;
        } else {
            charIndex++;
            typeSpeed = 100;
        }

        typingEl.textContent = current.substring(0, charIndex);

        if (!isDeleting && charIndex === current.length) {
            typeSpeed = 2000;
            isDeleting = true;
        } else if (isDeleting && charIndex === 0) {
            isDeleting = false;
            phraseIndex = (phraseIndex + 1) % phrases.length;
            typeSpeed = 400;
        }

        window.setTimeout(typeLoop, typeSpeed);
    };

    window.setTimeout(typeLoop, 800);
}

function animateCounter(el) {
    const target = Number.parseInt(el.getAttribute('data-target') || '0', 10);
    if (!Number.isFinite(target) || target <= 0) {
        el.textContent = '0';
        return;
    }

    let current = 0;
    const increment = Math.max(1, Math.floor(target / 60));
    const duration = 1500;
    const stepTime = duration / (target / increment);

    const timer = window.setInterval(() => {
        current += increment;
        if (current >= target) {
            current = target;
            window.clearInterval(timer);
        }
        el.textContent = String(current);
    }, stepTime);
}

function initStatsCounters() {
    const statNumbers = document.querySelectorAll('.stat-number[data-target]');
    if (!statNumbers.length) {
        return;
    }

    if (!('IntersectionObserver' in window)) {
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
        { threshold: 0.5 },
    );

    statNumbers.forEach((el) => statsObserver.observe(el));
}

function initRevealAnimations() {
    const revealEls = document.querySelectorAll('.reveal-up, .reveal-scale, .reveal-left, .reveal-right');
    if (!revealEls.length) {
        return;
    }

    if (!('IntersectionObserver' in window)) {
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
            rootMargin: '0px',
            threshold: 0.15,
        },
    );

    revealEls.forEach((el) => scrollObserver.observe(el));
}

function initQuoteCarousel() {
    const quoteWrapper = document.getElementById('quotePinWrapper');
    const dots = document.querySelectorAll('.quote-dot');
    const slides = document.querySelectorAll('.quote-slide');
    const quoteProgressBar = document.getElementById('quoteProgressBar');
    const totalQuotes = slides.length;

    if (!quoteWrapper || totalQuotes === 0) {
        return;
    }

    let currentQuote = -1;
    let ticking = false;

    const setActiveQuote = (index) => {
        if (index === currentQuote || index < 0 || index >= totalQuotes) {
            return;
        }
        currentQuote = index;
        slides.forEach((s, i) => {
            s.classList.toggle('active', i === index);
        });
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

    dots.forEach((dot, i) => {
        dot.addEventListener('click', () => {
            setActiveQuote(i);
            const wrapperH = quoteWrapper.offsetHeight;
            const viewH = window.innerHeight;
            const scrollable = wrapperH - viewH;
            if (scrollable > 0) {
                const wrapperTop = quoteWrapper.getBoundingClientRect().top + window.scrollY;
                const targetProgress = (i + 0.5) / totalQuotes;
                window.scrollTo({
                    top: wrapperTop + scrollable * targetProgress,
                    behavior: 'smooth',
                });
            }
        });
    });

    const onQuoteScroll = () => {
        const rect = quoteWrapper.getBoundingClientRect();
        const wrapperH = quoteWrapper.offsetHeight;
        const viewH = window.innerHeight;
        const scrollable = wrapperH - viewH;
        if (scrollable <= 0) {
            return;
        }

        const scrolled = -rect.top;
        if (scrolled < 0 || scrolled > scrollable) {
            return;
        }

        const progress = Math.max(0, Math.min(1, scrolled / scrollable));
        const idx = Math.min(Math.floor(progress * totalQuotes), totalQuotes - 1);
        setActiveQuote(idx);
    };

    window.addEventListener(
        'scroll',
        () => {
            if (!ticking) {
                window.requestAnimationFrame(() => {
                    onQuoteScroll();
                    ticking = false;
                });
                ticking = true;
            }
        },
        { passive: true },
    );

    setActiveQuote(0);
    onQuoteScroll();
}

document.addEventListener('DOMContentLoaded', () => {
    initHeroPanelClose();
    initSmoothScrollLinks();
    initScrollProgress();
    initHeroTyping();
    initStatsCounters();
    initRevealAnimations();
    initQuoteCarousel();
});
