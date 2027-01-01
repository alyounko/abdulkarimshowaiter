/**
 * Live Arabic navbar search widget ported from legacy js/search.js.
 *
 * Calls GET /api/search?q= with 250ms debounce and AbortController cancellation,
 * builds all result DOM nodes without HTML string interpolation (XSS-safe),
 * and highlights matches across Arabic diacritics and letter variants.
 */

const DIACRITICS_PATTERN = '[\u0640\u064B-\u065F\u0670]*';
const DIACRITICS_STRIP_RE = /[\u0640\u064B-\u065F\u0670]/g;

function normalizeArabicForLength(text) {
    return text
        .replace(DIACRITICS_STRIP_RE, '')
        .replace(/\s+/g, ' ')
        .trim();
}

function escapeRegExp(str) {
    return str.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
}

function buildArabicTokenPattern(token) {
    const chars = Array.from(token);
    const parts = chars.map((ch) => {
        if ('أإآٱا'.includes(ch)) {
            return '[أإآٱا]';
        }
        if ('ةه'.includes(ch)) {
            return '[ةه]';
        }
        if ('ىي'.includes(ch)) {
            return '[ىي]';
        }
        return escapeRegExp(ch);
    });

    return parts.join(DIACRITICS_PATTERN);
}

function buildHighlightRegex(query) {
    const normalized = normalizeArabicForLength(query);
    if (!normalized) {
        return null;
    }

    const tokens = Array.from(
        new Set(
            normalized
                .split(' ')
                .filter((token) => token.length > 0)
                .slice(0, 12),
        ),
    ).sort((a, b) => b.length - a.length);

    if (!tokens.length) {
        return null;
    }

    const pattern = tokens.map(buildArabicTokenPattern).join('|');

    try {
        return new RegExp(`(${pattern})`, 'giu');
    } catch {
        return null;
    }
}

function appendHighlightedText(container, text, query) {
    if (!text) {
        return;
    }

    const regex = buildHighlightRegex(query);
    if (!regex) {
        container.appendChild(document.createTextNode(text));
        return;
    }

    let lastIndex = 0;
    let match = regex.exec(text);

    while (match !== null) {
        if (match[0].length === 0) {
            regex.lastIndex += 1;
            match = regex.exec(text);
            continue;
        }

        if (match.index > lastIndex) {
            container.appendChild(document.createTextNode(text.slice(lastIndex, match.index)));
        }

        const mark = document.createElement('mark');
        mark.textContent = match[0];
        container.appendChild(mark);

        lastIndex = match.index + match[0].length;
        match = regex.exec(text);
    }

    if (lastIndex < text.length) {
        container.appendChild(document.createTextNode(text.slice(lastIndex)));
    }
}

function sanitizeCanonicalUrl(url) {
    if (typeof url !== 'string') {
        return null;
    }

    const trimmed = url.trim();
    if (!trimmed.startsWith('/') || trimmed.startsWith('//')) {
        return null;
    }

    return trimmed;
}

function renderStatusMessage(resultsEl, message) {
    resultsEl.replaceChildren();
    const emptyEl = document.createElement('div');
    emptyEl.className = 'search-no-results';
    emptyEl.textContent = message;
    resultsEl.appendChild(emptyEl);
    resultsEl.style.display = 'block';
}

function renderResults(resultsEl, items, query) {
    if (!Array.isArray(items) || items.length === 0) {
        renderStatusMessage(resultsEl, 'لا توجد نتائج مطابقة. جرّب كلمة أخرى أو أقصر.');
        return;
    }

    const fragment = document.createDocumentFragment();

    items.forEach((item) => {
        if (!item || typeof item !== 'object') {
            return;
        }

        const href = sanitizeCanonicalUrl(item.url);
        if (!href) {
            return;
        }

        const link = document.createElement('a');
        link.className = 'search-result-item';
        link.setAttribute('href', href);

        const titleEl = document.createElement('div');
        titleEl.className = 'search-result-title';
        appendHighlightedText(titleEl, typeof item.title === 'string' ? item.title : '', query);

        const excerptEl = document.createElement('div');
        excerptEl.className = 'search-result-excerpt';
        appendHighlightedText(excerptEl, typeof item.excerpt === 'string' ? item.excerpt : '', query);

        link.appendChild(titleEl);
        link.appendChild(excerptEl);
        fragment.appendChild(link);
    });

    if (!fragment.childNodes.length) {
        renderStatusMessage(resultsEl, 'لا توجد نتائج مطابقة. جرّب كلمة أخرى أو أقصر.');
        return;
    }

    resultsEl.replaceChildren(fragment);
    resultsEl.style.display = 'block';
}

export function initGlobalSearch() {
    const toggle = document.getElementById('searchToggle');
    const closeBtn = document.getElementById('searchCloseBtn');
    const input = document.getElementById('globalSearchInput');
    const results = document.getElementById('searchResults');
    const wrapper = document.getElementById('searchWrapper');

    if (!toggle || !input || !results || !wrapper) {
        return;
    }

    let isOpen = false;
    let debounceTimer = null;
    let abortController = null;

    const clearResults = () => {
        results.replaceChildren();
        results.style.display = 'none';
    };

    const closeSearch = (instant = false) => {
        if (abortController) {
            abortController.abort();
            abortController = null;
        }
        clearTimeout(debounceTimer);
        if (instant) {
            wrapper.setAttribute('data-instant', '');
        } else {
            wrapper.removeAttribute('data-instant');
        }
        isOpen = false;
        wrapper.classList.remove('active');
        toggle.setAttribute('aria-expanded', 'false');
        input.value = '';
        clearResults();
    };

    const executeSearch = async (query) => {
        if (abortController) {
            abortController.abort();
        }
        abortController = new AbortController();
        const { signal } = abortController;
        const timeoutId = window.setTimeout(() => abortController?.abort('timeout'), 8000);

        try {
            const response = await fetch(`/api/search?q=${encodeURIComponent(query)}`, {
                method: 'GET',
                headers: { Accept: 'application/json' },
                signal,
            });

            if (!response.ok) {
                renderStatusMessage(results, 'تعذّر إتمام البحث الآن. حاول مرة أخرى.');
                return;
            }

            const data = await response.json();
            if (!signal.aborted) {
                renderResults(results, data, query);
            }
        } catch (error) {
            if (signal.reason === 'timeout') {
                renderStatusMessage(results, 'استغرق البحث وقتاً أطول من المعتاد. حاول مرة أخرى.');
                return;
            }
            if (error instanceof DOMException && error.name === 'AbortError') {
                return;
            }
            renderStatusMessage(results, 'تعذّر إتمام البحث الآن. حاول مرة أخرى.');
        } finally {
            window.clearTimeout(timeoutId);
        }
    };

    const openSearch = (instant = false) => {
        if (instant) {
            wrapper.setAttribute('data-instant', '');
        } else {
            wrapper.removeAttribute('data-instant');
        }
        isOpen = true;
        wrapper.classList.add('active');
        toggle.setAttribute('aria-expanded', 'true');
        input.focus();
    };

    toggle.addEventListener('click', (event) => {
        event.preventDefault();
        event.stopPropagation();

        if (isOpen) {
            closeSearch(false);
            return;
        }

        openSearch(false);
    });

    closeBtn?.addEventListener('click', () => {
        closeSearch(false);
        toggle.focus();
    });

    document.addEventListener('keydown', (event) => {
        if (event.key !== '/' || event.ctrlKey || event.metaKey || event.altKey) {
            return;
        }
        const target = event.target;
        if (
            target instanceof HTMLElement &&
            (target.tagName === 'INPUT' || target.tagName === 'TEXTAREA' || target.tagName === 'SELECT' || target.isContentEditable)
        ) {
            return;
        }
        event.preventDefault();
        openSearch(true);
    });

    document.addEventListener('click', (event) => {
        if (isOpen && event.target instanceof Node && !wrapper.contains(event.target)) {
            closeSearch(false);
        }
    });

    input.addEventListener('input', () => {
        clearTimeout(debounceTimer);
        const query = input.value.trim();

        if (normalizeArabicForLength(query).length < 2) {
            if (abortController) {
                abortController.abort();
                abortController = null;
            }
            clearResults();
            return;
        }

        debounceTimer = window.setTimeout(() => {
            void executeSearch(query);
        }, 250);
    });

    input.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeSearch(true);
        }
    });
}
