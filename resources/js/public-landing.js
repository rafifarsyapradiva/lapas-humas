import { gsap } from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import { parseVideoCaption } from './modules/public-utils';

gsap.registerPlugin(ScrollTrigger);

const FOCUSABLE_SELECTOR = [
    'a[href]',
    'button:not([disabled])',
    'input:not([disabled]):not([type="hidden"])',
    'select:not([disabled])',
    'textarea:not([disabled])',
    'iframe',
    '[tabindex]:not([tabindex="-1"])',
].join(', ');

const ALLOWED_VIDEO_EMBED_ORIGINS = [
    'https://www.youtube-nocookie.com/',
    'https://player.vimeo.com/',
    'https://www.instagram.com/',
];

let publicInstagramEmbedScriptPromise = null;

function loadOfficialInstagramEmbedScript() {
    if (window.instgrm && window.instgrm.Embeds && typeof window.instgrm.Embeds.process === 'function') {
        return Promise.resolve(window.instgrm);
    }

    if (publicInstagramEmbedScriptPromise) {
        return publicInstagramEmbedScriptPromise;
    }

    publicInstagramEmbedScriptPromise = new Promise((resolve, reject) => {
        const existing = document.querySelector('script[data-editorial-ig-embed-script="true"]');
        if (existing) {
            existing.addEventListener('load', () => resolve(window.instgrm), { once: true });
            existing.addEventListener('error', () => reject(new Error('Gagal memuat Instagram embed.js')), { once: true });
            return;
        }

        const script = document.createElement('script');
        script.src = 'https://www.instagram.com/embed.js';
        script.async = true;
        script.defer = true;
        script.setAttribute('data-editorial-ig-embed-script', 'true');
        script.onload = () => resolve(window.instgrm);
        script.onerror = () => {
            publicInstagramEmbedScriptPromise = null;
            reject(new Error('Gagal memuat Instagram embed.js'));
        };
        document.body.appendChild(script);
    });

    return publicInstagramEmbedScriptPromise;
}

function isSafeLocalVideoUrl(rawUrl) {
    if (typeof rawUrl !== 'string' || rawUrl.trim() === '') {
        return false;
    }

    try {
        const parsed = new URL(rawUrl, window.location.origin);
        return (
            (parsed.protocol === 'http:' || parsed.protocol === 'https:')
            && parsed.origin === window.location.origin
            && parsed.pathname.startsWith('/storage/')
        );
    } catch {
        return false;
    }
}

function createSafeLocalVideoElement(videoFileUrl, posterUrl, title, extraClass = '') {
    if (!isSafeLocalVideoUrl(videoFileUrl)) {
        return null;
    }

    const video = document.createElement('video');
    video.src = videoFileUrl;
    video.controls = true;
    video.autoplay = true;
    video.playsInline = true;
    video.preload = 'metadata';
    video.setAttribute('controlsList', 'nodownload');
    video.setAttribute('aria-label', title || 'Pemutar Video');
    if (typeof posterUrl === 'string' && posterUrl.trim() !== '') {
        video.poster = posterUrl;
    }
    video.className = extraClass || 'block w-full h-full max-h-[560px] object-contain bg-black';
    return video;
}

function teardownPlayerHost(host) {
    if (!(host instanceof HTMLElement)) {
        return;
    }

    host.querySelectorAll('video').forEach((videoEl) => {
        try {
            videoEl.pause();
            videoEl.removeAttribute('src');
            videoEl.load();
        } catch {
            // Abaikan error teardown browser
        }
    });

    host.replaceChildren();
}

function mountOfficialInstagramEmbed(host, permalinkUrl, fallbackEmbedUrl, title) {
    if (!(host instanceof HTMLElement)) {
        return false;
    }

    const safePermalink = typeof permalinkUrl === 'string' && permalinkUrl.startsWith('https://www.instagram.com/')
        ? permalinkUrl
        : '';

    if (safePermalink === '') {
        const fallback = createSafeEmbedIframe(fallbackEmbedUrl, title, 'instagram');
        if (!fallback) {
            return false;
        }
        host.replaceChildren(fallback);
        return true;
    }

    host.replaceChildren();

    const blockquote = document.createElement('blockquote');
    blockquote.className = 'instagram-media';
    blockquote.setAttribute('data-instgrm-permalink', safePermalink);
    blockquote.setAttribute('data-instgrm-version', '14');
    blockquote.style.margin = '0 auto';
    blockquote.style.width = '100%';
    blockquote.style.maxWidth = '350px';
    blockquote.style.minWidth = '0';

    const link = document.createElement('a');
    link.href = safePermalink;
    link.target = '_blank';
    link.rel = 'noopener noreferrer';
    link.textContent = 'Memuat pemutar resmi Instagram...';
    blockquote.appendChild(link);
    host.appendChild(blockquote);

    loadOfficialInstagramEmbedScript()
        .then((instgrm) => {
            if (host.isConnected && instgrm && instgrm.Embeds && typeof instgrm.Embeds.process === 'function') {
                instgrm.Embeds.process(host);
            }
        })
        .catch(() => {
            if (!host.isConnected) {
                return;
            }
            const fallback = createSafeEmbedIframe(fallbackEmbedUrl, title, 'instagram');
            if (fallback) {
                host.replaceChildren(fallback);
            }
        });

    return true;
}

function bindInstagramMeasureListener() {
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

function createSafeEmbedIframe(embedSrc, title, provider = '') {
    if (
        typeof embedSrc !== 'string'
        || !ALLOWED_VIDEO_EMBED_ORIGINS.some((prefix) => embedSrc.startsWith(prefix))
    ) {
        return null;
    }

    const isInstagram = provider === 'instagram' || embedSrc.startsWith('https://www.instagram.com/');
    if (isInstagram) {
        bindInstagramMeasureListener();

        const iframe = document.createElement('iframe');
        iframe.src = embedSrc;
        iframe.title = title || 'Pemutar Video Instagram';
        iframe.className = 'block w-full h-[760px] border-0 bg-white';
        iframe.allow = 'autoplay; clipboard-write; encrypted-media; picture-in-picture; web-share';
        iframe.allowFullscreen = true;
        iframe.referrerPolicy = 'strict-origin-when-cross-origin';
        iframe.loading = 'eager';
        iframe.setAttribute('allowtransparency', 'true');
        iframe.setAttribute('scrolling', 'no');
        iframe.setAttribute('data-instagram-embed-iframe', 'true');
        return iframe;
    }

    const iframe = document.createElement('iframe');
    iframe.src = embedSrc;
    iframe.title = title || 'Pemutar Video';
    iframe.className = 'absolute inset-0 h-full w-full border-0';
    iframe.allow = 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share';
    iframe.allowFullscreen = true;
    iframe.referrerPolicy = 'strict-origin-when-cross-origin';
    iframe.loading = 'eager';
    return iframe;
}

function createSafeInstagramIframe(embedSrc, title) {
    if (typeof embedSrc !== 'string' || !embedSrc.startsWith('https://www.instagram.com/')) {
        return null;
    }

    bindInstagramMeasureListener();

    const iframe = document.createElement('iframe');
    iframe.src = embedSrc;
    iframe.title = title || 'Pratinjau Embed Instagram';
    iframe.className = 'w-full h-full min-h-[440px] border-0 bg-white';
    iframe.allow = 'autoplay; clipboard-write; encrypted-media; picture-in-picture; web-share';
    iframe.allowFullscreen = true;
    iframe.referrerPolicy = 'strict-origin-when-cross-origin';
    iframe.loading = 'lazy';
    iframe.setAttribute('allowtransparency', 'true');
    iframe.setAttribute('scrolling', 'yes');
    return iframe;
}

function measureSlidingPill(trackEl, activeTabEl) {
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

function registerPublicLandingComponents() {
    const Alpine = window.Alpine;
    if (!Alpine || window.__editorialPublicLandingRegistered) {
        return;
    }

    window.__editorialPublicLandingRegistered = true;

    /**
     * Slideshow otomatis gambar Hero (crossfade + subtle zoom, pause saat hover/focus).
     */
    Alpine.data('editorialHeroSlideshow', (config = {}) => {
        const total = Math.max(1, Number(config.total) || 1);
        const interval = Math.max(2000, Number(config.interval) || 4500);

        return {
            current: 0,
            total,
            interval,
            timer: null,
            paused: false,
            reducedMotion: false,

            init() {
                this.reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                if (this.total > 1 && !this.reducedMotion) {
                    this.start();
                }

                this._onVisibility = () => {
                    if (document.hidden) {
                        this.stop();
                    } else if (!this.paused && this.total > 1 && !this.reducedMotion) {
                        this.start();
                    }
                };
                document.addEventListener('visibilitychange', this._onVisibility);
            },

            destroy() {
                this.stop();
                if (this._onVisibility) {
                    document.removeEventListener('visibilitychange', this._onVisibility);
                }
            },

            start() {
                this.stop();
                if (this.total <= 1) {
                    return;
                }
                this.timer = window.setInterval(() => {
                    this.current = (this.current + 1) % this.total;
                }, this.interval);
            },

            stop() {
                if (this.timer !== null) {
                    window.clearInterval(this.timer);
                    this.timer = null;
                }
            },

            pause() {
                this.paused = true;
                this.stop();
            },

            resume() {
                this.paused = false;
                if (this.total > 1 && !this.reducedMotion && !document.hidden) {
                    this.start();
                }
            },

            prev() {
                this.goTo(this.current - 1);
            },

            next() {
                this.goTo(this.current + 1);
            },

            goTo(index) {
                this.current = ((index % this.total) + this.total) % this.total;
                if (!this.paused && this.total > 1 && !this.reducedMotion) {
                    this.start();
                }
            },
        };
    });

    /**
     * Filter kategori & pagination dokumentasi foto acara (FR-02).
     * Mempertahankan grid Blade SSR untuk tab "Semua" halaman 1, memfilter instan di klien bila
     * seluruh album sudah ter-load (<= 9), atau mengambil JSON ringan + cache per (kategori, halaman).
     */
    Alpine.data('editorialAlbumShowcase', (config = {}) => {
        const tabs = Array.isArray(config.tabs) && config.tabs.length > 0 ? config.tabs : ['all'];
        const categories = config.categories && typeof config.categories === 'object' ? config.categories : {};
        const initialItems = Array.isArray(config.initialItems) ? config.initialItems : [];
        const totalPublished = Number.isFinite(Number(config.totalPublished)) ? Number(config.totalPublished) : initialItems.length;
        const perPageDefault = 9;
        const endpoint = typeof config.endpoint === 'string' ? config.endpoint : '/beranda/albums';
        const archiveBaseUrl = typeof config.archiveBaseUrl === 'string' ? config.archiveBaseUrl : '/galeri';

        const normalizePagination = (raw, fallbackTotal = 0, fallbackPage = 1, fallbackPerPage = perPageDefault) => {
            const perPage = Math.max(1, Number(raw?.per_page) || fallbackPerPage);
            const total = Math.max(0, Number.isFinite(Number(raw?.total)) ? Number(raw.total) : fallbackTotal);
            const lastPage = Math.max(1, Number(raw?.last_page) || Math.ceil(total / perPage));
            const currentPage = Math.min(Math.max(1, Number(raw?.current_page) || fallbackPage), lastPage);
            const from = total === 0 ? 0 : (Number(raw?.from) || ((currentPage - 1) * perPage) + 1);
            const to = total === 0 ? 0 : (Number(raw?.to) || Math.min(total, currentPage * perPage));

            return {
                current_page: currentPage,
                last_page: lastPage,
                per_page: perPage,
                total,
                from,
                to,
                has_pages: lastPage > 1,
                has_prev: currentPage > 1,
                has_more: currentPage < lastPage,
            };
        };

        const initialPagination = normalizePagination(config.initialPagination, totalPublished, 1, perPageDefault);

        return {
            tabs,
            categories,
            initialItems,
            initialPagination,
            totalPublished,
            isCompleteSet: totalPublished <= initialItems.length,
            endpoint,
            archiveBaseUrl,

            activeCategory: 'all',
            activeCategoryName: 'Semua',
            currentPage: initialPagination.current_page,
            pagination: { ...initialPagination },
            totalInCategory: totalPublished,
            archiveUrl: archiveBaseUrl,
            items: [],
            cache: {
                'all:1': {
                    albums: initialItems,
                    total_in_category: totalPublished,
                    archive_url: archiveBaseUrl,
                    category_name: 'Semua',
                    pagination: { ...initialPagination },
                },
            },
            loading: false,
            error: '',
            statusMessage: '',
            abortController: null,
            pillReady: false,
            pillAnimated: false,
            pillSliding: false,
            pillStyle: '',
            _pillObserver: null,
            _onPillResize: null,
            _pillSlideTimer: null,

            get isShowingInitialGrid() {
                return this.activeCategory === 'all' && this.currentPage === 1;
            },

            get visiblePages() {
                const current = this.pagination.current_page;
                const last = this.pagination.last_page;

                if (last <= 1) {
                    return [];
                }

                if (last <= 7) {
                    return Array.from({ length: last }, (_, i) => i + 1);
                }

                const pages = [1];
                const start = Math.max(2, current - 1);
                const end = Math.min(last - 1, current + 1);

                if (start > 2) {
                    pages.push('...');
                }

                for (let p = start; p <= end; p += 1) {
                    pages.push(p);
                }

                if (end < last - 1) {
                    pages.push('...');
                }

                pages.push(last);

                return pages;
            },

            init() {
                this.$watch('activeCategory', () => {
                    this.$nextTick(() => this.syncPill(true));
                });

                this.$nextTick(() => {
                    this.syncPill(false);

                    const track = this.$refs.albumTabTrack;
                    if (track instanceof HTMLElement && 'ResizeObserver' in window) {
                        this._pillObserver = new ResizeObserver(() => this.syncPill(false));
                        this._pillObserver.observe(track);
                    }
                });

                this._onPillResize = () => this.syncPill(false);
                window.addEventListener('resize', this._onPillResize, { passive: true });

                if (document.fonts && typeof document.fonts.ready?.then === 'function') {
                    document.fonts.ready.then(() => this.syncPill(false));
                }
            },

            destroy() {
                if (this._pillObserver) {
                    this._pillObserver.disconnect();
                    this._pillObserver = null;
                }
                if (this._onPillResize) {
                    window.removeEventListener('resize', this._onPillResize);
                    this._onPillResize = null;
                }
                if (this._pillSlideTimer) {
                    window.clearTimeout(this._pillSlideTimer);
                    this._pillSlideTimer = null;
                }
            },

            syncPill(animate = true) {
                const track = this.$refs.albumTabTrack;
                const activeBtn = this.$refs[`albumTab_${this.activeCategory}`];
                const style = measureSlidingPill(track, activeBtn);

                if (!style) {
                    return;
                }

                if (!animate) {
                    this.pillAnimated = false;
                } else if (this.pillReady) {
                    this.pillSliding = true;
                    if (this._pillSlideTimer) {
                        window.clearTimeout(this._pillSlideTimer);
                    }
                    this._pillSlideTimer = window.setTimeout(() => {
                        this.pillSliding = false;
                        this._pillSlideTimer = null;
                    }, 340);
                }

                this.pillStyle = style;
                this.pillReady = true;

                if (!animate) {
                    window.requestAnimationFrame(() => {
                        this.pillAnimated = true;
                    });
                }
            },

            buildArchiveUrl(slug) {
                if (!slug || slug === 'all') {
                    return this.archiveBaseUrl;
                }

                const separator = this.archiveBaseUrl.includes('?') ? '&' : '?';
                return `${this.archiveBaseUrl}${separator}kategori=${encodeURIComponent(slug)}`;
            },

            cacheKey(slug, page) {
                return `${slug}:${page}`;
            },

            scrollToGridIfNeeded() {
                const panel = this.$refs.albumGridPanel;
                if (!(panel instanceof HTMLElement)) {
                    return;
                }

                const rect = panel.getBoundingClientRect();
                if (rect.top < 80) {
                    panel.scrollIntoView({
                        behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth',
                        block: 'start',
                    });
                }
            },

            async selectCategory(slug, shouldFocus = false) {
                const targetSlug = typeof slug === 'string' && slug.trim() !== '' ? slug.trim() : 'all';

                if (shouldFocus) {
                    const targetRef = this.$refs[`albumTab_${targetSlug}`];
                    if (targetRef instanceof HTMLElement) {
                        targetRef.focus();
                    }
                }

                await this.loadAlbums(targetSlug, 1, false);
            },

            async goToPage(page) {
                const parsedPage = Number(page);
                if (!Number.isFinite(parsedPage)) {
                    return;
                }

                const boundedPage = Math.min(Math.max(1, Math.trunc(parsedPage)), this.pagination.last_page);
                if (boundedPage === this.currentPage && this.error === '') {
                    return;
                }

                await this.loadAlbums(this.activeCategory, boundedPage, true);
            },

            async loadAlbums(targetSlug, targetPage = 1, shouldScroll = false) {
                if (this.abortController) {
                    this.abortController.abort();
                    this.abortController = null;
                }

                this.error = '';

                const normalizedPage = Math.max(1, Math.trunc(Number(targetPage) || 1));
                const categoryMeta = this.categories[targetSlug] || null;
                const categoryName = targetSlug === 'all' ? 'Semua' : (categoryMeta?.name || targetSlug);
                const key = this.cacheKey(targetSlug, normalizedPage);

                this.activeCategory = targetSlug;
                this.activeCategoryName = categoryName;
                this.currentPage = normalizedPage;
                this.archiveUrl = this.buildArchiveUrl(targetSlug);

                if (targetSlug === 'all' && normalizedPage === 1) {
                    this.totalInCategory = this.totalPublished;
                    this.pagination = { ...this.initialPagination };
                    this.loading = false;
                    this.statusMessage = this.formatCategoryStatus(categoryName, this.initialItems.length, this.totalPublished, this.pagination);
                    if (shouldScroll) {
                        this.$nextTick(() => this.scrollToGridIfNeeded());
                    }
                    return;
                }

                if (Object.prototype.hasOwnProperty.call(this.cache, key)) {
                    const cached = this.cache[key];
                    this.items = cached.albums;
                    this.totalInCategory = cached.total_in_category;
                    this.pagination = { ...cached.pagination };
                    this.currentPage = cached.pagination.current_page;
                    this.archiveUrl = cached.archive_url || this.buildArchiveUrl(targetSlug);
                    this.loading = false;
                    this.statusMessage = this.formatCategoryStatus(cached.category_name || categoryName, cached.albums.length, cached.total_in_category, cached.pagination);
                    if (shouldScroll) {
                        this.$nextTick(() => this.scrollToGridIfNeeded());
                    }
                    return;
                }

                if (this.isCompleteSet && normalizedPage === 1) {
                    const filtered = targetSlug === 'all'
                        ? this.initialItems
                        : this.initialItems.filter((album) => album.category_slug === targetSlug);
                    const meta = normalizePagination(null, filtered.length, 1, this.initialPagination.per_page);
                    const entry = {
                        albums: filtered,
                        total_in_category: filtered.length,
                        archive_url: this.buildArchiveUrl(targetSlug),
                        category_name: categoryName,
                        pagination: meta,
                    };

                    this.cache[key] = entry;
                    this.items = entry.albums;
                    this.totalInCategory = entry.total_in_category;
                    this.pagination = { ...entry.pagination };
                    this.currentPage = entry.pagination.current_page;
                    this.archiveUrl = entry.archive_url;
                    this.loading = false;
                    this.statusMessage = this.formatCategoryStatus(categoryName, entry.albums.length, entry.total_in_category, entry.pagination);
                    return;
                }

                this.loading = true;
                this.items = [];
                this.statusMessage = targetSlug === 'all'
                    ? `Memuat dokumentasi halaman ${normalizedPage}...`
                    : `Memuat dokumentasi kategori ${categoryName} halaman ${normalizedPage}...`;

                if (shouldScroll) {
                    this.$nextTick(() => this.scrollToGridIfNeeded());
                }

                const controller = new AbortController();
                this.abortController = controller;

                try {
                    const params = new URLSearchParams();
                    if (targetSlug !== 'all') {
                        params.set('kategori', targetSlug);
                    }
                    if (normalizedPage > 1) {
                        params.set('page', String(normalizedPage));
                    }

                    const separator = this.endpoint.includes('?') ? '&' : '?';
                    const query = params.toString();
                    const requestUrl = query !== '' ? `${this.endpoint}${separator}${query}` : this.endpoint;

                    const response = await window.fetch(requestUrl, {
                        headers: {
                            Accept: 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        signal: controller.signal,
                    });

                    if (!response.ok) {
                        throw new Error(`HTTP ${response.status}`);
                    }

                    const payload = await response.json();
                    const albums = Array.isArray(payload.albums) ? payload.albums : [];
                    const total = Number.isFinite(Number(payload.total_in_category))
                        ? Number(payload.total_in_category)
                        : albums.length;
                    const resolvedName = typeof payload.category_name === 'string' && payload.category_name !== ''
                        ? payload.category_name
                        : categoryName;
                    const resolvedArchiveUrl = typeof payload.archive_url === 'string' && payload.archive_url !== ''
                        ? payload.archive_url
                        : this.buildArchiveUrl(targetSlug);
                    const meta = normalizePagination(payload.pagination, total, normalizedPage, this.initialPagination.per_page);

                    const entry = {
                        albums,
                        total_in_category: total,
                        archive_url: resolvedArchiveUrl,
                        category_name: resolvedName,
                        pagination: meta,
                    };

                    this.cache[key] = entry;
                    this.cache[this.cacheKey(targetSlug, meta.current_page)] = entry;

                    if (this.activeCategory === targetSlug && this.currentPage === normalizedPage) {
                        this.items = entry.albums;
                        this.totalInCategory = entry.total_in_category;
                        this.pagination = { ...entry.pagination };
                        this.currentPage = entry.pagination.current_page;
                        this.activeCategoryName = entry.category_name;
                        this.archiveUrl = entry.archive_url;
                        this.statusMessage = this.formatCategoryStatus(entry.category_name, entry.albums.length, entry.total_in_category, entry.pagination);
                    }
                } catch (err) {
                    if (err && err.name === 'AbortError') {
                        return;
                    }

                    if (this.activeCategory === targetSlug && this.currentPage === normalizedPage) {
                        this.error = 'Gagal memuat daftar album untuk halaman ini. Silakan coba lagi atau buka arsip lengkap.';
                        this.statusMessage = this.error;
                    }
                } finally {
                    if (this.abortController === controller) {
                        this.abortController = null;
                        this.loading = false;
                    }
                }
            },

            retryCategory() {
                const key = this.cacheKey(this.activeCategory, this.currentPage);
                delete this.cache[key];
                this.loadAlbums(this.activeCategory, this.currentPage, false);
            },

            formatCategoryStatus(categoryName, shownCount, totalCount, paginationMeta = null) {
                const scopeLabel = categoryName === 'Semua' ? 'semua kategori' : `kategori ${categoryName}`;
                if (shownCount === 0) {
                    return `Belum ada album dokumentasi pada ${scopeLabel}.`;
                }

                if (paginationMeta && paginationMeta.has_pages) {
                    return `Menampilkan ${paginationMeta.from} sampai ${paginationMeta.to} dari ${paginationMeta.total} album pada ${scopeLabel} (halaman ${paginationMeta.current_page} dari ${paginationMeta.last_page}).`;
                }

                if (totalCount > shownCount) {
                    return `Menampilkan ${shownCount} dari ${totalCount} album pada ${scopeLabel}.`;
                }

                return `Menampilkan ${shownCount} album pada ${scopeLabel}.`;
            },

            handleTabKeydown(event, currentIndex) {
                const total = this.tabs.length;
                let nextIndex = null;

                switch (event.key) {
                    case 'ArrowRight':
                    case 'ArrowDown':
                        nextIndex = (currentIndex + 1) % total;
                        break;
                    case 'ArrowLeft':
                    case 'ArrowUp':
                        nextIndex = (currentIndex - 1 + total) % total;
                        break;
                    case 'Home':
                        nextIndex = 0;
                        break;
                    case 'End':
                        nextIndex = total - 1;
                        break;
                    default:
                        return;
                }

                event.preventDefault();
                this.selectCategory(this.tabs[nextIndex], true);
            },
        };
    });

    /**
     * Modal Pratinjau & Embed On-Demand Highlight Instagram (FR-08).
     * Menampilkan pratinjau lokal WebP + caption utuh secara instan tanpa <iframe> awal;
     * memuat embed Instagram resmi hanya saat diminta pengguna, lengkap dengan fallback jelas.
     */
    Alpine.data('editorialInstagramShowcase', (config = {}) => {
        const handle = typeof config.handle === 'string' && config.handle.trim() !== ''
            ? config.handle.trim()
            : '@lapasperempuansemarang';
        const highlights = Array.isArray(config.highlights) ? config.highlights : [];
        const itemIndex = new Map();

        highlights.forEach((item) => {
            if (item && typeof item.id !== 'undefined') {
                itemIndex.set(Number(item.id), item);
            }
        });

        return {
            handle,
            highlights,
            modalOpen: false,
            activeItem: null,
            mode: 'preview',
            embedLoading: false,
            embedFailed: false,
            embedTimeout: null,
            previousFocus: null,

            get captionData() {
                return parseVideoCaption(this.activeItem?.caption || '');
            },

            init() {
                this.$watch('modalOpen', (isOpen) => {
                    document.documentElement.classList.toggle('overflow-hidden', isOpen);
                });
            },

            openById(highlightId, triggerEl = null) {
                const item = itemIndex.get(Number(highlightId));
                if (!item) {
                    return;
                }

                window.dispatchEvent(new CustomEvent('editorial-stop-featured-video'));
                window.dispatchEvent(new CustomEvent('editorial-video-modal-close'));

                this.previousFocus = triggerEl instanceof HTMLElement
                    ? triggerEl
                    : (document.activeElement instanceof HTMLElement ? document.activeElement : null);

                this.clearEmbed();
                this.activeItem = item;
                this.mode = 'preview';
                this.embedLoading = false;
                this.embedFailed = false;
                this.modalOpen = true;

                this.$nextTick(() => {
                    if (this.$refs.closeInstagramModal instanceof HTMLElement) {
                        this.$refs.closeInstagramModal.focus();
                    }
                });
            },

            switchMode(nextMode) {
                if (nextMode === 'embed') {
                    this.loadEmbed();
                    return;
                }

                this.clearEmbed();
                this.mode = 'preview';
                this.embedLoading = false;
                this.embedFailed = false;
            },

            loadEmbed() {
                const embedUrl = this.activeItem?.embed_iframe_url;
                if (typeof embedUrl !== 'string' || !embedUrl.startsWith('https://www.instagram.com/')) {
                    this.mode = 'embed';
                    this.embedLoading = false;
                    this.embedFailed = true;
                    return;
                }

                this.clearEmbed();
                this.mode = 'embed';
                this.embedLoading = true;
                this.embedFailed = false;

                this.$nextTick(() => {
                    const host = this.$refs.instagramEmbedHost;
                    if (!(host instanceof HTMLElement)) {
                        this.embedLoading = false;
                        this.embedFailed = true;
                        return;
                    }

                    const title = `Embed Instagram ${this.handle} - ${this.activeItem?.post_type_label || 'Post'}`;
                    const iframe = createSafeInstagramIframe(embedUrl, title);
                    if (!iframe) {
                        this.embedLoading = false;
                        this.embedFailed = true;
                        return;
                    }

                    iframe.addEventListener('load', () => {
                        this.clearEmbedTimer();
                        this.embedLoading = false;
                    }, { once: true });

                    iframe.addEventListener('error', () => {
                        this.clearEmbedTimer();
                        this.embedLoading = false;
                        this.embedFailed = true;
                    }, { once: true });

                    // Batas waktu wajar jika pelindung pelacak browser menahan respons embed pihak ketiga.
                    this.embedTimeout = window.setTimeout(() => {
                        if (this.embedLoading) {
                            this.embedLoading = false;
                            this.embedFailed = true;
                        }
                    }, 7000);

                    host.replaceChildren(iframe);
                });
            },

            clearEmbedTimer() {
                if (this.embedTimeout !== null) {
                    window.clearTimeout(this.embedTimeout);
                    this.embedTimeout = null;
                }
            },

            clearEmbed() {
                this.clearEmbedTimer();
                const host = this.$refs.instagramEmbedHost;
                if (host instanceof HTMLElement) {
                    host.replaceChildren();
                }
            },

            closeModal() {
                if (!this.modalOpen) {
                    return;
                }

                this.clearEmbed();
                this.modalOpen = false;
                this.mode = 'preview';
                this.embedLoading = false;
                this.embedFailed = false;
                this.activeItem = null;

                this.$nextTick(() => {
                    if (this.previousFocus && document.contains(this.previousFocus)) {
                        this.previousFocus.focus();
                    }
                    this.previousFocus = null;
                });
            },

            getFocusableElements() {
                if (!this.$refs.instagramDialog) {
                    return [];
                }

                return Array.from(this.$refs.instagramDialog.querySelectorAll(FOCUSABLE_SELECTOR)).filter(
                    (el) => el.offsetParent !== null
                );
            },

            handleModalKeydown(event) {
                if (!this.modalOpen) {
                    return;
                }

                if (event.key === 'Escape') {
                    event.preventDefault();
                    this.closeModal();
                    return;
                }

                if (event.key !== 'Tab') {
                    return;
                }

                const focusables = this.getFocusableElements();
                if (focusables.length === 0) {
                    return;
                }

                const first = focusables[0];
                const last = focusables[focusables.length - 1];

                if (event.shiftKey && document.activeElement === first) {
                    event.preventDefault();
                    last.focus();
                } else if (!event.shiftKey && document.activeElement === last) {
                    event.preventDefault();
                    first.focus();
                }
            },
        };
    });

    /**
     * Facade Video Player untuk Video Unggulan (FR-05).
     * Iframe tidak pernah ada di HTML awal; baru dibuat secara terprogram via DOM saat Play diklik.
     */
    Alpine.data('editorialFeaturedVideo', (config = {}) => ({
        id: config.id ?? null,
        playing: false,
        embedSrc: typeof config.autoplayEmbedSrc === 'string' ? config.autoplayEmbedSrc : '',
        videoFileUrl: typeof config.videoFileUrl === 'string' ? config.videoFileUrl : '',
        externalUrl: typeof config.externalUrl === 'string' ? config.externalUrl : '',
        thumbnailUrl: typeof config.thumbnailUrl === 'string' ? config.thumbnailUrl : '',
        title: typeof config.title === 'string' ? config.title : 'Video Unggulan',
        provider: typeof config.provider === 'string' ? config.provider : '',

        get isLocalPlayback() {
            return this.videoFileUrl !== '';
        },

        play() {
            const hasLocal = this.videoFileUrl !== '';
            if (!hasLocal && !this.embedSrc) {
                return;
            }

            window.dispatchEvent(new CustomEvent('editorial-video-modal-close'));
            window.dispatchEvent(new CustomEvent('editorial-stop-featured-video', {
                detail: { exceptId: this.id },
            }));
            this.playing = true;

            this.$nextTick(() => {
                const host = this.$refs.playerHost;
                if (!(host instanceof HTMLElement)) {
                    return;
                }

                if (hasLocal) {
                    const videoEl = createSafeLocalVideoElement(
                        this.videoFileUrl,
                        this.thumbnailUrl,
                        this.title,
                        'block w-full h-full object-contain bg-black'
                    );
                    if (videoEl) {
                        host.replaceChildren(videoEl);
                        videoEl.play().catch(() => { });
                        return;
                    }
                }

                if (this.provider === 'instagram') {
                    mountOfficialInstagramEmbed(host, this.externalUrl, this.embedSrc, this.title);
                    return;
                }

                const iframe = createSafeEmbedIframe(this.embedSrc, this.title, this.provider);
                if (iframe) {
                    host.replaceChildren(iframe);
                }
            });
        },

        stop() {
            this.playing = false;
            teardownPlayerHost(this.$refs.playerHost);
        },
    }));

    /**
     * Filter jenis video (category_label) & Modal Cinema Facade Player aksesibel untuk Video Lainnya (FR-05).
     * Mendukung focus trap, tombol Escape, body scroll lock, dan focus restore saat modal ditutup.
     */
    Alpine.data('editorialVideoGallery', (config = {}) => {
        const categories = Array.isArray(config.categories) && config.categories.length > 0 ? config.categories : ['all'];
        const videos = Array.isArray(config.videos) ? config.videos : [];
        const videoIndex = new Map();

        videos.forEach((video) => {
            if (video && typeof video.id !== 'undefined') {
                videoIndex.set(Number(video.id), video);
            }
        });

        return {
            categories,
            videos,
            selectedCategory: 'all',
            modalOpen: false,
            activeVideo: null,
            isLandscapeVideo: false,
            previousFocus: null,

            get isSplitLayout() {
                if (!this.activeVideo) {
                    return false;
                }

                if (this.activeVideo.provider === 'instagram') {
                    return true;
                }

                if (this.activeVideo.video_file_url) {
                    return !this.isLandscapeVideo;
                }

                return false;
            },

            get captionData() {
                return parseVideoCaption(this.activeVideo?.synopsis || '');
            },
            pillReady: false,
            pillAnimated: false,
            pillSliding: false,
            pillStyle: '',
            _pillObserver: null,
            _onPillResize: null,
            _pillSlideTimer: null,

            init() {
                this.$watch('modalOpen', (isOpen) => {
                    document.documentElement.classList.toggle('overflow-hidden', isOpen);
                });

                this.$watch('selectedCategory', () => {
                    this.$nextTick(() => this.syncPill(true));
                });

                this.$nextTick(() => {
                    this.syncPill(false);

                    const track = this.$refs.videoTabTrack;
                    if (track instanceof HTMLElement && 'ResizeObserver' in window) {
                        this._pillObserver = new ResizeObserver(() => this.syncPill(false));
                        this._pillObserver.observe(track);
                    }
                });

                this._onPillResize = () => this.syncPill(false);
                window.addEventListener('resize', this._onPillResize, { passive: true });

                if (document.fonts && typeof document.fonts.ready?.then === 'function') {
                    document.fonts.ready.then(() => this.syncPill(false));
                }
            },

            destroy() {
                if (this._pillObserver) {
                    this._pillObserver.disconnect();
                    this._pillObserver = null;
                }
                if (this._onPillResize) {
                    window.removeEventListener('resize', this._onPillResize);
                    this._onPillResize = null;
                }
                if (this._pillSlideTimer) {
                    window.clearTimeout(this._pillSlideTimer);
                    this._pillSlideTimer = null;
                }
            },

            syncPill(animate = true) {
                const track = this.$refs.videoTabTrack;
                const idx = this.categories.indexOf(this.selectedCategory);
                const activeBtn = idx >= 0 ? this.$refs[`videoTab_${idx}`] : null;
                const style = measureSlidingPill(track, activeBtn);

                if (!style) {
                    return;
                }

                if (!animate) {
                    this.pillAnimated = false;
                } else if (this.pillReady) {
                    this.pillSliding = true;
                    if (this._pillSlideTimer) {
                        window.clearTimeout(this._pillSlideTimer);
                    }
                    this._pillSlideTimer = window.setTimeout(() => {
                        this.pillSliding = false;
                        this._pillSlideTimer = null;
                    }, 340);
                }

                this.pillStyle = style;
                this.pillReady = true;

                if (!animate) {
                    window.requestAnimationFrame(() => {
                        this.pillAnimated = true;
                    });
                }
            },

            selectCategory(label, shouldFocus = false) {
                const target = typeof label === 'string' && label.trim() !== '' ? label.trim() : 'all';
                this.selectedCategory = target;

                if (shouldFocus) {
                    const idx = this.categories.indexOf(target);
                    const refEl = this.$refs[`videoTab_${idx}`];
                    if (refEl instanceof HTMLElement) {
                        refEl.focus();
                    }
                }
            },

            matchesCategory(label) {
                if (this.selectedCategory === 'all') {
                    return true;
                }

                return String(label || '').trim() === this.selectedCategory;
            },

            handleCategoryKeydown(event, currentIndex) {
                const total = this.categories.length;
                let nextIndex = null;

                switch (event.key) {
                    case 'ArrowRight':
                    case 'ArrowDown':
                        nextIndex = (currentIndex + 1) % total;
                        break;
                    case 'ArrowLeft':
                    case 'ArrowUp':
                        nextIndex = (currentIndex - 1 + total) % total;
                        break;
                    case 'Home':
                        nextIndex = 0;
                        break;
                    case 'End':
                        nextIndex = total - 1;
                        break;
                    default:
                        return;
                }

                event.preventDefault();
                this.selectCategory(this.categories[nextIndex], true);
            },

            openVideoById(videoId, triggerEl = null) {
                const video = videoIndex.get(Number(videoId));
                const hasLocal = Boolean(video && typeof video.video_file_url === 'string' && video.video_file_url !== '');
                if (!video || (!hasLocal && !video.autoplay_embed_src)) {
                    return;
                }

                // Hentikan video unggulan bila sedang diputar agar tidak bertumpuk.
                window.dispatchEvent(new CustomEvent('editorial-stop-featured-video'));

                this.previousFocus = triggerEl instanceof HTMLElement
                    ? triggerEl
                    : (document.activeElement instanceof HTMLElement ? document.activeElement : null);

                this.activeVideo = video;
                this.isLandscapeVideo = false;
                this.modalOpen = true;

                this.$nextTick(() => {
                    const host = this.$refs.modalPlayerHost;
                    if (host instanceof HTMLElement) {
                        if (hasLocal) {
                            const videoEl = createSafeLocalVideoElement(
                                video.video_file_url,
                                video.thumbnail_url || '',
                                video.title,
                                'block max-w-full max-h-full w-auto h-auto rounded-xl object-contain bg-black shadow-[0_14px_32px_-14px_rgba(15,36,62,0.32)] ring-1 ring-navy-900/10'
                            );
                            if (videoEl) {
                                videoEl.addEventListener('loadedmetadata', () => {
                                    if (
                                        this.activeVideo
                                        && this.activeVideo.id === video.id
                                        && this.activeVideo.provider !== 'instagram'
                                        && videoEl.videoWidth > 0
                                        && videoEl.videoHeight > 0
                                        && videoEl.videoWidth > videoEl.videoHeight * 1.15
                                    ) {
                                        this.isLandscapeVideo = true;
                                    }
                                }, { once: true });
                                host.replaceChildren(videoEl);
                                videoEl.play().catch(() => { });
                            }
                        } else if (video.provider === 'instagram') {
                            mountOfficialInstagramEmbed(
                                host,
                                video.external_url || '',
                                video.autoplay_embed_src || '',
                                video.title
                            );
                        } else {
                            const iframe = createSafeEmbedIframe(
                                video.autoplay_embed_src,
                                video.title,
                                typeof video.provider === 'string' ? video.provider : ''
                            );
                            if (iframe) {
                                host.replaceChildren(iframe);
                            }
                        }
                    }

                    if (this.$refs.closeVideoModal instanceof HTMLElement) {
                        this.$refs.closeVideoModal.focus();
                    }
                });
            },

            closeModal() {
                if (!this.modalOpen) {
                    return;
                }

                teardownPlayerHost(this.$refs.modalPlayerHost);

                this.modalOpen = false;
                this.activeVideo = null;
                this.isLandscapeVideo = false;

                this.$nextTick(() => {
                    if (this.previousFocus && document.contains(this.previousFocus)) {
                        this.previousFocus.focus();
                    }
                    this.previousFocus = null;
                });
            },

            getFocusableElements() {
                if (!this.$refs.videoDialog) {
                    return [];
                }

                return Array.from(this.$refs.videoDialog.querySelectorAll(FOCUSABLE_SELECTOR)).filter(
                    (el) => el.offsetParent !== null
                );
            },

            handleModalKeydown(event) {
                if (!this.modalOpen) {
                    return;
                }

                if (event.key === 'Escape') {
                    event.preventDefault();
                    this.closeModal();
                    return;
                }

                if (event.key !== 'Tab') {
                    return;
                }

                const focusables = this.getFocusableElements();
                if (focusables.length === 0) {
                    return;
                }

                const first = focusables[0];
                const last = focusables[focusables.length - 1];

                if (event.shiftKey && document.activeElement === first) {
                    event.preventDefault();
                    last.focus();
                } else if (!event.shiftKey && document.activeElement === last) {
                    event.preventDefault();
                    first.focus();
                }
            },
        };
    });
}

document.addEventListener('alpine:init', registerPublicLandingComponents, { once: true });
if (window.Alpine && window.__editorialAlpineStarted) {
    registerPublicLandingComponents();
}

/**
 * GSAP + ScrollTrigger Product-Catalog Scroll Choreography (Landing Page only).
 * Respects `prefers-reduced-motion` via `gsap.matchMedia()`.
 */
function initCatalogScrollMotion() {
    const mm = gsap.matchMedia();

    mm.add('(prefers-reduced-motion: no-preference)', () => {
        // 1. Hero Parallax & Text Depth (terasa jelas saat mulai scroll keluar dari hero)
        const heroSection = document.querySelector('#beranda');
        const heroParallaxImg = document.querySelector('[data-gsap-hero-media]');
        const heroText = document.querySelector('[data-gsap-hero-text]');

        if (heroSection && heroParallaxImg) {
            gsap.to(heroParallaxImg, {
                yPercent: 18,
                scale: 1.12,
                ease: 'none',
                scrollTrigger: {
                    trigger: heroSection,
                    start: 'top top',
                    end: 'bottom top',
                    scrub: 0.45,
                },
            });
        }

        if (heroSection && heroText) {
            gsap.to(heroText, {
                y: -36,
                opacity: 0.25,
                ease: 'none',
                scrollTrigger: {
                    trigger: heroSection,
                    start: 'top top',
                    end: 'bottom top',
                    scrub: 0.45,
                },
            });
        }

        // 2. Section Headers: timbul saat masuk viewport, menghilang saat keluar, muncul lagi saat scroll balik
        const headers = gsap.utils.toArray('[data-gsap-header]');
        headers.forEach((header) => {
            gsap.fromTo(
                header,
                { opacity: 0, y: 40, scale: 0.97 },
                {
                    opacity: 1,
                    y: 0,
                    scale: 1,
                    duration: 0.72,
                    ease: 'power3.out',
                    scrollTrigger: {
                        trigger: header,
                        start: 'top 90%',
                        end: 'bottom 8%',
                        toggleActions: 'play reverse play reverse',
                    },
                }
            );
        });

        // 3. Product-Catalog Curtain Reveal: bolak-balik (timbul -> menghilang -> menampakkan lagi saat scroll)
        const curtainItems = gsap.utils.toArray('[data-gsap-curtain]');
        curtainItems.forEach((item, index) => {
            const colDelay = (index % 3) * 0.08;
            gsap.fromTo(
                item,
                {
                    opacity: 0,
                    y: 44,
                    scale: 0.94,
                    clipPath: 'inset(38% 0% 0% 0% round 22px)',
                },
                {
                    opacity: 1,
                    y: 0,
                    scale: 1,
                    clipPath: 'inset(0% 0% 0% 0% round 22px)',
                    duration: 0.8,
                    delay: colDelay,
                    ease: 'power3.out',
                    scrollTrigger: {
                        trigger: item,
                        start: 'top 92%',
                        end: 'bottom 6%',
                        toggleActions: 'play reverse play reverse',
                    },
                }
            );
        });

        // 4. Differential Column Drift (khusus desktop >= 768px) pada etalase 3 video portrait
        const videoShowcase = document.querySelector('[data-gsap-video-showcase]');
        if (videoShowcase && window.matchMedia('(min-width: 768px)').matches) {
            const columns = gsap.utils.toArray('[data-gsap-video-col]');
            const driftConfigs = [
                { fromY: -28, toY: 28 },
                { fromY: 64, toY: -64 },
                { fromY: -18, toY: 40 },
            ];

            columns.forEach((col, index) => {
                const cfg = driftConfigs[index] || { fromY: 24, toY: -24 };
                gsap.fromTo(
                    col,
                    { y: cfg.fromY },
                    {
                        y: cfg.toY,
                        ease: 'none',
                        scrollTrigger: {
                            trigger: videoShowcase,
                            start: 'top bottom',
                            end: 'bottom top',
                            scrub: 0.5,
                        },
                    }
                );
            });
        }

        // 5. About Photo Deep Parallax (inside overflow-hidden frame)
        const parallaxFrames = gsap.utils.toArray('[data-gsap-parallax]');
        parallaxFrames.forEach((frame) => {
            const img = frame.querySelector('img');
            if (!img) {
                return;
            }
            gsap.fromTo(
                img,
                { yPercent: -16, scale: 1.24 },
                {
                    yPercent: 16,
                    scale: 1.14,
                    ease: 'none',
                    scrollTrigger: {
                        trigger: frame,
                        start: 'top bottom',
                        end: 'bottom top',
                        scrub: 0.45,
                    },
                }
            );
        });

        // 6. One-time Specular Sheen Sweep pada Panel Catatan Resmi Liquid Glass
        const sheenLayers = gsap.utils.toArray('[data-gsap-sheen]');
        sheenLayers.forEach((sheen) => {
            const tl = gsap.timeline({
                scrollTrigger: {
                    trigger: sheen.parentElement || sheen,
                    start: 'top 84%',
                    once: true,
                },
            });

            tl.fromTo(
                sheen,
                { xPercent: -125, opacity: 0 },
                { xPercent: 135, opacity: 0.85, duration: 1.1, ease: 'power2.inOut' }
            ).to(sheen, { opacity: 0, duration: 0.25, ease: 'power1.out' }, '-=0.25');
        });
    });

    // Pastikan posisi ScrollTrigger akurat setelah font & gambar selesai dimuat
    window.addEventListener('load', () => {
        ScrollTrigger.refresh();
    }, { once: true });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initCatalogScrollMotion, { once: true });
} else {
    initCatalogScrollMotion();
}
