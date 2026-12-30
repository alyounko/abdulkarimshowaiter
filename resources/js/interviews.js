/**
 * interviews.js — Video lightbox for the Interviews page.
 * Handles interruptible open/close transitions and click-to-play YouTube embed with optional start offset.
 */

document.addEventListener('DOMContentLoaded', () => {
    const thumbs = document.querySelectorAll('.interview-thumb');
    const overlay = document.getElementById('video-overlay');
    const iframe = document.getElementById('video-iframe');
    const closeBtn = document.getElementById('video-close-btn');

    if (!thumbs.length || !overlay || !iframe) return;

    let isOpen = false;
    let closeTimer = null;
    let lastTrigger = null;

    function buildEmbedUrl(videoId, startSeconds) {
        const parsedStart = Number.parseInt(startSeconds ?? '', 10);
        const startParam = Number.isInteger(parsedStart) && parsedStart > 0
            ? `&start=${parsedStart}`
            : '';

        return `https://www.youtube.com/embed/${videoId}?autoplay=1&rel=0${startParam}`;
    }

    function openVideo(videoId, startSeconds, trigger) {
        if (closeTimer !== null) {
            window.clearTimeout(closeTimer);
            closeTimer = null;
        }
        lastTrigger = trigger || null;
        isOpen = true;
        iframe.src = buildEmbedUrl(videoId, startSeconds);
        overlay.style.display = 'flex';
        window.requestAnimationFrame(() => {
            if (isOpen) {
                overlay.classList.add('is-open');
            }
        });
        document.body.style.overflow = 'hidden';
        closeBtn?.focus({ preventScroll: true });
    }

    function closeVideo() {
        if (!isOpen) return;
        isOpen = false;
        overlay.classList.remove('is-open');
        document.body.style.overflow = '';

        closeTimer = window.setTimeout(() => {
            if (!isOpen) {
                iframe.src = '';
                overlay.style.display = 'none';
            }
            closeTimer = null;
        }, 180);

        if (lastTrigger && typeof lastTrigger.focus === 'function') {
            lastTrigger.focus({ preventScroll: true });
        }
    }

    thumbs.forEach((thumb) => {
        thumb.addEventListener('click', () => {
            const id = thumb.dataset.videoId;
            if (id) {
                openVideo(id, thumb.dataset.startSeconds, thumb.querySelector('button') || thumb);
            }
        });
    });

    closeBtn?.addEventListener('click', closeVideo);
    overlay.addEventListener('click', (e) => {
        if (e.target === overlay) closeVideo();
    });
    document.addEventListener('keydown', (e) => {
        if (isOpen && e.key === 'Escape') closeVideo();
    });
});
