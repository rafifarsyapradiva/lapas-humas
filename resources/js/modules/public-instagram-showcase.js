import { FOCUSABLE_SELECTOR, bindInstagramMeasureListener, parseVideoCaption, setBodyScrollLock } from './public-utils';

function createSafeInstagramIframe(embedSrc, title) {
    if (typeof embedSrc !== 'string' || !embedSrc.startsWith('https://www.instagram.com/')) {
        return null;
    }

    bindInstagramMeasureListener();

    const iframe = document.createElement('iframe');
    iframe.src = embedSrc;
    iframe.title = title || 'Pratinjau Embed Instagram';
    iframe.className = 'block w-full h-full min-h-[340px] sm:min-h-[440px] border-0 bg-white';
    iframe.allow = 'autoplay; clipboard-write; encrypted-media; picture-in-picture; web-share';
    iframe.allowFullscreen = true;
    iframe.referrerPolicy = 'strict-origin-when-cross-origin';
    iframe.loading = 'lazy';
    iframe.setAttribute('allowtransparency', 'true');
    iframe.setAttribute('scrolling', 'yes');
    return iframe;
}

/**
 * Modal Pratinjau & Embed On-Demand Highlight Instagram (FR-08).
 * Menampilkan pratinjau lokal WebP + caption utuh secara instan tanpa <iframe> awal;
 * memuat embed Instagram resmi hanya saat diminta pengguna.
 */
export function registerInstagramShowcase() {
    const Alpine = window.Alpine;
    if (!Alpine || window.__editorialInstagramShowcaseRegistered) {
        return;
    }

    window.__editorialInstagramShowcaseRegistered = true;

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
                    setBodyScrollLock('instagram-modal', isOpen);
                });
            },

            destroy() {
                this.clearEmbed();
                setBodyScrollLock('instagram-modal', false);
            },

            openById(highlightId, triggerEl = null) {
                const item = itemIndex.get(Number(highlightId));
                if (!item) {
                    return;
                }

                window.dispatchEvent(new CustomEvent('editorial-mobile-nav-close'));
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
                setBodyScrollLock('instagram-modal', true);
                this.modalOpen = true;

                this.$nextTick(() => {
                    if (this.$refs.closeInstagramModal instanceof HTMLElement) {
                        this.$refs.closeInstagramModal.focus({ preventScroll: true });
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
                    setBodyScrollLock('instagram-modal', false);
                    return;
                }

                this.clearEmbed();
                this.modalOpen = false;
                setBodyScrollLock('instagram-modal', false);
                this.mode = 'preview';
                this.embedLoading = false;
                this.embedFailed = false;
                this.activeItem = null;

                this.$nextTick(() => {
                    if (this.previousFocus && document.contains(this.previousFocus)) {
                        this.previousFocus.focus({ preventScroll: true });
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
}
