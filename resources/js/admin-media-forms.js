const ALLOWED_IMAGE_MIME_TYPES = new Set(['image/jpeg', 'image/png', 'image/webp']);
const ALLOWED_IMAGE_EXTENSIONS = new Set(['jpg', 'jpeg', 'png', 'webp']);

const YOUTUBE_HOSTS = new Set([
    'youtube.com',
    'www.youtube.com',
    'm.youtube.com',
    'youtu.be',
    'youtube-nocookie.com',
    'www.youtube-nocookie.com',
]);

const VIMEO_HOSTS = new Set([
    'vimeo.com',
    'www.vimeo.com',
    'player.vimeo.com',
]);

function slugifyText(value) {
    return String(value || '')
        .toLowerCase()
        .normalize('NFKD')
        .replace(/[\u0300-\u036f]/g, '')
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-+|-+$/g, '')
        .slice(0, 180);
}

function formatBytes(bytes) {
    if (!Number.isFinite(bytes) || bytes <= 0) {
        return '0 KB';
    }
    if (bytes < 1024 * 1024) {
        return `${Math.max(1, Math.round(bytes / 1024))} KB`;
    }

    return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
}

function inspectVideoUrl(rawUrl) {
    const trimmed = String(rawUrl || '').trim();
    if (trimmed === '') {
        return { state: 'empty', provider: null, providerLabel: '', videoId: '', embedUrl: '', fallbackThumbnailUrl: '' };
    }

    if (/[\x00-\x1F\x7F\s<>"'`]/.test(trimmed)) {
        return { state: 'invalid', provider: null, providerLabel: '', videoId: '', embedUrl: '', fallbackThumbnailUrl: '' };
    }

    let parsed;
    try {
        parsed = new URL(trimmed);
    } catch {
        return { state: 'invalid', provider: null, providerLabel: '', videoId: '', embedUrl: '', fallbackThumbnailUrl: '' };
    }

    if (
        (parsed.protocol !== 'https:' && parsed.protocol !== 'http:')
        || parsed.username !== ''
        || parsed.password !== ''
        || parsed.port !== ''
    ) {
        return { state: 'invalid', provider: null, providerLabel: '', videoId: '', embedUrl: '', fallbackThumbnailUrl: '' };
    }

    const host = parsed.hostname.toLowerCase();
    const path = parsed.pathname.replace(/^\/+|\/+$/g, '');

    if (YOUTUBE_HOSTS.has(host)) {
        let videoId = '';
        if (host === 'youtu.be') {
            videoId = path.split('/')[0] || '';
        } else if (path === 'watch') {
            videoId = parsed.searchParams.get('v') || '';
        } else {
            const match = path.match(/^(?:embed|shorts|live)\/([A-Za-z0-9_-]{11})(?:\/.*)?$/);
            if (match) {
                videoId = match[1];
            }
        }

        if (/^[A-Za-z0-9_-]{11}$/.test(videoId)) {
            return {
                state: 'valid',
                provider: 'youtube',
                providerLabel: 'YouTube',
                videoId,
                embedUrl: `https://www.youtube-nocookie.com/embed/${videoId}?rel=0`,
                fallbackThumbnailUrl: `https://i.ytimg.com/vi/${videoId}/hqdefault.jpg`,
            };
        }

        return { state: 'invalid', provider: null, providerLabel: '', videoId: '', embedUrl: '', fallbackThumbnailUrl: '' };
    }

    if (VIMEO_HOSTS.has(host)) {
        const match = path.match(
            /^(?:(?:video|manage\/videos|channels\/[A-Za-z0-9_-]+|groups\/[A-Za-z0-9_-]+\/videos)\/)?(\d{4,15})(?:\/[A-Za-z0-9_-]+)?$/,
        );
        if (match) {
            const videoId = match[1];
            return {
                state: 'valid',
                provider: 'vimeo',
                providerLabel: 'Vimeo',
                videoId,
                embedUrl: `https://player.vimeo.com/video/${videoId}`,
                fallbackThumbnailUrl: '',
            };
        }
    }

    return { state: 'invalid', provider: null, providerLabel: '', videoId: '', embedUrl: '', fallbackThumbnailUrl: '' };
}

function inspectInstagramPostUrl(rawUrl) {
    const trimmed = String(rawUrl || '').trim();
    if (trimmed === '') {
        return 'empty';
    }
    if (/[\x00-\x1F\x7F\s<>"'`]/.test(trimmed)) {
        return 'invalid';
    }

    let parsed;
    try {
        parsed = new URL(trimmed);
    } catch {
        return 'invalid';
    }

    const host = parsed.hostname.toLowerCase();
    if (
        (parsed.protocol !== 'https:' && parsed.protocol !== 'http:')
        || parsed.username !== ''
        || parsed.password !== ''
        || parsed.port !== ''
        || (host !== 'instagram.com' && host !== 'www.instagram.com')
    ) {
        return 'invalid';
    }

    return /^\/(?:[A-Za-z0-9._]+\/)?(?:p|reel|reels|tv)\/[A-Za-z0-9_-]+\/?$/i.test(parsed.pathname)
        ? 'valid'
        : 'invalid';
}

function registerAdminMediaForms() {
    if (!window.Alpine) {
        return;
    }

    /**
     * Reusable local image file input preview with objectURL cleanup & removal toggle.
     */
    window.Alpine.data('editorialImageField', (config = {}) => ({
        initialUrl: typeof config.initialUrl === 'string' ? config.initialUrl : '',
        maxUploadKb: Number(config.maxUploadKb) > 0 ? Number(config.maxUploadKb) : 10240,
        previewUrl: '',
        fileName: '',
        fileSizeText: '',
        clientError: '',
        markedForRemoval: Boolean(config.removeChecked),

        get activePreviewUrl() {
            if (this.previewUrl !== '') {
                return this.previewUrl;
            }
            if (this.markedForRemoval) {
                return '';
            }
            return this.initialUrl;
        },

        onFileChange(event) {
            this.revokePreview();
            this.clientError = '';
            this.fileName = '';
            this.fileSizeText = '';

            const input = event.target;
            const file = input?.files?.[0];
            if (!file) {
                return;
            }

            const ext = (file.name.split('.').pop() || '').toLowerCase();
            const mime = (file.type || '').toLowerCase();
            const maxBytes = this.maxUploadKb * 1024;

            if (!ALLOWED_IMAGE_EXTENSIONS.has(ext) && !ALLOWED_IMAGE_MIME_TYPES.has(mime)) {
                this.clientError = 'Format file tidak didukung. Gunakan JPG, JPEG, PNG, atau WebP.';
                return;
            }

            if (file.size > maxBytes) {
                const maxMb = Math.round(this.maxUploadKb / 1024);
                this.clientError = `Ukuran file (${formatBytes(file.size)}) melebihi batas maksimal ${maxMb} MB.`;
                return;
            }

            this.markedForRemoval = false;
            this.fileName = file.name;
            this.fileSizeText = formatBytes(file.size);
            this.previewUrl = URL.createObjectURL(file);
        },

        clearSelection() {
            this.revokePreview();
            this.fileName = '';
            this.fileSizeText = '';
            this.clientError = '';
            if (this.$refs.fileInput) {
                this.$refs.fileInput.value = '';
            }
        },

        revokePreview() {
            if (this.previewUrl !== '') {
                URL.revokeObjectURL(this.previewUrl);
                this.previewUrl = '';
            }
        },

        destroy() {
            this.revokePreview();
        },
    }));

    /**
     * Instagram Highlight Create/Edit form controller (live URL hint + FR-13 clearance check).
     */
    window.Alpine.data('editorialInstagramForm', (config = {}) => ({
        postUrl: typeof config.postUrl === 'string' ? config.postUrl : '',
        status: typeof config.status === 'string' ? config.status : 'draft',
        cleared: Boolean(config.cleared),

        get urlState() {
            return inspectInstagramPostUrl(this.postUrl);
        },

        get needsClearanceWarning() {
            return this.status === 'published' && !this.cleared;
        },
    }));

    /**
     * Video Create/Edit form controller: auto-slug, real-time YouTube/Vimeo whitelist inspector,
     * facade click-to-preview player, featured warning, and FR-13 clearance check.
     */
    window.Alpine.data('editorialVideoForm', (config = {}) => ({
        source: typeof config.source === 'string' ? config.source : '',
        slug: typeof config.slug === 'string' ? config.slug : '',
        manual: Boolean(config.locked || (typeof config.slug === 'string' && config.slug.trim() !== '')),
        embedUrl: typeof config.embedUrl === 'string' ? config.embedUrl : '',
        isFeatured: Boolean(config.isFeatured),
        status: typeof config.status === 'string' ? config.status : 'draft',
        cleared: Boolean(config.cleared),
        previewPlaying: false,

        init() {
            this.$watch('embedUrl', () => {
                this.previewPlaying = false;
            });
        },

        get embedInfo() {
            return inspectVideoUrl(this.embedUrl);
        },

        get needsClearanceWarning() {
            return this.status === 'published' && !this.cleared;
        },

        onSourceInput() {
            if (!this.manual) {
                this.slug = slugifyText(this.source);
            }
        },

        onSlugInput() {
            this.manual = this.slug.trim() !== '';
        },

        regenerate() {
            this.manual = false;
            this.slug = slugifyText(this.source);
        },

        playPreview() {
            if (this.embedInfo.state === 'valid') {
                this.previewPlaying = true;
            }
        },

        stopPreview() {
            this.previewPlaying = false;
        },
    }));

    /**
     * Accessible 5-tab WAI-ARIA settings controller (role="tablist"/"tab"/"tabpanel")
     * with ArrowLeft/ArrowRight/Home/End keyboard navigation and live tab state preservation.
     */
    window.Alpine.data('editorialSettingsTabs', (config = {}) => ({
        tabs: Array.isArray(config.tabs) && config.tabs.length > 0
            ? config.tabs
            : ['hero', 'stats', 'about', 'social_contact', 'seo_media'],
        activeTab: typeof config.initialTab === 'string' && config.initialTab !== ''
            ? config.initialTab
            : 'hero',
        statsMode: typeof config.statsMode === 'string' && config.statsMode !== ''
            ? config.statsMode
            : 'auto',
        seoMetaTitle: typeof config.seoMetaTitle === 'string' ? config.seoMetaTitle : '',
        seoMetaDescription: typeof config.seoMetaDescription === 'string' ? config.seoMetaDescription : '',
        watermarkEnabled: Boolean(config.watermarkEnabled),

        init() {
            if (!this.tabs.includes(this.activeTab)) {
                this.activeTab = this.tabs[0];
            }
        },

        selectTab(tabId, focusButton = false) {
            if (!this.tabs.includes(tabId)) {
                return;
            }

            this.activeTab = tabId;

            if (focusButton) {
                this.$nextTick(() => {
                    const button = this.$refs[`tab_${tabId}`];
                    if (button && typeof button.focus === 'function') {
                        button.focus();
                    }
                });
            }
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
            this.selectTab(this.tabs[nextIndex], true);
        },
    }));
}

document.addEventListener('alpine:init', registerAdminMediaForms, { once: true });
if (window.Alpine && window.__editorialAlpineStarted) {
    registerAdminMediaForms();
}
