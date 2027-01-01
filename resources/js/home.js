/**
 * home.js — Homepage writings feed progressive pagination.
 * Page 1 is server-rendered for zero CLS; page 2+ consumes GET /api/articles?page={n}.
 */

let currentPage = 1;
let isLoading = false;
let hasMoreItems = true;

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function resolveCanonicalUrl(item) {
    if (typeof item.url === 'string' && item.url.startsWith('/')) {
        return item.url;
    }

    if (typeof item.slug === 'string' && item.slug.length > 0) {
        const prefix = item.kind === 'editorial_essay' ? '/essays/' : '/articles/';
        return `${prefix}${encodeURIComponent(item.slug)}`;
    }

    return '/articles';
}

function buildWritingCard(item) {
    const col = document.createElement('div');
    col.className = 'col-lg-4 col-md-6 mb-4';

    const safeUrl = escapeHtml(resolveCanonicalUrl(item));
    const safeTitle = escapeHtml(item.title || 'بدون عنوان');
    const safeExcerpt = escapeHtml(item.excerpt || '');
    const dateHtml = item.published_date
        ? `<div class="small text-muted mb-2"><i class="far fa-calendar-alt ms-1" aria-hidden="true"></i> ${escapeHtml(item.published_date)}</div>`
        : '';

    col.innerHTML = `
        <div class="article-card card h-100">
            <div class="card-body d-flex flex-column">
                ${dateHtml}
                <h3 class="card-title h5">
                    <a href="${safeUrl}">${safeTitle}</a>
                </h3>
                <p class="card-text text-muted flex-grow-1">${safeExcerpt}</p>
                <div class="mt-3">
                    <a href="${safeUrl}" class="btn btn-gold w-100" aria-label="اقرأ: ${safeTitle}">اقرأ المقال</a>
                </div>
            </div>
        </div>`;

    return col;
}

async function fetchArticles() {
    if (isLoading || !hasMoreItems) {
        return;
    }

    const container = document.getElementById('articles-container');
    const loader = document.getElementById('loader');
    const btn = document.getElementById('load-more-btn');
    const badge = document.getElementById('totalItemsBadge');
    if (!container) {
        return;
    }

    let failed = false;
    isLoading = true;
    if (btn) {
        btn.style.display = 'none';
    }
    if (loader) {
        loader.style.display = 'block';
    }

    const controller = typeof AbortController !== 'undefined' ? new AbortController() : null;
    const timeoutId = controller
        ? window.setTimeout(() => controller.abort(), 8000)
        : null;

    try {
        const res = await fetch(`/api/articles?page=${currentPage}`, {
            headers: { Accept: 'application/json' },
            signal: controller?.signal,
        });
        if (!res.ok) {
            throw new Error(`HTTP ${res.status}`);
        }

        const data = await res.json();
        const items = Array.isArray(data.items) ? data.items : [];
        const hasMore = Boolean(data.has_more);
        const total = typeof data.total === 'number' ? data.total : null;

        const reducedMotion = Boolean(
            window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches,
        );
        const staggerDelays = [0, 40, 75, 105, 130, 150];
        const newlyAdded = [];

        const fragment = document.createDocumentFragment();
        items.forEach((item, index) => {
            const cardCol = buildWritingCard(item);
            if (!reducedMotion) {
                cardCol.classList.add('article-card-enter');
                cardCol.style.setProperty('--enter-delay', `${staggerDelays[index % staggerDelays.length]}ms`);
                newlyAdded.push(cardCol);
            }
            fragment.appendChild(cardCol);
        });
        container.appendChild(fragment);

        if (newlyAdded.length) {
            window.requestAnimationFrame(() => {
                newlyAdded.forEach((el) => el.classList.add('is-entered'));
            });
        }

        if (items.length > 0) {
            currentPage++;
        }

        hasMoreItems = hasMore && items.length > 0;

        if (badge) {
            const shown = container.children.length;
            if (total !== null) {
                badge.textContent = `عرض ${shown} من ${total} عملاً`;
            } else {
                badge.textContent = `${shown} عملاً`;
            }
        }

        if (!hasMoreItems && btn) {
            btn.textContent = 'لا توجد مزيد من المقالات';
        }
    } catch (err) {
        failed = true;
        console.error('Load error:', err);
        if (btn) {
            btn.textContent = 'حدث خطأ، حاول مجدداً';
        }
    } finally {
        if (timeoutId !== null) {
            window.clearTimeout(timeoutId);
        }
        isLoading = false;
        if (loader) {
            loader.style.display = 'none';
        }
        if (btn) {
            if (failed) {
                btn.style.display = 'inline-block';
            } else if (hasMoreItems) {
                btn.innerHTML = 'تحميل المزيد من المقالات <i class="fas fa-chevron-down ms-2" aria-hidden="true"></i>';
                btn.style.display = 'inline-block';
            } else {
                btn.style.display = 'none';
            }
        }
    }
}

document.addEventListener('DOMContentLoaded', () => {
    const container = document.getElementById('articles-container');
    const btn = document.getElementById('load-more-btn');

    if (container && container.dataset.ssr === '1') {
        currentPage = 2;
        hasMoreItems = container.dataset.hasMore === '1';
    } else {
        fetchArticles();
    }

    if (btn) {
        btn.addEventListener('click', fetchArticles);
    }
});
