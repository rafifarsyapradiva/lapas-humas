import { measureSlidingPill } from './modules/public-utils';
import { registerInstagramShowcase } from './modules/public-instagram-showcase';
import { registerVideoPlayer } from './modules/public-video-player';

function registerHomeComponents() {
    const Alpine = window.Alpine;
    if (!Alpine || window.__editorialPublicHomeRegistered) {
        return;
    }

    window.__editorialPublicHomeRegistered = true;

    registerInstagramShowcase();
    registerVideoPlayer();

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
            mountedSlides: { 0: true },

            init() {
                this.reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                if (this.total > 1 && !this.reducedMotion) {
                    const beginSlideshow = () => {
                        if (!this.paused && !document.hidden) {
                            this.mountSlide(1);
                            this.start();
                        }
                    };

                    if (document.readyState === 'complete') {
                        window.setTimeout(beginSlideshow, 800);
                    } else {
                        window.addEventListener('load', () => {
                            window.setTimeout(beginSlideshow, 800);
                        }, { once: true });
                    }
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

            mountSlide(index) {
                const safeIdx = ((index % this.total) + this.total) % this.total;
                if (!this.mountedSlides[safeIdx]) {
                    this.mountedSlides = { ...this.mountedSlides, [safeIdx]: true };
                }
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
                    const nextIndex = (this.current + 1) % this.total;
                    this.mountSlide(nextIndex);
                    this.mountSlide((nextIndex + 1) % this.total);
                    this.current = nextIndex;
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
                const safeIdx = ((index % this.total) + this.total) % this.total;
                this.mountSlide(safeIdx);
                this.mountSlide((safeIdx + 1) % this.total);
                this.current = safeIdx;
                if (!this.paused && this.total > 1 && !this.reducedMotion) {
                    this.start();
                }
            },
        };
    });

    /**
     * Filter kategori & pagination dokumentasi foto acara (FR-02).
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
            _pillViewportObserver: null,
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

                const activatePill = () => {
                    this.syncPill(false);

                    const track = this.$refs.albumTabTrack;
                    if (track instanceof HTMLElement && 'ResizeObserver' in window && !this._pillObserver) {
                        this._pillObserver = new ResizeObserver(() => this.syncPill(false));
                        this._pillObserver.observe(track);
                    }

                    if (!this._onPillResize) {
                        this._onPillResize = () => this.syncPill(false);
                        window.addEventListener('resize', this._onPillResize, { passive: true });
                    }
                };

                // Hindari forced layout pada section content-visibility:auto saat initial load;
                // ukur posisi pill hanya saat tab track mendekati viewport.
                const track = this.$refs.albumTabTrack;
                if (track instanceof HTMLElement && 'IntersectionObserver' in window) {
                    this._pillViewportObserver = new IntersectionObserver(
                        (entries) => {
                            if (entries.some((entry) => entry.isIntersecting)) {
                                this._pillViewportObserver?.disconnect();
                                this._pillViewportObserver = null;
                                activatePill();
                            }
                        },
                        { rootMargin: '220px 0px' }
                    );
                    this._pillViewportObserver.observe(track);
                } else {
                    this.$nextTick(activatePill);
                }
            },

            destroy() {
                if (this._pillViewportObserver) {
                    this._pillViewportObserver.disconnect();
                    this._pillViewportObserver = null;
                }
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
}

document.addEventListener('alpine:init', registerHomeComponents, { once: true });
if (window.Alpine && window.__editorialAlpineStarted) {
    registerHomeComponents();
}
