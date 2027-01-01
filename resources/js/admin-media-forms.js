import {
    convertHeicFileIfNeeded,
    isAllowedImageFile,
    isHeicByMetadata,
} from './heic-converter';

const ALLOWED_VIDEO_MIME_TYPES = new Set(['video/mp4', 'video/webm']);
const ALLOWED_VIDEO_EXTENSIONS = new Set(['mp4', 'webm']);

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

const INSTAGRAM_HOSTS = new Set([
    'instagram.com',
    'www.instagram.com',
    'm.instagram.com',
]);

const INSTAGRAM_RESERVED_SHORTCODES = new Set([
    'embed',
    'captioned',
]);

const INSTAGRAM_RESERVED_PREFIXES = new Set([
    'share',
    'stories',
    'explore',
    'accounts',
    'direct',
    'legal',
    'about',
    'developer',
    'api',
    'p',
    'reel',
    'reels',
    'tv',
]);

const COMMON_ASPECT_RATIOS = [
    { label: '21:9', value: 21 / 9 },
    { label: '16:9', value: 16 / 9 },
    { label: '3:2', value: 3 / 2 },
    { label: '4:3', value: 4 / 3 },
    { label: '1:1', value: 1 },
    { label: '4:5', value: 4 / 5 },
    { label: '3:4', value: 3 / 4 },
    { label: '2:3', value: 2 / 3 },
    { label: '9:16', value: 9 / 16 },
];

function formatAspectRatio(width, height) {
    if (!Number.isFinite(width) || !Number.isFinite(height) || width <= 0 || height <= 0) {
        return '';
    }

    const ratio = width / height;
    for (const preset of COMMON_ASPECT_RATIOS) {
        if (Math.abs(ratio - preset.value) <= 0.03) {
            return preset.label;
        }
    }

    const gcd = (a, b) => (b === 0 ? a : gcd(b, a % b));
    const divisor = gcd(Math.round(width), Math.round(height));
    const rw = Math.round(width / divisor);
    const rh = Math.round(height / divisor);

    if (rw <= 25 && rh <= 25) {
        return `${rw}:${rh}`;
    }

    return `${ratio.toFixed(2)}:1`;
}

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
    const emptyResult = {
        state: 'empty',
        provider: null,
        providerLabel: '',
        videoId: '',
        embedUrl: '',
        externalUrl: '',
        fallbackThumbnailUrl: '',
    };
    const invalidResult = {
        state: 'invalid',
        provider: null,
        providerLabel: '',
        videoId: '',
        embedUrl: '',
        externalUrl: '',
        fallbackThumbnailUrl: '',
    };

    const trimmed = String(rawUrl || '').trim();
    if (trimmed === '') {
        return emptyResult;
    }

    if (/[\x00-\x1F\x7F\s<>"'`]/.test(trimmed)) {
        return invalidResult;
    }

    let parsed;
    try {
        parsed = new URL(trimmed);
    } catch {
        return invalidResult;
    }

    if (
        (parsed.protocol !== 'https:' && parsed.protocol !== 'http:')
        || parsed.username !== ''
        || parsed.password !== ''
        || parsed.port !== ''
    ) {
        return invalidResult;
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
                externalUrl: `https://www.youtube.com/watch?v=${videoId}`,
                fallbackThumbnailUrl: `https://i.ytimg.com/vi/${videoId}/hqdefault.jpg`,
            };
        }

        return invalidResult;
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
                externalUrl: `https://vimeo.com/${videoId}`,
                fallbackThumbnailUrl: '',
            };
        }
    }

    if (INSTAGRAM_HOSTS.has(host)) {
        const match = path.match(
            /^(?:([A-Za-z0-9._]+)\/)?(p|reel|reels|tv)\/([A-Za-z0-9_-]{5,64})(?:\/embed(?:\/captioned)?)?$/i,
        );
        if (match) {
            const prefix = (match[1] || '').toLowerCase();
            const rawType = match[2].toLowerCase();
            const type = rawType === 'reels' ? 'reel' : rawType;
            const shortcode = match[3];

            if (
                (prefix === '' || !INSTAGRAM_RESERVED_PREFIXES.has(prefix))
                && !INSTAGRAM_RESERVED_SHORTCODES.has(shortcode.toLowerCase())
            ) {
                return {
                    state: 'valid',
                    provider: 'instagram',
                    providerLabel: 'Instagram',
                    videoId: shortcode,
                    embedUrl: `https://www.instagram.com/${type}/${shortcode}/embed/`,
                    externalUrl: `https://www.instagram.com/${type}/${shortcode}/`,
                    fallbackThumbnailUrl: '',
                };
            }
        }
    }

    return invalidResult;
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

function bindAdminInstagramMeasureListener() {
    if (window.__editorialAdminInstagramMeasureBound) {
        return;
    }

    window.__editorialAdminInstagramMeasureBound = true;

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

let adminInstagramEmbedScriptPromise = null;

function loadAdminInstagramEmbedScript() {
    if (window.instgrm && window.instgrm.Embeds && typeof window.instgrm.Embeds.process === 'function') {
        return Promise.resolve(window.instgrm);
    }

    if (adminInstagramEmbedScriptPromise) {
        return adminInstagramEmbedScriptPromise;
    }

    adminInstagramEmbedScriptPromise = new Promise((resolve, reject) => {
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
            adminInstagramEmbedScriptPromise = null;
            reject(new Error('Gagal memuat Instagram embed.js'));
        };
        document.body.appendChild(script);
    });

    return adminInstagramEmbedScriptPromise;
}

function mountAdminInstagramEmbed(host, permalinkUrl, fallbackEmbedUrl, title) {
    if (!(host instanceof HTMLElement)) {
        return;
    }

    host.replaceChildren();

    const blockquote = document.createElement('blockquote');
    blockquote.className = 'instagram-media';
    blockquote.setAttribute('data-instgrm-permalink', permalinkUrl);
    blockquote.setAttribute('data-instgrm-version', '14');
    blockquote.style.margin = '0 auto';
    blockquote.style.width = '100%';
    blockquote.style.maxWidth = '350px';
    blockquote.style.minWidth = '320px';

    const link = document.createElement('a');
    link.href = permalinkUrl;
    link.target = '_blank';
    link.rel = 'noopener noreferrer';
    link.textContent = 'Memuat embed resmi Instagram...';
    blockquote.appendChild(link);
    host.appendChild(blockquote);

    loadAdminInstagramEmbedScript()
        .then((instgrm) => {
            if (instgrm && instgrm.Embeds && typeof instgrm.Embeds.process === 'function') {
                instgrm.Embeds.process(host);
            }
        })
        .catch(() => {
            if (typeof fallbackEmbedUrl === 'string' && fallbackEmbedUrl.startsWith('https://www.instagram.com/')) {
                const iframe = document.createElement('iframe');
                iframe.src = fallbackEmbedUrl;
                iframe.title = title || 'Pratinjau pemutar video Instagram';
                iframe.className = 'block w-full h-[760px] border-0 bg-white';
                iframe.allow = 'autoplay; clipboard-write; encrypted-media; picture-in-picture; web-share';
                iframe.allowFullscreen = true;
                iframe.referrerPolicy = 'strict-origin-when-cross-origin';
                iframe.setAttribute('allowtransparency', 'true');
                iframe.setAttribute('scrolling', 'no');
                iframe.setAttribute('data-instagram-embed-iframe', 'true');
                host.replaceChildren(iframe);
            }
        });
}

function registerAdminMediaForms() {
    if (!window.Alpine) {
        return;
    }

    bindAdminInstagramMeasureListener();

    /**
     * Reusable local image file input preview with objectURL cleanup & removal toggle.
     */
    window.Alpine.data('editorialImageField', (config = {}) => ({
        initialUrl: typeof config.initialUrl === 'string' ? config.initialUrl : '',
        maxUploadKb: Number(config.maxUploadKb) > 0 ? Number(config.maxUploadKb) : 20480,
        previewUrl: '',
        fileName: '',
        fileSizeText: '',
        clientError: '',
        converting: false,
        convertedFromHeic: false,
        selectionToken: 0,
        boundForm: null,
        formSubmitHandler: null,
        markedForRemoval: Boolean(config.removeChecked),
        imageWidth: 0,
        imageHeight: 0,
        aspectLabel: '',

        init() {
            this.$watch('markedForRemoval', (removed) => {
                if (removed && this.previewUrl === '') {
                    this.resetDimensions();
                }
            });

            const form = this.$el?.closest('form');
            if (form) {
                this.boundForm = form;
                this.formSubmitHandler = (event) => {
                    if (this.converting) {
                        event.preventDefault();
                        this.clientError = 'Tunggu sebentar, foto HEIC sedang dikonversi sebelum dapat disimpan.';
                    }
                };
                form.addEventListener('submit', this.formSubmitHandler);
            }
        },

        get activePreviewUrl() {
            if (this.previewUrl !== '') {
                return this.previewUrl;
            }
            if (this.markedForRemoval) {
                return '';
            }
            return this.initialUrl;
        },

        onPreviewLoad(event) {
            const img = event?.target;
            const width = Number(img?.naturalWidth || 0);
            const height = Number(img?.naturalHeight || 0);
            if (width > 0 && height > 0) {
                this.imageWidth = width;
                this.imageHeight = height;
                const ratio = formatAspectRatio(width, height);
                this.aspectLabel = ratio !== '' ? `${ratio} · ${width}×${height}` : `${width}×${height}`;
            } else {
                this.resetDimensions();
            }
        },

        resetDimensions() {
            this.imageWidth = 0;
            this.imageHeight = 0;
            this.aspectLabel = '';
        },

        async onFileChange(event) {
            const token = ++this.selectionToken;
            this.revokePreview();
            this.resetDimensions();
            this.clientError = '';
            this.fileName = '';
            this.fileSizeText = '';
            this.converting = false;
            this.convertedFromHeic = false;

            const input = event.target;
            const file = input?.files?.[0];
            if (!file) {
                return;
            }

            const maxBytes = this.maxUploadKb * 1024;

            if (!isAllowedImageFile(file)) {
                this.clientError = 'Format file tidak didukung. Gunakan JPG, JPEG, PNG, WebP, atau HEIC.';
                return;
            }

            if (file.size <= 0) {
                this.clientError = 'File gambar kosong dan tidak dapat diunggah.';
                return;
            }

            if (file.size > maxBytes) {
                const maxMb = Math.round(this.maxUploadKb / 1024);
                this.clientError = `Ukuran file (${formatBytes(file.size)}) melebihi batas maksimal ${maxMb} MB.`;
                return;
            }

            if (isHeicByMetadata(file)) {
                this.converting = true;
                this.markedForRemoval = false;
                this.fileName = file.name;
                this.fileSizeText = formatBytes(file.size);

                try {
                    const { file: convertedFile, converted } = await convertHeicFileIfNeeded(file, {
                        maxBytes,
                    });

                    if (token !== this.selectionToken) {
                        return;
                    }

                    if (converted && typeof DataTransfer !== 'undefined' && input) {
                        const dt = new DataTransfer();
                        dt.items.add(convertedFile);
                        input.files = dt.files;
                    }

                    this.converting = false;
                    this.convertedFromHeic = converted;
                    this.fileName = convertedFile.name;
                    this.fileSizeText = converted
                        ? `${formatBytes(convertedFile.size)} · dari HEIC`
                        : formatBytes(convertedFile.size);
                    this.previewUrl = URL.createObjectURL(convertedFile);
                } catch (err) {
                    if (token !== this.selectionToken) {
                        return;
                    }

                    this.converting = false;
                    this.convertedFromHeic = false;
                    this.fileName = '';
                    this.fileSizeText = '';
                    if (input) {
                        input.value = '';
                    }
                    this.clientError = err instanceof Error
                        ? err.message
                        : 'Gagal mengonversi foto HEIC di browser.';
                }

                return;
            }

            this.markedForRemoval = false;
            this.fileName = file.name;
            this.fileSizeText = formatBytes(file.size);
            this.previewUrl = URL.createObjectURL(file);
        },

        clearSelection() {
            this.selectionToken += 1;
            this.converting = false;
            this.convertedFromHeic = false;
            this.revokePreview();
            this.resetDimensions();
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
            if (this.boundForm && this.formSubmitHandler) {
                this.boundForm.removeEventListener('submit', this.formSubmitHandler);
                this.boundForm = null;
                this.formSubmitHandler = null;
            }
            this.revokePreview();
        },
    }));

    /**
     * Reusable local video file (MP4/WebM) input preview with objectURL cleanup & removal toggle.
     */
    window.Alpine.data('editorialVideoFileField', (config = {}) => ({
        initialUrl: typeof config.initialUrl === 'string' ? config.initialUrl : '',
        maxUploadKb: Number(config.maxUploadKb) > 0 ? Number(config.maxUploadKb) : 30720,
        previewUrl: '',
        fileName: '',
        fileSizeText: '',
        clientError: '',
        markedForRemoval: Boolean(config.removeChecked),

        get activeVideoUrl() {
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

            if (!ALLOWED_VIDEO_EXTENSIONS.has(ext) && !ALLOWED_VIDEO_MIME_TYPES.has(mime)) {
                this.clientError = 'Format file video tidak didukung. Gunakan MP4 atau WebM.';
                return;
            }

            if (file.size > maxBytes) {
                const maxMb = Math.round(this.maxUploadKb / 1024);
                this.clientError = `Ukuran file video (${formatBytes(file.size)}) melebihi batas maksimal ${maxMb} MB.`;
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
            if (this.$refs.videoFileInput) {
                this.$refs.videoFileInput.value = '';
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
     * Instagram Highlight Create/Edit form controller (live URL hint, preview state, & FR-13 clearance check).
     */
    window.Alpine.data('editorialInstagramForm', (config = {}) => ({
        postUrl: typeof config.postUrl === 'string' ? config.postUrl : '',
        postType: typeof config.postType === 'string' ? config.postType : 'post',
        caption: typeof config.caption === 'string' ? config.caption : '',
        postedAt: typeof config.postedAt === 'string' ? config.postedAt : '',
        previewUrl: typeof config.previewUrl === 'string' ? config.previewUrl : '',
        status: typeof config.status === 'string' ? config.status : 'draft',
        cleared: Boolean(config.cleared),

        get urlState() {
            return inspectInstagramPostUrl(this.postUrl);
        },

        get needsClearanceWarning() {
            return this.status === 'published' && !this.cleared;
        },

        get postTypeLabel() {
            return { post: 'Post', carousel: 'Carousel', reels: 'Reels' }[this.postType] || 'Post';
        },

        get formattedPostedAt() {
            if (!this.postedAt) {
                return '';
            }
            const parts = this.postedAt.split('-');
            if (parts.length !== 3) {
                return this.postedAt;
            }
            const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
            return `${parseInt(parts[2], 10)} ${months[parseInt(parts[1], 10) - 1] || parts[1]} ${parts[0]}`;
        },
    }));

    /**
     * Video Create/Edit form controller: auto-slug, real-time YouTube/Vimeo whitelist inspector,
     * facade click-to-preview player, shared live preview state, featured warning, and FR-13 clearance check.
     */
    window.Alpine.data('editorialVideoForm', (config = {}) => {
        const categoryOptions = Array.isArray(config.categoryOptions)
            ? config.categoryOptions.map((item) => String(item || '').trim()).filter(Boolean)
            : [];
        const initialCategory = typeof config.categoryLabel === 'string' ? config.categoryLabel.trim() : '';
        const hasInitialInOptions = initialCategory === '' || categoryOptions.includes(initialCategory);

        return {
            source: typeof config.source === 'string' ? config.source : '',
            slug: typeof config.slug === 'string' ? config.slug : '',
            manual: Boolean(config.locked || (typeof config.slug === 'string' && config.slug.trim() !== '')),
            embedUrl: typeof config.embedUrl === 'string' ? config.embedUrl : '',
            categoryOptions,
            categoryLabel: initialCategory,
            originalCategoryLabel: typeof config.originalCategoryLabel === 'string' ? config.originalCategoryLabel.trim() : '',
            categoryMode: hasInitialInOptions ? 'select' : 'manual',
            selectedCategoryOption: hasInitialInOptions ? initialCategory : '__manual__',
            renameCategoryGlobally: Boolean(config.renameCategoryGlobally),
            videoDate: typeof config.videoDate === 'string' ? config.videoDate : '',
            synopsis: typeof config.synopsis === 'string' ? config.synopsis : '',
            sortOrder: config.sortOrder !== undefined && config.sortOrder !== null ? String(config.sortOrder) : '',
            thumbPreviewUrl: typeof config.thumbPreviewUrl === 'string' ? config.thumbPreviewUrl : '',
            hasLocalFile: Boolean(config.hasLocalFile),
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

            get activePreviewThumb() {
                return this.thumbPreviewUrl || this.embedInfo.fallbackThumbnailUrl || '';
            },

            get previewSourceText() {
                const providerLabel = this.embedInfo.providerLabel || (this.hasLocalFile ? 'Video Lokal' : '');
                if (!providerLabel) {
                    return 'Belum ada sumber';
                }
                if (this.hasLocalFile && providerLabel !== 'Video Lokal') {
                    return `${providerLabel} · MP4 Lokal`;
                }
                return providerLabel;
            },

            get formattedVideoDate() {
                if (!this.videoDate) {
                    return '';
                }
                const parts = this.videoDate.split('-');
                if (parts.length !== 3) {
                    return this.videoDate;
                }
                const months = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
                return `${parseInt(parts[2], 10)} ${months[parseInt(parts[1], 10) - 1] || parts[1]} ${parts[0]}`;
            },

            get previewMetaLine() {
                return [
                    this.isFeatured ? 'Unggulan' : '',
                    this.categoryLabel.trim(),
                ]
                    .filter(Boolean)
                    .join(' · ');
            },

            get needsClearanceWarning() {
                return this.status === 'published' && !this.cleared;
            },

            onCategorySelectChange(event) {
                const value = String(event?.target?.value || '');
                if (value === '__manual__') {
                    this.categoryMode = 'manual';
                    this.$nextTick(() => {
                        this.$refs.categoryManualInput?.focus();
                        this.$refs.categoryManualInput?.select();
                    });
                    return;
                }

                this.categoryLabel = value;
                this.renameCategoryGlobally = false;
            },

            toggleCategoryMode() {
                if (this.categoryMode === 'manual') {
                    const trimmed = this.categoryLabel.trim();
                    const matched = this.categoryOptions.find(
                        (opt) => opt.toLowerCase() === trimmed.toLowerCase()
                    );
                    if (matched) {
                        this.categoryLabel = matched;
                        this.selectedCategoryOption = matched;
                    } else if (trimmed === '') {
                        this.selectedCategoryOption = '';
                    } else {
                        this.selectedCategoryOption = '';
                        this.categoryLabel = '';
                    }
                    this.renameCategoryGlobally = false;
                    this.categoryMode = 'select';
                    return;
                }

                this.categoryMode = 'manual';
                this.selectedCategoryOption = '__manual__';
                this.$nextTick(() => {
                    this.$refs.categoryManualInput?.focus();
                    this.$refs.categoryManualInput?.select();
                });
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

                    if (this.embedInfo.provider === 'instagram') {
                        this.$nextTick(() => {
                            mountAdminInstagramEmbed(
                                this.$refs.instagramPreviewHost,
                                this.embedInfo.externalUrl,
                                this.embedInfo.embedUrl,
                                this.source || 'Pratinjau pemutar video Instagram'
                            );
                        });
                    }
                }
            },

            stopPreview() {
                this.previewPlaying = false;
                if (this.$refs.instagramPreviewHost instanceof HTMLElement) {
                    this.$refs.instagramPreviewHost.replaceChildren();
                }
            },
        };
    });

    /**
     * Accessible 5-tab WAI-ARIA settings controller (role="tablist"/"tab"/"tabpanel")
     * with ArrowLeft/ArrowRight/Home/End keyboard navigation and live tab state preservation.
     */
    window.Alpine.data('editorialSettingsTabs', (config = {}) => ({
        tabs: Array.isArray(config.tabs) && config.tabs.length > 0
            ? config.tabs
            : ['hero', 'home_sections', 'stats', 'about', 'social_contact', 'seo_media'],
        activeTab: typeof config.initialTab === 'string' && config.initialTab !== ''
            ? config.initialTab
            : 'hero',
        statsMode: typeof config.statsMode === 'string' && config.statsMode !== ''
            ? config.statsMode
            : 'auto',
        gallerySectionTitle: typeof config.gallerySectionTitle === 'string' ? config.gallerySectionTitle : '',
        gallerySectionSubtitle: typeof config.gallerySectionSubtitle === 'string' ? config.gallerySectionSubtitle : '',
        instagramSectionTitle: typeof config.instagramSectionTitle === 'string' ? config.instagramSectionTitle : '',
        instagramSectionDescription: typeof config.instagramSectionDescription === 'string' ? config.instagramSectionDescription : '',
        videoSectionTitle: typeof config.videoSectionTitle === 'string' ? config.videoSectionTitle : '',
        videoSectionSubtitle: typeof config.videoSectionSubtitle === 'string' ? config.videoSectionSubtitle : '',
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
