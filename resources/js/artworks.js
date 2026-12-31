/**
 * artworks.js — Gallery lightbox for the Artworks and AI Portraits galleries.
 * Supports interruptible open/close transitions, prev/next navigation, keyboard arrows,
 * mobile swipe, and 90° rotation.
 */

document.addEventListener('DOMContentLoaded', () => {
    const cards = document.querySelectorAll('.artwork-card');
    const lightbox = document.getElementById('artwork-lightbox');
    const lbImg = document.getElementById('lightbox-img');
    const lbLabel = document.getElementById('lightbox-label');
    const closeBtn = document.getElementById('artwork-close');
    const prevBtn = document.getElementById('artwork-prev');
    const nextBtn = document.getElementById('artwork-next');
    const rotateBtn = document.getElementById('rotate-btn');
    const counter = document.getElementById('lightbox-counter');

    if (!cards.length || !lightbox || !lbImg || !lbLabel) return;

    let current = 0;
    let rotation = 0;
    let touchStartX = 0;
    let isOpen = false;
    let closeTimer = null;
    let lastTrigger = null;

    const prefersReducedMotion = () =>
        Boolean(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);

    const items = Array.from(cards).map((card) => ({
        src: card.dataset.src || '',
        label: card.dataset.label || '',
    }));

    function show(index, direction = null) {
        current = (index + items.length) % items.length;
        lbImg.setAttribute('src', items[current].src);
        lbImg.alt = items[current].label;
        lbLabel.textContent = items[current].label;
        rotation = 0;
        if (counter) {
            counter.textContent = `${current + 1} / ${items.length}`;
        }

        if (direction && !prefersReducedMotion()) {
            // RTL: next enters from left (-18px), prev enters from right (+18px)
            const offset = direction === 'next' ? -18 : 18;
            lbImg.style.transition = 'none';
            lbImg.style.opacity = '0.35';
            lbImg.style.transform = `translateX(${offset}px) rotate(0deg)`;
            void lbImg.offsetWidth;
            lbImg.style.transition = 'transform 180ms var(--ease-out), opacity 180ms var(--ease-out)';
            lbImg.style.opacity = '1';
            lbImg.style.transform = 'translateX(0px) rotate(0deg)';
        } else {
            lbImg.style.transition = 'transform 240ms var(--ease-out)';
            lbImg.style.opacity = '1';
            lbImg.style.transform = 'rotate(0deg)';
        }
    }

    function open(index, trigger) {
        if (closeTimer !== null) {
            window.clearTimeout(closeTimer);
            closeTimer = null;
        }
        lastTrigger = trigger || null;
        isOpen = true;
        show(index);
        lightbox.style.display = 'flex';
        // Force a frame so CSS transitions retarget smoothly from opacity 0 / scale(0.96).
        window.requestAnimationFrame(() => {
            if (isOpen) {
                lightbox.classList.add('is-open');
            }
        });
        document.body.style.overflow = 'hidden';
        closeBtn?.focus({ preventScroll: true });
    }

    function close() {
        if (!isOpen) return;
        isOpen = false;
        lightbox.classList.remove('is-open');
        document.body.style.overflow = '';

        closeTimer = window.setTimeout(() => {
            if (!isOpen) {
                lightbox.style.display = 'none';
                lbImg.setAttribute('src', 'data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7');
            }
            closeTimer = null;
        }, 180);

        if (lastTrigger && typeof lastTrigger.focus === 'function') {
            lastTrigger.focus({ preventScroll: true });
        }
    }

    cards.forEach((card, index) => {
        card.addEventListener('click', () => open(index, card));
    });

    closeBtn?.addEventListener('click', close);
    prevBtn?.addEventListener('click', () => show(current - 1, 'prev'));
    nextBtn?.addEventListener('click', () => show(current + 1, 'next'));
    lightbox.addEventListener('click', (event) => {
        if (event.target === lightbox) {
            close();
        }
    });

    rotateBtn?.addEventListener('click', (event) => {
        event.stopPropagation();
        rotation += 90;
        const isFlipped = rotation % 180 !== 0;

        if (isFlipped) {
            const imgRect = lbImg.getBoundingClientRect();
            const viewW = window.innerWidth * 0.70;
            const viewH = window.innerHeight * 0.75;
            const renderedW = imgRect.width;
            const renderedH = imgRect.height;

            if (renderedW > 0 && renderedH > 0) {
                const scaleW = viewW / renderedH;
                const scaleH = viewH / renderedW;
                const scale = Math.min(scaleW, scaleH, 1);
                lbImg.style.transform = `rotate(${rotation}deg) scale(${scale})`;
                return;
            }
        }

        lbImg.style.transform = `rotate(${rotation}deg)`;
    });

    // Swipe support for mobile
    lightbox.addEventListener('touchstart', (event) => {
        touchStartX = event.changedTouches[0].screenX;
    }, { passive: true });

    lightbox.addEventListener('touchend', (event) => {
        const diff = touchStartX - event.changedTouches[0].screenX;
        if (Math.abs(diff) > 50) {
            if (diff > 0) {
                show(current + 1, 'next');
            } else {
                show(current - 1, 'prev');
            }
        }
    }, { passive: true });

    document.addEventListener('keydown', (event) => {
        if (!isOpen) return;
        if (event.key === 'Escape') close();
        if (event.key === 'ArrowRight') show(current - 1, 'prev');
        if (event.key === 'ArrowLeft') show(current + 1, 'next');
    });
});
