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
    blockquote.style.minWidth = '320px';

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

function registerPublicLandingComponents() {
    const Alpine = window.Alpine;
    if (!Alpine || window.__editorialPublicLandingRegistered) {
        return;
    }

    window.__editorialPublicLandingRegistered = true;

    /**
     * Filter kategori dokumentasi foto acara (FR-02).
     * Mempertahankan grid Blade SSR untuk tab "Semua", memfilter instan di klien bila
     * seluruh album sudah ter-load (<= 6), atau mengambil JSON ringan + cache per kategori.
     */
    Alpine.data('editorialAlbumShowcase', (config = {}) => {
        const tabs = Array.isArray(config.tabs) && config.tabs.length > 0 ? config.tabs : ['all'];
        const categories = config.categories && typeof config.categories === 'object' ? config.categories : {};
        const initialItems = Array.isArray(config.initialItems) ? config.initialItems : [];
        const totalPublished = Number.isFinite(Number(config.totalPublished)) ? Number(config.totalPublished) : initialItems.length;
        const endpoint = typeof config.endpoint === 'string' ? config.endpoint : '/beranda/albums';
        const archiveBaseUrl = typeof config.archiveBaseUrl === 'string' ? config.archiveBaseUrl : '/galeri';

        return {
            tabs,
            categories,
            initialItems,
            totalPublished,
            isCompleteSet: totalPublished <= initialItems.length,
            endpoint,
            archiveBaseUrl,

            activeCategory: 'all',
            activeCategoryName: 'Semua',
            totalInCategory: totalPublished,
            archiveUrl: archiveBaseUrl,
            items: [],
            cache: {},
            loading: false,
            error: '',
            statusMessage: '',
            abortController: null,

            buildArchiveUrl(slug) {
                if (!slug || slug === 'all') {
                    return this.archiveBaseUrl;
                }

                const separator = this.archiveBaseUrl.includes('?') ? '&' : '?';
                return `${this.archiveBaseUrl}${separator}kategori=${encodeURIComponent(slug)}`;
            },

            async selectCategory(slug, shouldFocus = false) {
                const targetSlug = typeof slug === 'string' && slug.trim() !== '' ? slug.trim() : 'all';

                if (shouldFocus) {
                    const targetRef = this.$refs[`albumTab_${targetSlug}`];
                    if (targetRef instanceof HTMLElement) {
                        targetRef.focus();
                    }
                }

                if (this.abortController) {
                    this.abortController.abort();
                    this.abortController = null;
                }

                this.error = '';

                if (targetSlug === 'all') {
                    this.activeCategory = 'all';
                    this.activeCategoryName = 'Semua';
                    this.totalInCategory = this.totalPublished;
                    this.archiveUrl = this.archiveBaseUrl;
                    this.loading = false;
                    this.statusMessage = `Menampilkan dokumentasi terbaru dari semua kategori (${this.totalPublished} album).`;
                    return;
                }

                const categoryMeta = this.categories[targetSlug] || null;
                const categoryName = categoryMeta?.name || targetSlug;

                this.activeCategory = targetSlug;
                this.activeCategoryName = categoryName;
                this.archiveUrl = this.buildArchiveUrl(targetSlug);

                if (Object.prototype.hasOwnProperty.call(this.cache, targetSlug)) {
                    const cached = this.cache[targetSlug];
                    this.items = cached.albums;
                    this.totalInCategory = cached.total_in_category;
                    this.archiveUrl = cached.archive_url || this.buildArchiveUrl(targetSlug);
                    this.loading = false;
                    this.statusMessage = this.formatCategoryStatus(categoryName, cached.albums.length, cached.total_in_category);
                    return;
                }

                if (this.isCompleteSet) {
                    const filtered = this.initialItems.filter((album) => album.category_slug === targetSlug);
                    const entry = {
                        albums: filtered,
                        total_in_category: filtered.length,
                        archive_url: this.buildArchiveUrl(targetSlug),
                        category_name: categoryName,
                    };

                    this.cache[targetSlug] = entry;
                    this.items = entry.albums;
                    this.totalInCategory = entry.total_in_category;
                    this.archiveUrl = entry.archive_url;
                    this.loading = false;
                    this.statusMessage = this.formatCategoryStatus(categoryName, entry.albums.length, entry.total_in_category);
                    return;
                }

                this.loading = true;
                this.items = [];
                this.statusMessage = `Memuat dokumentasi kategori ${categoryName}...`;

                const controller = new AbortController();
                this.abortController = controller;

                try {
                    const separator = this.endpoint.includes('?') ? '&' : '?';
                    const requestUrl = `${this.endpoint}${separator}kategori=${encodeURIComponent(targetSlug)}`;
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

                    const entry = {
                        albums,
                        total_in_category: total,
                        archive_url: resolvedArchiveUrl,
                        category_name: resolvedName,
                    };

                    this.cache[targetSlug] = entry;

                    if (this.activeCategory === targetSlug) {
                        this.items = entry.albums;
                        this.totalInCategory = entry.total_in_category;
                        this.activeCategoryName = entry.category_name;
                        this.archiveUrl = entry.archive_url;
                        this.statusMessage = this.formatCategoryStatus(entry.category_name, entry.albums.length, entry.total_in_category);
                    }
                } catch (err) {
                    if (err && err.name === 'AbortError') {
                        return;
                    }

                    if (this.activeCategory === targetSlug) {
                        this.error = 'Gagal memuat daftar album untuk kategori ini. Silakan coba lagi atau buka arsip lengkap.';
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
                if (this.activeCategory !== 'all') {
                    delete this.cache[this.activeCategory];
                    this.selectCategory(this.activeCategory, false);
                }
            },

            formatCategoryStatus(categoryName, shownCount, totalCount) {
                if (shownCount === 0) {
                    return `Belum ada album dokumentasi pada kategori ${categoryName}.`;
                }

                if (totalCount > shownCount) {
                    return `Menampilkan ${shownCount} dari ${totalCount} album pada kategori ${categoryName}.`;
                }

                return `Menampilkan ${shownCount} album pada kategori ${categoryName}.`;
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

                    const title = `Embed Instagram ${this.handle} — ${this.activeItem?.post_type_label || 'Post'}`;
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
                        'block w-full h-full max-h-[560px] object-contain bg-black'
                    );
                    if (videoEl) {
                        host.replaceChildren(videoEl);
                        videoEl.play().catch(() => {});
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
            previousFocus: null,

            init() {
                this.$watch('modalOpen', (isOpen) => {
                    document.documentElement.classList.toggle('overflow-hidden', isOpen);
                });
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
                this.modalOpen = true;

                this.$nextTick(() => {
                    const host = this.$refs.modalPlayerHost;
                    if (host instanceof HTMLElement) {
                        if (hasLocal) {
                            const videoEl = createSafeLocalVideoElement(
                                video.video_file_url,
                                video.thumbnail_url || '',
                                video.title,
                                'block w-full h-full max-h-[72svh] object-contain bg-black'
                            );
                            if (videoEl) {
                                host.replaceChildren(videoEl);
                                videoEl.play().catch(() => {});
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
