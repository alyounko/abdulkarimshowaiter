/**
 * download-toast.js — Archival PDF download feedback & Sonner-inspired toast system.
 * Uses Top Layer `popover="manual"` when supported with fixed-position fallback,
 * `ariaNotify()` with polite ARIA live-region fallback, and hover/focus/visibility timer pause.
 */

const TOAST_DURATION_MS = 4800;
const MAX_VISIBLE_TOASTS = 3;
const SUPPORTS_POPOVER = typeof HTMLElement !== 'undefined' && Object.hasOwn(HTMLElement.prototype, 'popover');

let toastRegion = null;
let liveRegion = null;
const activeToasts = new Map();

function ensureRegions() {
    if (!toastRegion) {
        toastRegion = document.createElement('div');
        toastRegion.id = 'archiveToastRegion';
        toastRegion.className = 'archive-toast-region';
        toastRegion.setAttribute('role', 'region');
        toastRegion.setAttribute('aria-label', 'الإشعارات');
        if (SUPPORTS_POPOVER) {
            toastRegion.setAttribute('popover', 'manual');
        }
        document.body.appendChild(toastRegion);
    }

    if (!liveRegion) {
        liveRegion = document.createElement('div');
        liveRegion.id = 'archiveLiveRegion';
        liveRegion.className = 'archive-sr-only';
        liveRegion.setAttribute('aria-live', 'polite');
        liveRegion.setAttribute('aria-atomic', 'true');
        document.body.appendChild(liveRegion);
    }
}

function announce(plainText) {
    if (typeof document.ariaNotify === 'function') {
        try {
            document.ariaNotify(plainText);
            return;
        } catch {
            // Fall back to ARIA live region
        }
    }

    ensureRegions();
    liveRegion.textContent = '';
    window.requestAnimationFrame(() => {
        if (liveRegion) {
            liveRegion.textContent = plainText;
        }
    });
}

function syncRegionVisibility() {
    if (!toastRegion) {
        return;
    }

    const hasToasts = toastRegion.children.length > 0;
    toastRegion.classList.toggle('is-active', hasToasts);

    if (!SUPPORTS_POPOVER) {
        return;
    }

    try {
        const isOpen = toastRegion.matches(':popover-open');
        if (hasToasts && !isOpen) {
            toastRegion.showPopover();
        } else if (!hasToasts && isOpen) {
            toastRegion.hidePopover();
        }
    } catch {
        // Ignore top-layer transition edge cases
    }
}

function createToastElement({ title, detail, trigger }) {
    const toast = document.createElement('div');
    toast.className = 'archive-toast';
    toast.setAttribute('role', 'status');

    const iconWrap = document.createElement('span');
    iconWrap.className = 'archive-toast-icon';
    iconWrap.setAttribute('aria-hidden', 'true');
    iconWrap.innerHTML = '<i class="fas fa-file-arrow-down"></i>';

    const copy = document.createElement('div');
    copy.className = 'archive-toast-copy';

    const heading = document.createElement('div');
    heading.className = 'archive-toast-title';
    heading.textContent = title;
    copy.appendChild(heading);

    if (detail) {
        const meta = document.createElement('div');
        meta.className = 'archive-toast-meta';
        meta.textContent = detail;
        copy.appendChild(meta);
    }

    const closeBtn = document.createElement('button');
    closeBtn.type = 'button';
    closeBtn.className = 'archive-toast-close';
    closeBtn.setAttribute('aria-label', 'إغلاق الإشعار');
    closeBtn.innerHTML = '&times;';

    const progress = document.createElement('span');
    progress.className = 'archive-toast-progress';
    progress.setAttribute('aria-hidden', 'true');

    toast.append(iconWrap, copy, closeBtn, progress);

    let remainingMs = TOAST_DURATION_MS;
    let startedAt = 0;
    let timerId = null;
    let dismissed = false;
    let paused = false;

    const pauseTimer = () => {
        if (paused || dismissed) {
            return;
        }
        paused = true;
        toast.classList.add('is-paused');
        if (timerId !== null) {
            window.clearTimeout(timerId);
            timerId = null;
        }
        if (startedAt > 0) {
            remainingMs = Math.max(0, remainingMs - (Date.now() - startedAt));
        }
    };

    const resumeTimer = () => {
        if (!paused || dismissed || document.hidden) {
            return;
        }
        paused = false;
        toast.classList.remove('is-paused');
        startTimer();
    };

    const dismiss = (fromKeyboard = false) => {
        if (dismissed) {
            return;
        }
        dismissed = true;
        if (timerId !== null) {
            window.clearTimeout(timerId);
            timerId = null;
        }
        document.removeEventListener('visibilitychange', onVisibilityChange);
        toast.classList.remove('is-visible');
        toast.classList.add('is-leaving');

        const removeNow = () => {
            const nextFocusTarget = fromKeyboard
                ? (toast.nextElementSibling?.querySelector('.archive-toast-close')
                    || toast.previousElementSibling?.querySelector('.archive-toast-close')
                    || trigger)
                : null;
            toast.remove();
            for (const [key, entry] of activeToasts.entries()) {
                if (entry.el === toast) {
                    activeToasts.delete(key);
                    break;
                }
            }
            syncRegionVisibility();
            if (nextFocusTarget && typeof nextFocusTarget.focus === 'function') {
                nextFocusTarget.focus({ preventScroll: true });
            }
        };

        const reducedMotion = Boolean(
            window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches,
        );
        window.setTimeout(removeNow, reducedMotion ? 160 : 320);
    };

    const startTimer = () => {
        if (dismissed || document.hidden) {
            return;
        }
        startedAt = Date.now();
        timerId = window.setTimeout(() => dismiss(false), remainingMs);
    };

    const onVisibilityChange = () => {
        if (document.hidden) {
            pauseTimer();
        } else {
            resumeTimer();
        }
    };

    toast.addEventListener('mouseenter', pauseTimer);
    toast.addEventListener('mouseleave', resumeTimer);
    toast.addEventListener('focusin', pauseTimer);
    toast.addEventListener('focusout', (event) => {
        if (!toast.contains(event.relatedTarget)) {
            resumeTimer();
        }
    });
    document.addEventListener('visibilitychange', onVisibilityChange);

    closeBtn.addEventListener('click', (event) => {
        dismiss(event.detail === 0);
    });

    const resetTimer = () => {
        if (dismissed) {
            return;
        }
        if (timerId !== null) {
            window.clearTimeout(timerId);
            timerId = null;
        }
        remainingMs = TOAST_DURATION_MS;
        progress.style.animation = 'none';
        void progress.offsetWidth;
        progress.style.animation = '';
        if (!paused) {
            startTimer();
        }
    };

    return { el: toast, startTimer, resetTimer, dismiss };
}

export function showDownloadToast({ key, title, size, trigger = null }) {
    ensureRegions();

    const safeTitle = title ? `بدأ تنزيل «${title}»` : 'بدأ تنزيل الملف';
    const detail = size ? `ملف PDF • ${size}` : 'ملف PDF • سيبدأ الحفظ خلال لحظات';
    const announcement = size ? `${safeTitle} (${size})` : safeTitle;

    if (key && activeToasts.has(key)) {
        const existing = activeToasts.get(key);
        existing.resetTimer();
        announce(announcement);
        return;
    }

    while (toastRegion.children.length >= MAX_VISIBLE_TOASTS) {
        const oldestKey = activeToasts.keys().next().value;
        if (oldestKey !== undefined) {
            const oldest = activeToasts.get(oldestKey);
            activeToasts.delete(oldestKey);
            oldest?.dismiss(false);
        } else {
            toastRegion.firstElementChild?.remove();
        }
    }

    const entry = createToastElement({ title: safeTitle, detail, trigger });
    const toastKey = key || `${Date.now()}-${Math.random()}`;
    activeToasts.set(toastKey, entry);
    toastRegion.appendChild(entry.el);
    syncRegionVisibility();

    window.requestAnimationFrame(() => {
        entry.el.classList.add('is-visible');
        entry.startTimer();
    });

    announce(announcement);
}

function pulseDownloadButton(link) {
    if (link.dataset.downloadPulseTimer) {
        window.clearTimeout(Number(link.dataset.downloadPulseTimer));
    }

    const icon = link.querySelector('i');
    if (icon && !link.dataset.origIconClass) {
        link.dataset.origIconClass = icon.className;
    }

    link.classList.add('is-downloading');
    if (icon) {
        icon.className = 'fas fa-check';
    }

    const timer = window.setTimeout(() => {
        link.classList.remove('is-downloading');
        if (icon && link.dataset.origIconClass) {
            icon.className = link.dataset.origIconClass;
        }
        delete link.dataset.downloadPulseTimer;
    }, 2000);

    link.dataset.downloadPulseTimer = String(timer);
}

export function initDownloadToasts() {
    document.addEventListener('click', (event) => {
        const target = event.target instanceof Element ? event.target.closest('a[data-pdf-download]') : null;
        if (!target) {
            return;
        }

        const title = target.getAttribute('data-download-title') || '';
        const size = target.getAttribute('data-download-size') || '';
        const href = target.getAttribute('href') || title;

        pulseDownloadButton(target);
        showDownloadToast({
            key: href,
            title,
            size,
            trigger: target,
        });
    });
}
