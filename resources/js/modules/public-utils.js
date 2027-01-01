export const FOCUSABLE_SELECTOR = [
    'a[href]',
    'button:not([disabled])',
    'input:not([disabled]):not([type="hidden"])',
    'select:not([disabled])',
    'textarea:not([disabled])',
    'iframe',
    '[tabindex]:not([tabindex="-1"])',
].join(', ');

/**
 * Koordinasi scroll lock body/html lintas komponen (nav drawer, modal IG, modal video, lightbox)
 * agar penutupan satu komponen tidak membuka scroll saat modal lain masih aktif.
 */
function applyBodyScrollLockState() {
    const hasLocks = window.__editorialScrollLocks instanceof Set && window.__editorialScrollLocks.size > 0;
    document.documentElement.classList.toggle('overflow-hidden', hasLocks);
    document.body?.classList.toggle('overflow-hidden', hasLocks);
}

export function setBodyScrollLock(lockKey, locked) {
    if (typeof lockKey !== 'string' || lockKey.trim() === '') {
        return;
    }

    if (!(window.__editorialScrollLocks instanceof Set)) {
        window.__editorialScrollLocks = new Set();
    }

    if (locked) {
        window.__editorialScrollLocks.add(lockKey);
    } else {
        window.__editorialScrollLocks.delete(lockKey);
    }

    applyBodyScrollLockState();
}

export function releaseAllScrollLocks() {
    if (window.__editorialScrollLocks instanceof Set) {
        window.__editorialScrollLocks.clear();
    }

    applyBodyScrollLockState();
}

/**
 * Hentikan sementara pemutaran <video> inline agar tidak bentrok dengan compositing
 * dan touch-scroll drawer navigasi mobile di Safari iOS.
 */
export function pauseInlineVideos() {
    document.querySelectorAll('video').forEach((videoEl) => {
        if (videoEl instanceof HTMLVideoElement && !videoEl.paused && !videoEl.ended) {
            try {
                videoEl.pause();
            } catch {
                // Abaikan error kontrol media browser
            }
        }
    });
}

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
 * Pisahkan paragraf sinopsis/caption dari blok mention (@akun) dan tagar (#hashtag) di bagian akhir
 * agar modal berita & video dapat menampilkan teks editorial dan tagar secara rapi berkelompok.
 *
 * @param {string} rawText
 * @returns {{ paragraphs: string[], mentions: string[], hashtags: string[] }}
 */
export function parseVideoCaption(rawText) {
    if (typeof rawText !== 'string') {
        return { paragraphs: [], mentions: [], hashtags: [] };
    }

    let body = rawText.replace(/\r\n?/g, '\n').trim();
    if (body === '') {
        return { paragraphs: [], mentions: [], hashtags: [] };
    }

    const hashtags = [];
    const seenTags = new Set();
    const mentions = [];
    const seenMentions = new Set();

    const addTags = (segment) => {
        const matches = segment.match(/#[\p{L}\p{N}_-]+/gu) || [];
        matches.forEach((tag) => {
            const key = tag.toLowerCase();
            if (!seenTags.has(key)) {
                seenTags.add(key);
                hashtags.push(tag);
            }
        });
    };

    const addMentions = (segment) => {
        const matches = segment.match(/@[\p{L}\p{N}._-]+/gu) || [];
        matches.forEach((mention) => {
            const key = mention.toLowerCase();
            if (!seenMentions.has(key)) {
                seenMentions.add(key);
                mentions.push(mention);
            }
        });
    };

    for (let pass = 0; pass < 2; pass++) {
        let changed = false;

        const trailingTagsMatch = body.match(/(?:^|\s)((?:#[\p{L}\p{N}_-]+)+(?:[\s,]+(?:#[\p{L}\p{N}_-]+)+)*)$/u);
        if (trailingTagsMatch) {
            addTags(trailingTagsMatch[1] || '');
            body = body.slice(0, trailingTagsMatch.index ?? body.length).trim();
            changed = true;
        }

        const trailingOwnLineMentions = body.match(/(?:^|\n)((?:@[\p{L}\p{N}._-]+)(?:[\s,]+@[\p{L}\p{N}._-]+)*)$/u);
        if (trailingOwnLineMentions) {
            addMentions(trailingOwnLineMentions[1] || '');
            body = body.slice(0, trailingOwnLineMentions.index ?? body.length).trim();
            changed = true;
        } else {
            const trailingMultiMentions = body.match(/(?:^|\s)((?:@[\p{L}\p{N}._-]+)(?:[\s,]+@[\p{L}\p{N}._-]+)+)$/u);
            if (trailingMultiMentions) {
                addMentions(trailingMultiMentions[1] || '');
                body = body.slice(0, trailingMultiMentions.index ?? body.length).trim();
                changed = true;
            }
        }

        if (!changed) {
            break;
        }
    }

    const paragraphs = body === ''
        ? []
        : body
            .split(/\n{2,}/)
            .map((part) => part.trim())
            .filter((part) => part !== '');

    return { paragraphs, mentions, hashtags };
}
