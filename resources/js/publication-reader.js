import { initDownloadToasts } from './download-toast.js';

(() => {
    const STORAGE_KEY = 'site-view-mode';
    const root = document.documentElement;

    const param = new URLSearchParams(window.location.search).get('view');

    if (param === 'natural') {
        try {
            localStorage.removeItem(STORAGE_KEY);
        } catch {
            // Ignore storage restrictions
        }
    } else if (!root.classList.contains('view-mobile') && !root.classList.contains('view-desktop') && param !== 'mobile' && param !== 'desktop') {
        let saved = null;
        try {
            saved = localStorage.getItem(STORAGE_KEY);
        } catch {
            // Ignore storage restrictions
        }
        const coarsePointer = Boolean(window.matchMedia && window.matchMedia('(pointer: coarse)').matches);
        const physicalShortSide = Math.min(window.screen.width || window.innerWidth, window.screen.height || window.innerHeight);
        const natural = (coarsePointer && physicalShortSide <= 768) || window.innerWidth <= 768 ? 'mobile' : 'desktop';
        if (saved && saved !== natural) {
            if (saved === 'mobile') {
                root.classList.add('view-mobile');
            } else if (saved === 'desktop') {
                root.classList.add('view-desktop');
            }
        }
    }

    initDownloadToasts();

    const frame = document.getElementById('pdfFrame');
    const loading = document.getElementById('loading');
    const fallback = document.getElementById('readerFallback');

    if (!frame || !loading || !fallback) {
        return;
    }

    const pdfSrc = frame.getAttribute('src');

    const loadTimer = window.setTimeout(() => {
        loading.style.display = 'none';
    }, 5000);

    const showFallback = () => {
        window.clearTimeout(loadTimer);
        loading.style.display = 'none';
        frame.style.display = 'none';
        fallback.style.display = 'flex';
    };

    frame.addEventListener('load', () => {
        window.clearTimeout(loadTimer);
        loading.style.display = 'none';
    });

    frame.addEventListener('error', showFallback);

    // Verify the PDF is reachable without accessing frame.contentDocument,
    // which throws for built-in browser PDF viewers and would falsely trigger fallback.
    if (pdfSrc) {
        fetch(pdfSrc, { method: 'HEAD', mode: 'same-origin', cache: 'no-store' })
            .then((res) => {
                if (!res.ok) {
                    showFallback();
                }
            })
            .catch(showFallback);
    }
})();
