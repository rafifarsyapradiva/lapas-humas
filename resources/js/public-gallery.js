import { setBodyScrollLock } from './modules/public-utils';

const FOCUSABLE_SELECTOR = [
    'a[href]',
    'button:not([disabled])',
    'input:not([disabled]):not([type="hidden"])',
    'select:not([disabled])',
    'textarea:not([disabled])',
    '[tabindex]:not([tabindex="-1"])',
].join(', ');

const PHOTO_HASH_REGEX = /^#foto-(\d+)$/i;

/**
 * Salin teks ke clipboard menggunakan Clipboard API modern dengan fallback aman untuk HTTP/browser lama.
 * Mempertahankan elemen fokus aktif agar focus trap Lightbox tidak terganggu.
 */
async function copyTextToClipboard(text) {
    if (typeof text !== 'string' || text.trim() === '') {
        return false;
    }

    if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function' && window.isSecureContext) {
        try {
            await navigator.clipboard.writeText(text);
            return true;
        } catch {
            // Lanjut ke fallback textarea jika izin Clipboard API ditolak browser.
        }
    }

    const activeBeforeCopy = document.activeElement instanceof HTMLElement ? document.activeElement : null;
    const textarea = document.createElement('textarea');
    textarea.value = text;
    textarea.setAttribute('readonly', '');
    textarea.setAttribute('aria-hidden', 'true');
    textarea.style.position = 'fixed';
    textarea.style.top = '-9999px';
    textarea.style.left = '-9999px';
    textarea.style.opacity = '0';

    document.body.appendChild(textarea);

    let copied = false;
    try {
        textarea.focus({ preventScroll: true });
        textarea.select();
        textarea.setSelectionRange(0, text.length);
        copied = document.execCommand('copy');
    } catch {
        copied = false;
    } finally {
        document.body.removeChild(textarea);
        if (activeBeforeCopy && document.contains(activeBeforeCopy)) {
            activeBeforeCopy.focus({ preventScroll: true });
        }
    }

    return copied;
}

function dispatchToast(message, type = 'success') {
    window.dispatchEvent(new CustomEvent('toast', {
        detail: { type, message },
    }));
}

function registerPublicGalleryComponents() {
    const Alpine = window.Alpine;
    if (!Alpine || window.__editorialPublicGalleryRegistered) {
        return;
    }

    window.__editorialPublicGalleryRegistered = true;

    /**
     * Controller Detail Album & Lightbox Interaktif Aksesibel (FR-03, FR-07, PRD Fase 2).
     * - On-demand loading gambar resolusi tinggi (`large_url`) + preload ringan foto tetangga.
     * - Deep-link hash `/galeri/{slug}#foto-{photo_id}` via `history.replaceState`.
     * - WAI-ARIA Dialog dengan focus trap, body scroll lock, navigasi keyboard, dan restore focus.
     * - Gestur swipe sentuh presisi pada perangkat mobile + aman untuk album 0 atau 1 foto.
     */
    Alpine.data('editorialAlbumGallery', (config = {}) => {
        const photos = Array.isArray(config.photos) ? config.photos : [];
        const albumTitle = typeof config.albumTitle === 'string' ? config.albumTitle : 'Album Dokumentasi';
        const canonicalUrl = typeof config.canonicalUrl === 'string' && config.canonicalUrl.trim() !== ''
            ? config.canonicalUrl.trim()
            : `${window.location.origin}${window.location.pathname}`;

        return {
            photos,
            albumTitle,
            canonicalUrl,
            visibleCount: 24,

            isOpen: false,
            activeIndex: 0,
            imageLoading: false,
            imageError: false,
            reloadNonce: 0,

            previousFocus: null,
            liveAnnouncement: '',
            albumCopied: false,
            photoCopied: false,
            albumCopyTimer: null,
            photoCopyTimer: null,

            touchStartX: 0,
            touchStartY: 0,
            touchStartTime: 0,
            swipeOffsetX: 0,
            isTouchTracking: false,
            isHorizontalSwipe: false,
            preloadedUrls: new Set(),

            get hasPhotos() {
                return this.photos.length > 0;
            },

            get hasMultiple() {
                return this.photos.length > 1;
            },

            get activePhoto() {
                if (!this.hasPhotos) {
                    return null;
                }

                return this.photos[this.activeIndex] || this.photos[0] || null;
            },

            get activePhotoSrc() {
                const base = this.activePhoto?.large_url;
                if (typeof base !== 'string' || base.trim() === '') {
                    return '';
                }

                if (this.reloadNonce <= 0) {
                    return base;
                }

                const separator = base.includes('?') ? '&' : '?';
                return `${base}${separator}retry=${this.reloadNonce}`;
            },

            get counterText() {
                if (!this.activePhoto) {
                    return '';
                }

                return `${this.activeIndex + 1} / ${this.photos.length}`;
            },

            get dialogLabel() {
                if (!this.activePhoto) {
                    return `Pratinjau foto ${this.albumTitle}`;
                }

                return `Pratinjau foto ${this.activeIndex + 1} dari ${this.photos.length} - ${this.albumTitle}`;
            },

            get swipeStyle() {
                if (!this.isHorizontalSwipe || this.swipeOffsetX === 0) {
                    return '';
                }

                if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                    return '';
                }

                return `transform: translateX(${this.swipeOffsetX}px); transition: none;`;
            },

            init() {
                this.$watch('isOpen', (open) => {
                    setBodyScrollLock('gallery-lightbox', open);
                });

                this.syncFromHash(true);
            },

            destroy() {
                setBodyScrollLock('gallery-lightbox', false);
            },

            parsePhotoIdFromHash(hashValue) {
                if (typeof hashValue !== 'string') {
                    return null;
                }

                const match = PHOTO_HASH_REGEX.exec(hashValue.trim());
                if (!match) {
                    return null;
                }

                const parsed = Number(match[1]);
                return Number.isInteger(parsed) && parsed > 0 ? parsed : null;
            },

            findIndexByPhotoId(photoId) {
                if (!Number.isInteger(photoId)) {
                    return -1;
                }

                return this.photos.findIndex((item) => Number(item.id) === photoId);
            },

            showMorePhotos() {
                this.visibleCount = Math.min(this.photos.length, this.visibleCount + 24);
                this.$nextTick(() => {
                    window.dispatchEvent(new CustomEvent('editorial:refresh-reveals'));
                });
            },

            syncFromHash(isInitial = false) {
                if (!this.hasPhotos) {
                    return;
                }

                const hash = window.location.hash;
                const photoId = this.parsePhotoIdFromHash(hash);

                if (photoId !== null) {
                    const matchedIndex = this.findIndexByPhotoId(photoId);
                    if (matchedIndex !== -1) {
                        if (matchedIndex >= this.visibleCount) {
                            this.visibleCount = matchedIndex + 1;
                        }
                        if (!this.isOpen) {
                            const originTrigger = document.getElementById(`trigger-foto-${photoId}`);
                            this.openAt(matchedIndex, originTrigger, { updateHash: false });
                        } else if (this.activeIndex !== matchedIndex) {
                            this.goTo(matchedIndex, { updateHash: false });
                        }
                    }

                    return;
                }

                if (!isInitial && this.isOpen && hash === '') {
                    this.close({ clearHash: false });
                }
            },

            syncUrlHash(photoId) {
                if (!Number.isInteger(photoId) || photoId <= 0) {
                    return;
                }

                const targetHash = `#foto-${photoId}`;
                if (window.location.hash !== targetHash) {
                    const nextUrl = `${window.location.pathname}${window.location.search}${targetHash}`;
                    window.history.replaceState(window.history.state, '', nextUrl);
                }
            },

            clearUrlHash() {
                if (PHOTO_HASH_REGEX.test(window.location.hash)) {
                    const cleanUrl = `${window.location.pathname}${window.location.search}`;
                    window.history.replaceState(window.history.state, '', cleanUrl);
                }
            },

            openAt(index, triggerEl = null, options = { updateHash: true }) {
                if (!this.hasPhotos) {
                    return;
                }

                window.dispatchEvent(new CustomEvent('editorial-mobile-nav-close'));

                const safeIndex = Math.max(0, Math.min(this.photos.length - 1, Number(index) || 0));

                if (!this.isOpen) {
                    this.previousFocus = triggerEl instanceof HTMLElement
                        ? triggerEl
                        : (document.activeElement instanceof HTMLElement ? document.activeElement : null);
                }

                this.activeIndex = safeIndex;
                this.reloadNonce = 0;
                this.imageError = false;
                this.imageLoading = true;
                this.resetSwipe();
                setBodyScrollLock('gallery-lightbox', true);
                this.isOpen = true;

                const currentPhoto = this.activePhoto;
                if (currentPhoto && options.updateHash !== false) {
                    this.syncUrlHash(Number(currentPhoto.id));
                }

                this.announceActivePhoto();

                this.$nextTick(() => {
                    this.checkCurrentImageLoaded();

                    if (this.$refs.closeButton instanceof HTMLElement) {
                        this.$refs.closeButton.focus({ preventScroll: true });
                    }
                });
            },

            goTo(index, options = { updateHash: true }) {
                if (!this.hasPhotos) {
                    return;
                }

                const safeIndex = Math.max(0, Math.min(this.photos.length - 1, Number(index) || 0));
                if (safeIndex === this.activeIndex) {
                    return;
                }

                this.activeIndex = safeIndex;
                this.reloadNonce = 0;
                this.imageError = false;
                this.imageLoading = true;
                this.photoCopied = false;
                this.resetSwipe();

                const currentPhoto = this.activePhoto;
                if (currentPhoto && options.updateHash !== false) {
                    this.syncUrlHash(Number(currentPhoto.id));
                }

                this.announceActivePhoto();

                this.$nextTick(() => {
                    this.checkCurrentImageLoaded();
                });
            },

            next() {
                if (!this.hasMultiple) {
                    return;
                }

                this.goTo((this.activeIndex + 1) % this.photos.length);
            },

            prev() {
                if (!this.hasMultiple) {
                    return;
                }

                this.goTo((this.activeIndex - 1 + this.photos.length) % this.photos.length);
            },

            close(options = { clearHash: true }) {
                if (!this.isOpen) {
                    setBodyScrollLock('gallery-lightbox', false);
                    return;
                }

                this.isOpen = false;
                setBodyScrollLock('gallery-lightbox', false);
                this.imageLoading = false;
                this.imageError = false;
                this.photoCopied = false;
                this.resetSwipe();

                if (options.clearHash !== false) {
                    this.clearUrlHash();
                }

                this.liveAnnouncement = 'Tampilan foto diperbesar ditutup.';

                const returnTarget = this.previousFocus;
                this.previousFocus = null;

                this.$nextTick(() => {
                    if (returnTarget && document.contains(returnTarget)) {
                        returnTarget.focus({ preventScroll: true });
                    }
                });
            },

            checkCurrentImageLoaded() {
                const dialog = this.$refs.lightboxDialog;
                if (!(dialog instanceof HTMLElement)) {
                    return;
                }

                const img = dialog.querySelector('[data-lightbox-img]');
                if (
                    img instanceof HTMLImageElement
                    && img.getAttribute('src') === this.activePhotoSrc
                    && img.complete
                    && img.naturalWidth > 0
                ) {
                    this.imageLoading = false;
                    this.imageError = false;
                    this.preloadNeighbors();
                }
            },

            onImageLoad() {
                this.imageLoading = false;
                this.imageError = false;
                this.preloadNeighbors();
            },

            onImageError() {
                if (!this.isOpen) {
                    return;
                }

                this.imageLoading = false;
                this.imageError = true;
            },

            retryLoad() {
                if (!this.activePhoto) {
                    return;
                }

                this.imageError = false;
                this.imageLoading = true;
                this.reloadNonce += 1;
            },

            preloadNeighbors() {
                if (!this.isOpen || !this.hasMultiple) {
                    return;
                }

                const total = this.photos.length;
                const neighborIndices = [
                    (this.activeIndex + 1) % total,
                    (this.activeIndex - 1 + total) % total,
                ];

                neighborIndices.forEach((idx) => {
                    const url = this.photos[idx]?.large_url;
                    if (typeof url === 'string' && url.trim() !== '' && !this.preloadedUrls.has(url)) {
                        this.preloadedUrls.add(url);
                        const img = new Image();
                        img.decoding = 'async';
                        img.src = url;
                    }
                });
            },

            announceActivePhoto() {
                const photo = this.activePhoto;
                if (!photo) {
                    return;
                }

                const desc = photo.caption || photo.alt || this.albumTitle;
                this.liveAnnouncement = `Foto ${this.activeIndex + 1} dari ${this.photos.length}: ${desc}`;
            },

            getFocusableElements() {
                const dialog = this.$refs.lightboxDialog;
                if (!(dialog instanceof HTMLElement)) {
                    return [];
                }

                return Array.from(dialog.querySelectorAll(FOCUSABLE_SELECTOR)).filter(
                    (el) => el instanceof HTMLElement && el.offsetParent !== null
                );
            },

            handleKeydown(event) {
                if (!this.isOpen) {
                    return;
                }

                if (event.key === 'Escape') {
                    event.preventDefault();
                    this.close();
                    return;
                }

                if (event.key === 'ArrowRight') {
                    if (this.hasMultiple) {
                        event.preventDefault();
                        this.next();
                    }
                    return;
                }

                if (event.key === 'ArrowLeft') {
                    if (this.hasMultiple) {
                        event.preventDefault();
                        this.prev();
                    }
                    return;
                }

                if (event.key === 'Home') {
                    if (this.hasMultiple) {
                        event.preventDefault();
                        this.goTo(0);
                    }
                    return;
                }

                if (event.key === 'End') {
                    if (this.hasMultiple) {
                        event.preventDefault();
                        this.goTo(this.photos.length - 1);
                    }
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
                const dialog = this.$refs.lightboxDialog;
                const activeInside = dialog instanceof HTMLElement && dialog.contains(document.activeElement);

                if (!activeInside) {
                    event.preventDefault();
                    (event.shiftKey ? last : first).focus();
                    return;
                }

                if (event.shiftKey && document.activeElement === first) {
                    event.preventDefault();
                    last.focus();
                } else if (!event.shiftKey && document.activeElement === last) {
                    event.preventDefault();
                    first.focus();
                }
            },

            onTouchStart(event) {
                if (!this.isOpen || !this.hasMultiple || !event.touches || event.touches.length !== 1) {
                    this.resetSwipe();
                    return;
                }

                const touch = event.touches[0];
                this.touchStartX = touch.clientX;
                this.touchStartY = touch.clientY;
                this.touchStartTime = Date.now();
                this.swipeOffsetX = 0;
                this.isTouchTracking = true;
                this.isHorizontalSwipe = false;
            },

            onTouchMove(event) {
                if (!this.isTouchTracking || !event.touches || event.touches.length !== 1) {
                    this.resetSwipe();
                    return;
                }

                const touch = event.touches[0];
                const dx = touch.clientX - this.touchStartX;
                const dy = touch.clientY - this.touchStartY;

                if (!this.isHorizontalSwipe) {
                    if (Math.abs(dx) > 12 && Math.abs(dx) > Math.abs(dy) * 1.25) {
                        this.isHorizontalSwipe = true;
                    } else if (Math.abs(dy) > 16) {
                        this.resetSwipe();
                        return;
                    }
                }

                if (this.isHorizontalSwipe) {
                    this.swipeOffsetX = Math.max(-72, Math.min(72, dx * 0.45));
                }
            },

            onTouchEnd(event) {
                if (!this.isTouchTracking) {
                    return;
                }

                const changedTouch = event.changedTouches && event.changedTouches[0];
                if (!changedTouch) {
                    this.resetSwipe();
                    return;
                }

                const dx = changedTouch.clientX - this.touchStartX;
                const dy = changedTouch.clientY - this.touchStartY;
                const elapsed = Date.now() - this.touchStartTime;
                const absX = Math.abs(dx);
                const absY = Math.abs(dy);

                this.resetSwipe();

                const isPredominantlyHorizontal = absX > absY * 1.2;
                const passedDistance = absX >= 48 || (absX >= 30 && elapsed <= 260);

                if (isPredominantlyHorizontal && passedDistance) {
                    if (dx < 0) {
                        this.next();
                    } else {
                        this.prev();
                    }
                }
            },

            resetSwipe() {
                this.isTouchTracking = false;
                this.isHorizontalSwipe = false;
                this.swipeOffsetX = 0;
            },

            async copyAlbumLink() {
                const targetUrl = `${window.location.origin}${window.location.pathname}` || this.canonicalUrl;
                const ok = await copyTextToClipboard(targetUrl);

                if (ok) {
                    this.albumCopied = true;
                    this.liveAnnouncement = 'Tautan album berhasil disalin ke papan klip.';
                    dispatchToast('Tautan album berhasil disalin', 'success');

                    if (this.albumCopyTimer) {
                        window.clearTimeout(this.albumCopyTimer);
                    }
                    this.albumCopyTimer = window.setTimeout(() => {
                        this.albumCopied = false;
                    }, 2200);
                } else {
                    dispatchToast('Gagal menyalin tautan album. Silakan salin URL dari bilah alamat browser.', 'error');
                }
            },

            async copyActivePhotoLink() {
                const photo = this.activePhoto;
                if (!photo) {
                    return;
                }

                const baseUrl = `${window.location.origin}${window.location.pathname}` || this.canonicalUrl;
                const photoUrl = `${baseUrl}#foto-${photo.id}`;
                const ok = await copyTextToClipboard(photoUrl);

                if (ok) {
                    this.photoCopied = true;
                    this.liveAnnouncement = 'Tautan langsung foto berhasil disalin ke papan klip.';
                    dispatchToast('Tautan foto berhasil disalin', 'success');

                    if (this.photoCopyTimer) {
                        window.clearTimeout(this.photoCopyTimer);
                    }
                    this.photoCopyTimer = window.setTimeout(() => {
                        this.photoCopied = false;
                    }, 2200);
                } else {
                    dispatchToast('Gagal menyalin tautan foto. Silakan salin URL dari bilah alamat browser.', 'error');
                }
            },
        };
    });
}

document.addEventListener('alpine:init', registerPublicGalleryComponents, { once: true });
if (window.Alpine && window.__editorialAlpineStarted) {
    registerPublicGalleryComponents();
}
window.__editorialPageScriptExecuted = true;
window.dispatchEvent(new CustomEvent('editorial:components-registered'));
