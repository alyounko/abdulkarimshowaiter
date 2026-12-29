/**
 * artworks.js — Gallery lightbox for the Artworks and AI Portraits galleries.
 * Supports click-to-open, prev/next navigation, keyboard arrows, mobile swipe, and 90° rotation.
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
    const items = Array.from(cards).map((card) => ({
        src: card.dataset.src || '',
        label: card.dataset.label || '',
    }));

    function show(index) {
        current = (index + items.length) % items.length;
        lbImg.src = items[current].src;
        lbImg.alt = items[current].label;
        lbLabel.textContent = items[current].label;
        rotation = 0;
        lbImg.style.transform = 'rotate(0deg)';
        if (counter) {
            counter.textContent = `${current + 1} / ${items.length}`;
        }
    }

    function open(index) {
        show(index);
        lightbox.style.display = 'flex';
        document.body.style.overflow = 'hidden';
    }

    function close() {
        lightbox.style.display = 'none';
        document.body.style.overflow = '';
    }

    cards.forEach((card, index) => {
        card.addEventListener('click', () => open(index));
    });

    closeBtn?.addEventListener('click', close);
    prevBtn?.addEventListener('click', () => show(current - 1));
    nextBtn?.addEventListener('click', () => show(current + 1));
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
                show(current + 1);
            } else {
                show(current - 1);
            }
        }
    }, { passive: true });

    document.addEventListener('keydown', (event) => {
        if (lightbox.style.display === 'none') return;
        if (event.key === 'Escape') close();
        if (event.key === 'ArrowRight') show(current - 1);
        if (event.key === 'ArrowLeft') show(current + 1);
    });
});
