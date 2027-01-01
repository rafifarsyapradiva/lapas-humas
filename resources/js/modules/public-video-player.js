import { FOCUSABLE_SELECTOR, bindInstagramMeasureListener, measureSlidingPill, parseVideoCaption, setBodyScrollLock } from './public-utils';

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
    video.setAttribute('playsinline', '');
    video.setAttribute('webkit-playsinline', '');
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

/**
 * Facade Video Player untuk Video Unggulan & Modal Cinema (FR-05).
 * 0 <iframe> & 0 <video> di HTML awal; hanya diinjeksikan saat pengguna mengklik Play.
 */
export function registerVideoPlayer() {
    const Alpine = window.Alpine;
    if (!Alpine || window.__editorialVideoPlayerRegistered) {
        return;
    }

    window.__editorialVideoPlayerRegistered = true;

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
                return Boolean(this.activeVideo);
            },

            get isWidescreenMedia() {
                if (!this.activeVideo) {
                    return false;
                }

                if (this.activeVideo.provider === 'instagram') {
                    return false;
                }

                if (this.activeVideo.video_file_url) {
                    return this.isLandscapeVideo;
                }

                return true;
            },

            get captionData() {
                return parseVideoCaption(this.activeVideo?.synopsis || '');
            },
            pillReady: false,
            pillAnimated: false,
            pillSliding: false,
            pillStyle: '',
            _pillObserver: null,
            _pillViewportObserver: null,
            _onPillResize: null,
            _pillSlideTimer: null,

            init() {
                this.$watch('modalOpen', (isOpen) => {
                    setBodyScrollLock('video-modal', isOpen);
                });

                this.$watch('selectedCategory', () => {
                    this.$nextTick(() => this.syncPill(true));
                });

                const activatePill = () => {
                    this.syncPill(false);

                    const track = this.$refs.videoTabTrack;
                    if (track instanceof HTMLElement && 'ResizeObserver' in window && !this._pillObserver) {
                        this._pillObserver = new ResizeObserver(() => this.syncPill(false));
                        this._pillObserver.observe(track);
                    }

                    if (!this._onPillResize) {
                        this._onPillResize = () => this.syncPill(false);
                        window.addEventListener('resize', this._onPillResize, { passive: true });
                    }
                };

                if (this.$refs.videoTabTrack instanceof HTMLElement) {
                    this.$nextTick(activatePill);

                    if (document.fonts && typeof document.fonts.ready?.then === 'function') {
                        document.fonts.ready.then(() => this.syncPill(false));
                    }
                }
            },

            destroy() {
                teardownPlayerHost(this.$refs.modalPlayerHost);
                setBodyScrollLock('video-modal', false);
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

                window.dispatchEvent(new CustomEvent('editorial-mobile-nav-close'));
                window.dispatchEvent(new CustomEvent('editorial-stop-featured-video'));

                this.previousFocus = triggerEl instanceof HTMLElement
                    ? triggerEl
                    : (document.activeElement instanceof HTMLElement ? document.activeElement : null);

                this.activeVideo = video;
                this.isLandscapeVideo = false;
                setBodyScrollLock('video-modal', true);
                this.modalOpen = true;

                this.$nextTick(() => {
                    const host = this.$refs.modalPlayerHost;
                    if (host instanceof HTMLElement) {
                        if (hasLocal) {
                            const videoEl = createSafeLocalVideoElement(
                                video.video_file_url,
                                video.thumbnail_url || '',
                                video.title,
                                'editorial-modal-media-el rounded-xl object-contain bg-black shadow-[0_14px_32px_-14px_rgba(15,36,62,0.32)] ring-1 ring-navy-900/10'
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
                                        videoEl.className = 'block w-full h-full object-contain bg-black';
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
                        this.$refs.closeVideoModal.focus({ preventScroll: true });
                    }
                });
            },

            closeModal() {
                if (!this.modalOpen) {
                    setBodyScrollLock('video-modal', false);
                    return;
                }

                teardownPlayerHost(this.$refs.modalPlayerHost);

                this.modalOpen = false;
                setBodyScrollLock('video-modal', false);
                this.activeVideo = null;
                this.isLandscapeVideo = false;

                this.$nextTick(() => {
                    if (this.previousFocus && document.contains(this.previousFocus)) {
                        this.previousFocus.focus({ preventScroll: true });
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
