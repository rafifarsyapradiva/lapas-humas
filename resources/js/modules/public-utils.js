export const FOCUSABLE_SELECTOR = [
    'a[href]',
    'button:not([disabled])',
    'input:not([disabled]):not([type="hidden"])',
    'select:not([disabled])',
    'textarea:not([disabled])',
    'iframe',
    '[tabindex]:not([tabindex="-1"])',
].join(', ');

export function measureSlidingPill(trackEl, activeTabEl) {
    if (!(trackEl instanceof HTMLElement) || !(activeTabEl instanceof HTMLElement)) {
        return null;
    }

    const width = activeTabEl.offsetWidth;
    const height = activeTabEl.offsetHeight;
    if (width <= 0 || height <= 0) {
        return null;
    }

    const left = activeTabEl.offsetLeft;
    const top = activeTabEl.offsetTop;

    return `transform: translate3d(${left}px, ${top}px, 0); width: ${width}px; height: ${height}px;`;
}

export function bindInstagramMeasureListener() {
    if (window.__editorialInstagramMeasureBound) {
        return;
    }

    window.__editorialInstagramMeasureBound = true;

    window.addEventListener('message', (event) => {
        if (event.origin !== 'https://www.instagram.com') {
            return;
        }

        let payload = event.data;
        if (typeof payload === 'string') {
            try {
                payload = JSON.parse(payload);
            } catch {
                return;
            }
        }

        if (!payload || typeof payload !== 'object' || payload.type !== 'MEASURE') {
            return;
        }

        const measuredHeight = Number(payload.details?.height);
        if (!Number.isFinite(measuredHeight) || measuredHeight < 300) {
            return;
        }

        const clampedHeight = Math.min(820, Math.max(540, Math.ceil(measuredHeight)));
        const iframes = document.querySelectorAll('iframe[data-instagram-embed-iframe="true"]');
        for (const iframe of iframes) {
            if (iframe instanceof HTMLIFrameElement && iframe.contentWindow === event.source) {
                iframe.style.height = `${clampedHeight}px`;
                break;
            }
        }
    });
}

/**
 * Pisahkan paragraf sinopsis/caption dari blok hashtag di bagian akhir
 * agar modal video dapat menampilkan teks editorial dan tag secara rapi.
 *
 * @param {string} rawText
 * @returns {{ paragraphs: string[], hashtags: string[] }}
 */
export function parseVideoCaption(rawText) {
    if (typeof rawText !== 'string') {
        return { paragraphs: [], hashtags: [] };
    }

    const normalized = rawText.replace(/\r\n?/g, '\n').trim();
    if (normalized === '') {
        return { paragraphs: [], hashtags: [] };
    }

    let body = normalized;
    let hashtags = [];

    const trailingMatch = normalized.match(/(?:^|\s)((?:#[\p{L}\p{N}_]+)(?:\s+#[\p{L}\p{N}_]+)*)$/u);
    if (trailingMatch) {
        const rawTags = trailingMatch[1] || '';
        const parsedTags = rawTags
            .trim()
            .split(/\s+/)
            .filter((tag) => tag.startsWith('#'));

        if (parsedTags.length > 0) {
            hashtags = Array.from(new Set(parsedTags));
            const prefixEnd = trailingMatch.index ?? normalized.length;
            body = normalized.slice(0, prefixEnd).trim();
        }
    }

    const paragraphs = body === ''
        ? []
        : body
            .split(/\n{2,}/)
            .map((part) => part.trim())
            .filter((part) => part !== '');

    return { paragraphs, hashtags };
}
