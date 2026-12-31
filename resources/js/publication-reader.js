/**
 * publication-reader.js — Mobile-first progressive PDF.js reader.
 * Streams pages on demand via HTTP Byte-Range requests (disableAutoFetch: true),
 * fits every page cleanly to screen width, virtualizes canvases for mobile memory safety,
 * and integrates archival download toast feedback.
 */

import { initDownloadToasts } from './download-toast.js';

const PDFJS_VERSION = '4.10.38';
const PDFJS_CDN_BASE = `https://cdn.jsdelivr.net/npm/pdfjs-dist@${PDFJS_VERSION}`;
const WORKER_BRIDGE_URL = '/js/pdf-worker-bridge.mjs';
const MAX_BASE_WIDTH = 860;
const MIN_ZOOM = 0.6;
const MAX_ZOOM = 2.25;
const ZOOM_STEP = 0.2;
const MAX_RENDERED_PAGES = 10;

function syncStoredViewMode() {
    const STORAGE_KEY = 'site-view-mode';
    const root = document.documentElement;
    const param = new URLSearchParams(window.location.search).get('view');

    if (param === 'natural') {
        try {
            localStorage.removeItem(STORAGE_KEY);
        } catch {
            // Ignore storage restrictions
        }
        return;
    }

    if (
        !root.classList.contains('view-mobile') &&
        !root.classList.contains('view-desktop') &&
        param !== 'mobile' &&
        param !== 'desktop'
    ) {
        let saved = null;
        try {
            saved = localStorage.getItem(STORAGE_KEY);
        } catch {
            // Ignore storage restrictions
        }
        const coarsePointer = Boolean(window.matchMedia && window.matchMedia('(pointer: coarse)').matches);
        const physicalShortSide = Math.min(
            window.screen.width || window.innerWidth,
            window.screen.height || window.innerHeight,
        );
        const natural = (coarsePointer && physicalShortSide <= 768) || window.innerWidth <= 768 ? 'mobile' : 'desktop';
        if (saved && saved !== natural) {
            if (saved === 'mobile') {
                root.classList.add('view-mobile');
            } else if (saved === 'desktop') {
                root.classList.add('view-desktop');
            }
        }
    }
}

function createBlobWorkerUrl() {
    const source = `import '${PDFJS_CDN_BASE}/build/pdf.worker.min.mjs';`;
    return URL.createObjectURL(new Blob([source], { type: 'text/javascript' }));
}

function prefersReducedMotion() {
    return Boolean(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
}

async function initProgressiveReader() {
    const container = document.getElementById('readerContainer');
    const stage = document.getElementById('readerStage');
    const loadingEl = document.getElementById('loading');
    const loadingStatus = document.getElementById('loadingStatus');
    const fallbackEl = document.getElementById('readerFallback');
    const progressBar = document.getElementById('readerProgressBar');

    if (!container || !stage) {
        return;
    }

    const pdfUrl = container.getAttribute('data-pdf-url');
    if (!pdfUrl) {
        return;
    }

    const desktopPageIndicator = document.getElementById('desktopPageIndicator');
    const mobilePageIndicator = document.getElementById('mobilePageIndicator');
    const desktopZoomLabel = document.getElementById('desktopZoomLabel');
    const mobileZoomLabel = document.getElementById('mobileZoomLabel');
    const actionButtons = document.querySelectorAll('[data-reader-action]');

    let pdfDoc = null;
    let totalPages = 0;
    let currentPage = 1;
    let zoomFactor = 1.0;
    let defaultAspectRatio = 1 / 1.414; // Standard A4 fallback until page 1 metrics arrive
    let renderEpoch = 0;
    let lastKnownContainerWidth = 0;
    let blobWorkerUrl = null;

    const slots = [];
    const pageDimensions = new Map();
    const renderedPages = new Map(); // pageNum -> { canvas, epoch }
    const activeTasks = new Map(); // pageNum -> RenderTask
    let pageObserver = null;

    const setProgress = (ratio) => {
        if (!progressBar) {
            return;
        }
        const clamped = Math.max(0.05, Math.min(1, ratio));
        progressBar.style.transform = `scaleX(${clamped})`;
    };

    const finishProgress = () => {
        if (!progressBar) {
            return;
        }
        progressBar.style.transform = 'scaleX(1)';
        window.setTimeout(() => {
            progressBar.classList.add('is-done');
        }, 350);
    };

    const hideLoading = () => {
        if (!loadingEl) {
            return;
        }
        loadingEl.classList.add('is-hidden');
        window.setTimeout(() => {
            loadingEl.style.display = 'none';
        }, 240);
    };

    const showFallback = () => {
        hideLoading();
        finishProgress();
        stage.style.display = 'none';
        if (fallbackEl) {
            fallbackEl.style.display = 'flex';
        }
    };

    const setControlsEnabled = (enabled) => {
        actionButtons.forEach((btn) => {
            btn.disabled = !enabled;
        });
    };

    const updateIndicators = () => {
        const text = totalPages > 0 ? `${currentPage} / ${totalPages}` : '— / —';
        if (desktopPageIndicator) {
            desktopPageIndicator.textContent = text;
        }
        if (mobilePageIndicator) {
            mobilePageIndicator.textContent = text;
        }

        const zoomText = Math.abs(zoomFactor - 1.0) < 0.01 ? 'ملاءمة' : `${Math.round(zoomFactor * 100)}%`;
        if (desktopZoomLabel) {
            desktopZoomLabel.textContent = zoomText;
        }
        if (mobileZoomLabel) {
            mobileZoomLabel.textContent = zoomText;
        }

        document.querySelectorAll('[data-reader-action="prev"]').forEach((btn) => {
            btn.disabled = totalPages === 0 || currentPage <= 1;
        });
        document.querySelectorAll('[data-reader-action="next"]').forEach((btn) => {
            btn.disabled = totalPages === 0 || currentPage >= totalPages;
        });
        document.querySelectorAll('[data-reader-action="zoom-out"]').forEach((btn) => {
            btn.disabled = totalPages === 0 || zoomFactor <= MIN_ZOOM + 0.01;
        });
        document.querySelectorAll('[data-reader-action="zoom-in"]').forEach((btn) => {
            btn.disabled = totalPages === 0 || zoomFactor >= MAX_ZOOM - 0.01;
        });
    };

    const getFitWidth = () => {
        const isNarrow = container.clientWidth <= 820 || document.documentElement.classList.contains('view-mobile');
        const gutter = isNarrow ? 16 : 36;
        const available = Math.max(240, container.clientWidth - gutter);
        return Math.min(available, MAX_BASE_WIDTH);
    };

    const computeSlotSize = (pageNum) => {
        const dims = pageDimensions.get(pageNum);
        const ratio = dims ? dims.width / dims.height : defaultAspectRatio;
        const targetWidth = Math.round(getFitWidth() * zoomFactor);
        const targetHeight = Math.round(targetWidth / ratio);
        return { width: targetWidth, height: targetHeight };
    };

    const resizeAllSlots = () => {
        slots.forEach((slot, index) => {
            const { width, height } = computeSlotSize(index + 1);
            slot.style.width = `${width}px`;
            slot.style.height = `${height}px`;
        });
    };

    const cancelAllActiveTasks = () => {
        activeTasks.forEach((task) => {
            try {
                task.cancel();
            } catch {
                // Ignore already-completed tasks
            }
        });
        activeTasks.clear();
    };

    const evictDistantPages = () => {
        if (renderedPages.size <= MAX_RENDERED_PAGES) {
            return;
        }

        const candidates = Array.from(renderedPages.keys()).sort(
            (a, b) => Math.abs(b - currentPage) - Math.abs(a - currentPage),
        );

        while (renderedPages.size > MAX_RENDERED_PAGES && candidates.length > 0) {
            const pageNum = candidates.shift();
            if (pageNum === undefined || Math.abs(pageNum - currentPage) <= 1) {
                break;
            }
            const entry = renderedPages.get(pageNum);
            const slot = slots[pageNum - 1];
            if (entry?.canvas) {
                entry.canvas.width = 0;
                entry.canvas.height = 0;
                entry.canvas.remove();
            }
            if (slot) {
                slot.classList.remove('is-rendered');
                slot.classList.add('is-loading');
            }
            renderedPages.delete(pageNum);
        }
    };

    const renderPage = async (pageNum, expectedEpoch) => {
        if (!pdfDoc || expectedEpoch !== renderEpoch) {
            return;
        }

        const existing = renderedPages.get(pageNum);
        if (existing && existing.epoch === expectedEpoch) {
            return;
        }

        if (activeTasks.has(pageNum)) {
            return;
        }

        const slot = slots[pageNum - 1];
        if (!slot) {
            return;
        }

        try {
            const page = await pdfDoc.getPage(pageNum);
            if (expectedEpoch !== renderEpoch) {
                return;
            }

            const baseViewport = page.getViewport({ scale: 1 });
            pageDimensions.set(pageNum, { width: baseViewport.width, height: baseViewport.height });

            const targetWidth = Math.round(getFitWidth() * zoomFactor);
            const cssScale = targetWidth / baseViewport.width;
            const cssViewport = page.getViewport({ scale: cssScale });
            const dpr = Math.min(window.devicePixelRatio || 1, 2);
            const renderViewport = page.getViewport({ scale: cssScale * dpr });

            slot.style.width = `${Math.round(cssViewport.width)}px`;
            slot.style.height = `${Math.round(cssViewport.height)}px`;

            const canvas = document.createElement('canvas');
            canvas.width = Math.ceil(renderViewport.width);
            canvas.height = Math.ceil(renderViewport.height);
            canvas.setAttribute('aria-label', `صفحة ${pageNum}`);

            const ctx = canvas.getContext('2d', { alpha: false });
            if (!ctx) {
                return;
            }

            const renderTask = page.render({
                canvasContext: ctx,
                viewport: renderViewport,
            });
            activeTasks.set(pageNum, renderTask);

            await renderTask.promise;
            activeTasks.delete(pageNum);

            if (expectedEpoch !== renderEpoch) {
                canvas.width = 0;
                canvas.height = 0;
                return;
            }

            const oldCanvas = slot.querySelector('canvas');
            if (oldCanvas) {
                oldCanvas.width = 0;
                oldCanvas.height = 0;
                oldCanvas.remove();
            }

            slot.insertBefore(canvas, slot.firstChild);
            slot.classList.remove('is-loading');
            slot.classList.add('is-rendered');

            renderedPages.set(pageNum, { canvas, epoch: expectedEpoch });
            evictDistantPages();
        } catch (err) {
            activeTasks.delete(pageNum);
            if (err && err.name === 'RenderingCancelledException') {
                return;
            }
            console.error(`Failed rendering PDF page ${pageNum}:`, err);
        }
    };

    const renderVisiblePages = () => {
        if (!pdfDoc) {
            return;
        }
        const viewTop = container.scrollTop - 600;
        const viewBottom = container.scrollTop + container.clientHeight + 900;
        const epoch = renderEpoch;

        slots.forEach((slot, index) => {
            const top = slot.offsetTop;
            const bottom = top + slot.offsetHeight;
            if (bottom >= viewTop && top <= viewBottom) {
                void renderPage(index + 1, epoch);
            }
        });
    };

    const scrollToPage = (pageNum) => {
        const clamped = Math.max(1, Math.min(totalPages, pageNum));
        const slot = slots[clamped - 1];
        if (!slot) {
            return;
        }
        currentPage = clamped;
        updateIndicators();
        container.scrollTo({
            top: Math.max(0, slot.offsetTop - 12),
            behavior: prefersReducedMotion() ? 'auto' : 'smooth',
        });
        void renderPage(clamped, renderEpoch);
    };

    const applyZoom = (nextZoom) => {
        const clamped = Math.max(MIN_ZOOM, Math.min(MAX_ZOOM, Math.round(nextZoom * 100) / 100));
        if (Math.abs(clamped - zoomFactor) < 0.01) {
            return;
        }

        const anchorPage = currentPage;
        zoomFactor = clamped;
        renderEpoch += 1;
        cancelAllActiveTasks();
        resizeAllSlots();
        updateIndicators();

        // Keep user anchored on the exact page they were reading
        const slot = slots[anchorPage - 1];
        if (slot) {
            container.scrollTop = Math.max(0, slot.offsetTop - 12);
        }

        renderVisiblePages();
    };

    const detectCurrentPageFromScroll = () => {
        if (!slots.length) {
            return;
        }
        const probeY = container.scrollTop + container.clientHeight * 0.35;
        let closestPage = currentPage;
        let smallestDistance = Infinity;

        for (let i = 0; i < slots.length; i += 1) {
            const slot = slots[i];
            const center = slot.offsetTop + slot.offsetHeight / 2;
            const dist = Math.abs(center - probeY);
            if (dist < smallestDistance) {
                smallestDistance = dist;
                closestPage = i + 1;
            }
        }

        if (closestPage !== currentPage) {
            currentPage = closestPage;
            updateIndicators();
        }
    };

    const openDocumentWithWorker = async (pdfjsLib, workerSrc) => {
        pdfjsLib.GlobalWorkerOptions.workerSrc = workerSrc;
        const loadingTask = pdfjsLib.getDocument({
            url: pdfUrl,
            disableAutoFetch: true,
            disableStream: false,
            rangeChunkSize: 65536,
            cMapUrl: `${PDFJS_CDN_BASE}/cmaps/`,
            cMapPacked: true,
            standardFontDataUrl: `${PDFJS_CDN_BASE}/standard_fonts/`,
        });

        loadingTask.onProgress = ({ loaded, total }) => {
            if (total > 0) {
                setProgress(Math.min(0.92, loaded / total));
            } else if (loaded > 0) {
                setProgress(0.35);
            }
        };

        return loadingTask.promise;
    };

    try {
        setProgress(0.12);
        const pdfjsLib = await import(/* @vite-ignore */ `${PDFJS_CDN_BASE}/build/pdf.min.mjs`);

        if (loadingStatus) {
            loadingStatus.textContent = 'جاري جلب فهرس الكتاب والصفحة الأولى...';
        }
        setProgress(0.28);

        try {
            pdfDoc = await openDocumentWithWorker(pdfjsLib, WORKER_BRIDGE_URL);
        } catch {
            // Fallback to a Blob module worker if the host serves .mjs with a non-JS MIME type
            blobWorkerUrl = createBlobWorkerUrl();
            pdfDoc = await openDocumentWithWorker(pdfjsLib, blobWorkerUrl);
        }

        totalPages = pdfDoc.numPages;
        if (totalPages < 1) {
            throw new Error('PDF contains zero pages');
        }

        // Inspect Page 1 first so all slots immediately match the book's exact page proportions
        const firstPage = await pdfDoc.getPage(1);
        const firstViewport = firstPage.getViewport({ scale: 1 });
        defaultAspectRatio = firstViewport.width / firstViewport.height;
        pageDimensions.set(1, { width: firstViewport.width, height: firstViewport.height });

        lastKnownContainerWidth = container.clientWidth;

        const fragment = document.createDocumentFragment();
        const initialSize = computeSlotSize(1);

        for (let pageNum = 1; pageNum <= totalPages; pageNum += 1) {
            const slot = document.createElement('section');
            slot.className = 'pdf-page-slot is-loading';
            slot.dataset.pageNumber = String(pageNum);
            slot.style.width = `${initialSize.width}px`;
            slot.style.height = `${initialSize.height}px`;
            slot.setAttribute('aria-label', `الصفحة ${pageNum} من ${totalPages}`);

            const placeholder = document.createElement('div');
            placeholder.className = 'pdf-page-placeholder';
            placeholder.innerHTML = `<span>صفحة ${pageNum}</span>`;

            const badge = document.createElement('span');
            badge.className = 'pdf-page-badge';
            badge.setAttribute('aria-hidden', 'true');
            badge.textContent = `${pageNum} / ${totalPages}`;

            slot.append(placeholder, badge);
            slots.push(slot);
            fragment.appendChild(slot);
        }

        stage.appendChild(fragment);

        // Render Page 1 immediately before hiding the loader
        await renderPage(1, renderEpoch);
        hideLoading();
        finishProgress();
        setControlsEnabled(true);
        updateIndicators();

        // Pre-render Page 2 quietly if available
        if (totalPages >= 2) {
            void renderPage(2, renderEpoch);
        }

        if ('IntersectionObserver' in window) {
            pageObserver = new IntersectionObserver(
                (entries) => {
                    const epoch = renderEpoch;
                    entries.forEach((entry) => {
                        if (entry.isIntersecting) {
                            const pageNum = Number.parseInt(entry.target.dataset.pageNumber || '0', 10);
                            if (pageNum >= 1) {
                                void renderPage(pageNum, epoch);
                            }
                        }
                    });
                },
                {
                    root: container,
                    rootMargin: '900px 0px',
                    threshold: 0.01,
                },
            );

            slots.forEach((slot) => pageObserver.observe(slot));
        }

        let scrollTicking = false;
        container.addEventListener(
            'scroll',
            () => {
                if (!scrollTicking) {
                    scrollTicking = true;
                    window.requestAnimationFrame(() => {
                        detectCurrentPageFromScroll();
                        scrollTicking = false;
                    });
                }
            },
            { passive: true },
        );

        // Refit cleanly on orientation / width changes (ignore height-only mobile bar shifts)
        if ('ResizeObserver' in window) {
            let resizeTimer = null;
            const ro = new ResizeObserver(() => {
                const nextWidth = container.clientWidth;
                if (Math.abs(nextWidth - lastKnownContainerWidth) < 6) {
                    return;
                }
                lastKnownContainerWidth = nextWidth;
                window.clearTimeout(resizeTimer);
                resizeTimer = window.setTimeout(() => {
                    const anchorPage = currentPage;
                    renderEpoch += 1;
                    cancelAllActiveTasks();
                    resizeAllSlots();
                    const slot = slots[anchorPage - 1];
                    if (slot) {
                        container.scrollTop = Math.max(0, slot.offsetTop - 12);
                    }
                    renderVisiblePages();
                }, 180);
            });
            ro.observe(container);
        }

        actionButtons.forEach((btn) => {
            btn.addEventListener('click', () => {
                const action = btn.getAttribute('data-reader-action');
                if (action === 'prev') {
                    scrollToPage(currentPage - 1);
                } else if (action === 'next') {
                    scrollToPage(currentPage + 1);
                } else if (action === 'zoom-in') {
                    applyZoom(zoomFactor + ZOOM_STEP);
                } else if (action === 'zoom-out') {
                    applyZoom(zoomFactor - ZOOM_STEP);
                } else if (action === 'zoom-reset') {
                    applyZoom(1.0);
                }
            });
        });

        document.addEventListener('keydown', (event) => {
            if (event.ctrlKey || event.metaKey || event.altKey) {
                return;
            }
            if (event.key === '+' || event.key === '=') {
                event.preventDefault();
                applyZoom(zoomFactor + ZOOM_STEP);
            } else if (event.key === '-') {
                event.preventDefault();
                applyZoom(zoomFactor - ZOOM_STEP);
            } else if (event.key === '0') {
                event.preventDefault();
                applyZoom(1.0);
            }
        });

        window.addEventListener('pagehide', () => {
            if (blobWorkerUrl) {
                URL.revokeObjectURL(blobWorkerUrl);
            }
        });
    } catch (err) {
        console.error('PDF.js reader initialization failed:', err);
        showFallback();
    }
}

syncStoredViewMode();
initDownloadToasts();

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => {
        void initProgressiveReader();
    });
} else {
    void initProgressiveReader();
}
