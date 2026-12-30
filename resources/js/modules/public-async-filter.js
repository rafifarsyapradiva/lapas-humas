/**
 * Progressive-enhancement async filtering for public archive pages (/galeri, /instagram, /video).
 * Swaps only the filter-affected regions via fetch() while keeping the filter panel anchored
 * at its exact viewport position so clicking filters never jumps the page back to the top.
 */

let activeController = null;

function resolveSameOriginUrl(rawUrl) {
    if (typeof rawUrl !== 'string' || rawUrl.trim() === '') {
        return null;
    }

    try {
        const parsed = new URL(rawUrl, window.location.origin);
        if (parsed.origin !== window.location.origin) {
            return null;
        }
        if (parsed.protocol !== 'http:' && parsed.protocol !== 'https:') {
            return null;
        }
        return parsed;
    } catch {
        return null;
    }
}

function buildUrlFromForm(form) {
    const action = form.getAttribute('action') || window.location.href;
    const target = resolveSameOriginUrl(action);
    if (!target) {
        return null;
    }

    target.search = '';
    const formData = new FormData(form);
    for (const [key, value] of formData.entries()) {
        const text = typeof value === 'string' ? value.trim() : '';
        if (text !== '') {
            target.searchParams.append(key, text);
        }
    }

    return target;
}

function teardownFeaturedMedia(container) {
    if (!(container instanceof HTMLElement)) {
        return;
    }

    container.querySelectorAll('video').forEach((videoEl) => {
        try {
            videoEl.pause();
            videoEl.removeAttribute('src');
            videoEl.load();
        } catch {
            // Ignore browser media teardown errors.
        }
    });
}

function replaceChildrenFrom(targetEl, sourceEl) {
    if (!(targetEl instanceof HTMLElement) || !(sourceEl instanceof HTMLElement)) {
        return;
    }

    const fragment = document.createDocumentFragment();
    Array.from(sourceEl.childNodes).forEach((node) => {
        fragment.appendChild(document.importNode(node, true));
    });

    targetEl.replaceChildren(fragment);
}

function syncFormState(liveForm, nextForm) {
    if (!(liveForm instanceof HTMLFormElement) || !(nextForm instanceof HTMLFormElement)) {
        return;
    }

    liveForm.querySelectorAll('input[type="hidden"]').forEach((input) => {
        if (input.getAttribute('name') !== '_token') {
            input.remove();
        }
    });

    const hiddenInputs = Array.from(nextForm.querySelectorAll('input[type="hidden"]'))
        .filter((input) => input.getAttribute('name') !== '_token');
    hiddenInputs.reverse().forEach((input) => {
        liveForm.prepend(document.importNode(input, true));
    });

    const liveSearch = liveForm.querySelector('input[type="search"]');
    const nextSearch = nextForm.querySelector('input[type="search"]');
    if (liveSearch instanceof HTMLInputElement && nextSearch instanceof HTMLInputElement) {
        if (document.activeElement !== liveSearch || liveSearch.value !== nextSearch.value) {
            liveSearch.value = nextSearch.value;
        }
    }

    const liveSelect = liveForm.querySelector('select');
    const nextSelect = nextForm.querySelector('select');
    if (liveSelect instanceof HTMLSelectElement && nextSelect instanceof HTMLSelectElement) {
        liveSelect.value = nextSelect.value;
    }

    const liveReset = liveForm.querySelector('[data-async-filter-reset]');
    const nextReset = nextForm.querySelector('[data-async-filter-reset]');
    if (liveReset instanceof HTMLElement && nextReset instanceof HTMLElement) {
        liveReset.className = nextReset.className;
        replaceChildrenFrom(liveReset, nextReset);
    }
}

function syncDocumentMeta(nextDoc) {
    if (nextDoc.title) {
        document.title = nextDoc.title;
    }

    const liveCanonical = document.querySelector('link[rel="canonical"]');
    const nextCanonical = nextDoc.querySelector('link[rel="canonical"]');
    if (liveCanonical instanceof HTMLLinkElement && nextCanonical instanceof HTMLLinkElement) {
        const href = nextCanonical.getAttribute('href');
        if (href) {
            liveCanonical.setAttribute('href', href);
        }
    }

    const liveDesc = document.querySelector('meta[name="description"]');
    const nextDesc = nextDoc.querySelector('meta[name="description"]');
    if (liveDesc instanceof HTMLMetaElement && nextDesc instanceof HTMLMetaElement) {
        const content = nextDesc.getAttribute('content');
        if (content !== null) {
            liveDesc.setAttribute('content', content);
        }
    }
}

function restoreFocusAfterSwap(panel, focusStrategy, triggerHref) {
    if (!(panel instanceof HTMLElement) || !focusStrategy) {
        return;
    }

    if (focusStrategy === 'pill') {
        const pillLinks = Array.from(panel.querySelectorAll('[data-async-filter-pills] a[data-async-filter]'));
        const matched = pillLinks.find((el) => el instanceof HTMLAnchorElement && el.href === triggerHref)
            || pillLinks.find((el) => el.getAttribute('aria-current') === 'page');
        if (matched instanceof HTMLElement) {
            matched.focus({ preventScroll: true });
        }
        return;
    }

    if (focusStrategy === 'reset') {
        const fallbackTarget = panel.querySelector('[data-async-filter-pills] a[aria-current="page"]')
            || panel.querySelector('input[type="search"]');
        if (fallbackTarget instanceof HTMLElement) {
            fallbackTarget.focus({ preventScroll: true });
        }
    }
}

async function applyAsyncFilter(targetUrl, { pushHistory = true, focusStrategy = null, triggerHref = null } = {}) {
    const section = document.querySelector('[data-async-filter-section]');
    const results = section?.querySelector('[data-async-filter-results]');
    if (!(section instanceof HTMLElement) || !(results instanceof HTMLElement)) {
        window.location.assign(targetUrl.href);
        return;
    }

    const panel = section.querySelector('[data-async-filter-panel]');
    const featured = document.querySelector('[data-async-filter-featured]');
    const headerCount = document.querySelector('[data-async-filter-count]');

    if (activeController) {
        activeController.abort();
    }

    const controller = new AbortController();
    activeController = controller;

    const panelTopBefore = panel instanceof HTMLElement ? panel.getBoundingClientRect().top : null;
    const livePillScroll = panel?.querySelector('.editorial-pill-scroll');
    const pillScrollLeft = livePillScroll instanceof HTMLElement ? livePillScroll.scrollLeft : 0;

    results.setAttribute('aria-busy', 'true');
    results.classList.add('is-loading');
    if (featured instanceof HTMLElement) {
        featured.classList.add('is-loading');
    }

    try {
        const response = await fetch(targetUrl.href, {
            method: 'GET',
            signal: controller.signal,
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                Accept: 'text/html',
            },
        });

        const contentType = response.headers.get('content-type') || '';
        if (!response.ok || !contentType.includes('text/html')) {
            throw new Error(`Unexpected response (${response.status})`);
        }

        const html = await response.text();
        if (activeController !== controller) {
            return;
        }

        const parser = new DOMParser();
        const nextDoc = parser.parseFromString(html, 'text/html');
        const nextSection = nextDoc.querySelector('[data-async-filter-section]');
        const nextResults = nextSection?.querySelector('[data-async-filter-results]');
        if (!(nextSection instanceof HTMLElement) || !(nextResults instanceof HTMLElement)) {
            throw new Error('Filter section missing in response');
        }

        const nextPanel = nextSection.querySelector('[data-async-filter-panel]');
        const nextFeatured = nextDoc.querySelector('[data-async-filter-featured]');
        const nextHeaderCount = nextDoc.querySelector('[data-async-filter-count]');

        // Close any open cinema/preview modal cleanly before replacing result DOM.
        window.dispatchEvent(new CustomEvent('editorial-video-modal-close'));
        window.dispatchEvent(new CustomEvent('editorial-instagram-modal-close'));

        const featuredChanged = featured instanceof HTMLElement
            && nextFeatured instanceof HTMLElement
            && featured.innerHTML.trim() !== nextFeatured.innerHTML.trim();

        if (featuredChanged) {
            window.dispatchEvent(new CustomEvent('editorial-stop-featured-video'));
            teardownFeaturedMedia(featured);
            replaceChildrenFrom(featured, nextFeatured);
        }

        if (headerCount instanceof HTMLElement && nextHeaderCount instanceof HTMLElement) {
            replaceChildrenFrom(headerCount, nextHeaderCount);
        }

        if (panel instanceof HTMLElement && nextPanel instanceof HTMLElement) {
            const liveForm = panel.querySelector('[data-async-filter-form]');
            const nextForm = nextPanel.querySelector('[data-async-filter-form]');
            syncFormState(liveForm, nextForm);

            const livePills = panel.querySelector('[data-async-filter-pills]');
            const nextPills = nextPanel.querySelector('[data-async-filter-pills]');
            if (livePills instanceof HTMLElement && nextPills instanceof HTMLElement) {
                replaceChildrenFrom(livePills, nextPills);
                const newPillScroll = livePills.querySelector('.editorial-pill-scroll');
                if (newPillScroll instanceof HTMLElement) {
                    newPillScroll.scrollLeft = pillScrollLeft;
                }
            }
        }

        replaceChildrenFrom(results, nextResults);

        // Keep the filter panel anchored at the exact same viewport Y offset (overrides smooth scroll).
        if (panel instanceof HTMLElement && panelTopBefore !== null) {
            const panelTopAfter = panel.getBoundingClientRect().top;
            const delta = panelTopAfter - panelTopBefore;
            if (Math.abs(delta) > 0.5) {
                window.scrollBy({ top: delta, behavior: 'instant' });
            }
        }

        syncDocumentMeta(nextDoc);

        const finalUrl = resolveSameOriginUrl(response.url) || targetUrl;
        if (pushHistory && finalUrl.href !== window.location.href) {
            window.history.pushState({ asyncFilter: true }, '', finalUrl.href);
        }

        restoreFocusAfterSwap(panel, focusStrategy, triggerHref);

        window.requestAnimationFrame(() => {
            window.dispatchEvent(new CustomEvent('editorial:refresh-reveals', { detail: { root: results } }));
            if (featuredChanged && featured instanceof HTMLElement) {
                window.dispatchEvent(new CustomEvent('editorial:refresh-reveals', { detail: { root: featured } }));
            }
            window.dispatchEvent(new Event('resize'));
        });
    } catch (error) {
        if (error && error.name === 'AbortError') {
            return;
        }
        window.location.assign(targetUrl.href);
    } finally {
        if (activeController === controller) {
            activeController = null;
        }
        results.removeAttribute('aria-busy');
        results.classList.remove('is-loading');
        if (featured instanceof HTMLElement) {
            featured.classList.remove('is-loading');
        }
    }
}

export function initAsyncFilters() {
    if (window.__editorialAsyncFilterBound || !document.querySelector('[data-async-filter-section]')) {
        return;
    }

    window.__editorialAsyncFilterBound = true;

    document.addEventListener('click', (event) => {
        if (
            event.defaultPrevented
            || event.button !== 0
            || event.metaKey
            || event.ctrlKey
            || event.shiftKey
            || event.altKey
        ) {
            return;
        }

        const target = event.target instanceof Element
            ? event.target.closest('a[data-async-filter]')
            : null;
        if (!(target instanceof HTMLAnchorElement)) {
            return;
        }

        if (target.hasAttribute('download') || (target.target && target.target !== '_self')) {
            return;
        }

        const targetUrl = resolveSameOriginUrl(target.href);
        if (!targetUrl || targetUrl.pathname !== window.location.pathname) {
            return;
        }

        event.preventDefault();

        const currentPathAndSearch = `${window.location.pathname}${window.location.search}`;
        const nextPathAndSearch = `${targetUrl.pathname}${targetUrl.search}`;
        if (currentPathAndSearch === nextPathAndSearch) {
            return;
        }

        const isInsidePills = Boolean(target.closest('[data-async-filter-pills]'));
        const isReset = Boolean(target.closest('[data-async-filter-reset]'))
            || (!isInsidePills && targetUrl.search === '');

        applyAsyncFilter(targetUrl, {
            pushHistory: true,
            focusStrategy: isInsidePills ? 'pill' : (isReset ? 'reset' : null),
            triggerHref: targetUrl.href,
        });
    });

    document.addEventListener('submit', (event) => {
        const form = event.target instanceof HTMLFormElement ? event.target : null;
        if (!form || !form.matches('[data-async-filter-form]')) {
            return;
        }

        const targetUrl = buildUrlFromForm(form);
        if (!targetUrl || targetUrl.pathname !== window.location.pathname) {
            return;
        }

        event.preventDefault();
        applyAsyncFilter(targetUrl, { pushHistory: true });
    });

    document.addEventListener('change', (event) => {
        const select = event.target instanceof HTMLSelectElement ? event.target : null;
        if (!select || !select.matches('[data-async-filter-sort]')) {
            return;
        }

        const form = select.form;
        if (!form || !form.matches('[data-async-filter-form]')) {
            return;
        }

        const targetUrl = buildUrlFromForm(form);
        if (!targetUrl || targetUrl.pathname !== window.location.pathname) {
            return;
        }

        applyAsyncFilter(targetUrl, { pushHistory: true });
    });

    window.addEventListener('popstate', () => {
        const currentUrl = resolveSameOriginUrl(window.location.href);
        if (!currentUrl || !document.querySelector('[data-async-filter-section]')) {
            return;
        }

        applyAsyncFilter(currentUrl, { pushHistory: false });
    });
}
