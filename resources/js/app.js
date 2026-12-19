import Alpine from 'alpinejs';

const FOCUSABLE_SELECTOR = [
    'a[href]',
    'button:not([disabled])',
    'input:not([disabled]):not([type="hidden"])',
    'select:not([disabled])',
    'textarea:not([disabled])',
    '[tabindex]:not([tabindex="-1"])',
].join(', ');

/**
 * Sticky Public Navigation responsive mobile drawer controller.
 * Status aktif menu (`aria-current="page"`) kini ditentukan deterministik di sisi server per route.
 */
Alpine.data('editorialPublicNav', () => ({
    mobileMenuOpen: false,
    scrolled: false,
    scrollProgress: 0,
    _scrollTicking: false,

    init() {
        this.$watch('mobileMenuOpen', (isOpen) => {
            document.documentElement.classList.toggle('overflow-hidden', isOpen && window.innerWidth < 1024);
        });

        this.updateScrollState();
        window.addEventListener('scroll', () => {
            if (this._scrollTicking) {
                return;
            }
            this._scrollTicking = true;
            window.requestAnimationFrame(() => {
                this.updateScrollState();
                this._scrollTicking = false;
            });
        }, { passive: true });
    },

    updateScrollState() {
        const scrollTop = window.scrollY || document.documentElement.scrollTop || 0;
        // Hysteresis mencegah osilasi saat tinggi header menyusut 80px -> 68px
        this.scrolled = this.scrolled ? scrollTop > 8 : scrollTop > 28;

        const maxScroll = document.documentElement.scrollHeight - window.innerHeight;
        if (maxScroll <= 0) {
            this.scrollProgress = 0;
            return;
        }

        const ratio = scrollTop / maxScroll;
        this.scrollProgress = Math.max(0, Math.min(1, ratio));
    },

    toggle() {
        if (this.mobileMenuOpen) {
            this.close(false);
        } else {
            this.open();
        }
    },

    open() {
        this.mobileMenuOpen = true;
    },

    close(restoreFocus = false) {
        if (!this.mobileMenuOpen) {
            return;
        }

        this.mobileMenuOpen = false;

        if (restoreFocus) {
            this.$nextTick(() => {
                this.$refs.menuToggle?.focus();
            });
        }
    },

    handleResize() {
        if (window.innerWidth >= 1024 && this.mobileMenuOpen) {
            this.close(false);
        }
    },
}));

/**
 * Responsive Admin Dashboard sidebar controller.
 */
Alpine.data('editorialAdminShell', () => ({
    sidebarOpen: false,

    init() {
        this.$watch('sidebarOpen', (isOpen) => {
            document.body.classList.toggle('overflow-hidden', isOpen && window.innerWidth < 1024);
        });
    },

    open() {
        this.sidebarOpen = true;
        this.$nextTick(() => {
            this.$refs.closeSidebarButton?.focus();
        });
    },

    close(restoreFocus = false) {
        if (!this.sidebarOpen) {
            return;
        }

        this.sidebarOpen = false;

        if (restoreFocus) {
            this.$nextTick(() => {
                this.$refs.sidebarToggle?.focus();
            });
        }
    },

    handleResize() {
        if (window.innerWidth >= 1024 && this.sidebarOpen) {
            this.close(false);
        }
    },
}));

/**
 * Accessible flash & runtime toast notification stack.
 * Supports Laravel session flashes and `window.dispatchEvent(new CustomEvent('toast', { detail }))`.
 */
Alpine.data('editorialToastStack', (initialToasts = [], defaultDuration = 5000) => ({
    toasts: [],
    nextId: 1,
    timers: {},

    init() {
        if (Array.isArray(initialToasts)) {
            initialToasts.forEach((item) => {
                if (item && typeof item.message === 'string' && item.message.trim() !== '') {
                    this.add(item);
                }
            });
        }
    },

    add(detail) {
        if (!detail) {
            return;
        }

        const payload = typeof detail === 'string' ? { message: detail } : detail;
        const message = typeof payload.message === 'string' ? payload.message.trim() : '';

        if (message === '') {
            return;
        }

        const allowedTypes = ['success', 'error', 'warning', 'info'];
        const type = allowedTypes.includes(payload.type) ? payload.type : 'info';
        const duration = typeof payload.duration === 'number' ? payload.duration : defaultDuration;

        const toast = {
            id: this.nextId++,
            type,
            title: typeof payload.title === 'string' ? payload.title.trim() : '',
            message,
            duration,
            visible: true,
        };

        this.toasts.push(toast);

        if (this.toasts.length > 5) {
            const oldest = this.toasts.shift();
            if (oldest) {
                this.clearTimer(oldest.id);
            }
        }

        this.scheduleDismiss(toast.id, duration);
    },

    scheduleDismiss(id, duration) {
        this.clearTimer(id);

        if (duration <= 0) {
            return;
        }

        this.timers[id] = window.setTimeout(() => {
            this.dismiss(id);
        }, duration);
    },

    clearTimer(id) {
        if (this.timers[id]) {
            window.clearTimeout(this.timers[id]);
            delete this.timers[id];
        }
    },

    pause(id) {
        this.clearTimer(id);
    },

    resume(id) {
        const toast = this.toasts.find((item) => item.id === id);
        if (toast && toast.duration > 0) {
            this.scheduleDismiss(id, Math.min(toast.duration, 2500));
        }
    },

    dismiss(id) {
        this.clearTimer(id);
        const index = this.toasts.findIndex((item) => item.id === id);
        if (index !== -1) {
            this.toasts.splice(index, 1);
        }
    },
}));

/**
 * Accessible confirmation modal dialog with focus trap, Escape close, and focus restoration.
 */
Alpine.data('editorialConfirmModal', (defaults = {}) => ({
    open: false,
    submitting: false,
    name: defaults.name || 'confirm-modal',
    title: defaults.title || 'Konfirmasi Tindakan',
    message: defaults.message || 'Apakah Anda yakin ingin melanjutkan tindakan ini?',
    action: defaults.action || '',
    method: (defaults.method || 'DELETE').toUpperCase(),
    confirmText: defaults.confirmText || 'Ya, Lanjutkan',
    cancelText: defaults.cancelText || 'Batal',
    variant: defaults.variant || 'danger',
    previousFocus: null,

    init() {
        this.$watch('open', (isOpen) => {
            document.body.classList.toggle('overflow-hidden', isOpen);
        });
    },

    openModal(payload = {}) {
        if (payload.name && payload.name !== this.name) {
            return;
        }

        this.previousFocus = document.activeElement instanceof HTMLElement ? document.activeElement : null;
        this.title = payload.title ?? defaults.title ?? 'Konfirmasi Tindakan';
        this.message = payload.message ?? defaults.message ?? 'Apakah Anda yakin ingin melanjutkan tindakan ini?';
        this.action = payload.action ?? defaults.action ?? '';
        this.method = (payload.method ?? defaults.method ?? 'DELETE').toUpperCase();
        this.confirmText = payload.confirmText ?? defaults.confirmText ?? 'Ya, Lanjutkan';
        this.cancelText = payload.cancelText ?? defaults.cancelText ?? 'Batal';
        this.variant = payload.variant ?? defaults.variant ?? 'danger';
        this.submitting = false;
        this.open = true;

        this.$nextTick(() => {
            if (this.$refs.cancelButton) {
                this.$refs.cancelButton.focus();
            } else {
                const focusables = this.getFocusableElements();
                focusables[0]?.focus();
            }
        });
    },

    closeModal() {
        if (!this.open) {
            return;
        }

        this.open = false;
        this.submitting = false;

        this.$nextTick(() => {
            if (this.previousFocus && document.contains(this.previousFocus)) {
                this.previousFocus.focus();
            }
            this.previousFocus = null;
        });
    },

    getFocusableElements() {
        if (!this.$refs.dialog) {
            return [];
        }

        return Array.from(this.$refs.dialog.querySelectorAll(FOCUSABLE_SELECTOR)).filter(
            (el) => el.offsetParent !== null
        );
    },

    handleKeydown(event) {
        if (!this.open) {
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
}));

function slugifyText(value) {
    return String(value || '')
        .toLowerCase()
        .normalize('NFKD')
        .replace(/[\u0300-\u036f]/g, '')
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-+|-+$/g, '')
        .slice(0, 180);
}

/**
 * Auto-slug helper for Category admin forms.
 * Keeps slug synchronized with name until the user customizes slug manually.
 */
Alpine.data('editorialSlugField', (config = {}) => ({
    source: typeof config.source === 'string' ? config.source : '',
    slug: typeof config.slug === 'string' ? config.slug : '',
    manual: Boolean(config.locked || (typeof config.slug === 'string' && config.slug.trim() !== '')),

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
}));

/**
 * Album metadata form controller (auto-slug + FR-13 public clearance indicator).
 */
Alpine.data('editorialAlbumForm', (config = {}) => ({
    source: typeof config.source === 'string' ? config.source : '',
    slug: typeof config.slug === 'string' ? config.slug : '',
    manual: Boolean(config.locked || (typeof config.slug === 'string' && config.slug.trim() !== '')),
    status: typeof config.status === 'string' ? config.status : 'draft',
    cleared: Boolean(config.cleared),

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
}));

/**
 * One-time animated count-up for statistics ribbon numbers (Alpine.js).
 * Preserves SSR text for SEO / no-JS / reduced motion.
 */
Alpine.data('editorialStatCounter', (formattedValue = '') => ({
    display: String(formattedValue ?? ''),
    started: false,

    init() {
        const raw = String(formattedValue ?? '').trim();
        if (raw === '' || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            return;
        }

        // Parse optional prefix, numeric body, and suffix (e.g. "1.250+", "48", "Rp 10.000")
        const match = raw.match(/^([^\d]*)([\d.,]+)(.*)$/);
        if (!match) {
            return;
        }

        const prefix = match[1] || '';
        const numberPart = match[2];
        const suffix = match[3] || '';
        const usesDotThousands = numberPart.includes('.') && !numberPart.includes(',');
        const usesCommaThousands = numberPart.includes(',') && !numberPart.includes('.');
        const numericString = numberPart.replace(/[.,]/g, '');
        const target = parseInt(numericString, 10);

        if (!Number.isFinite(target) || target <= 0) {
            return;
        }

        const formatValue = (val) => {
            const rounded = Math.round(val);
            let formatted = String(rounded);
            if (usesDotThousands) {
                formatted = formatted.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
            } else if (usesCommaThousands) {
                formatted = formatted.replace(/\B(?=(\d{3})+(?!\d))/g, ',');
            }
            return `${prefix}${formatted}${suffix}`;
        };

        const runCount = () => {
            if (this.started) {
                return;
            }
            this.started = true;

            const duration = 1050;
            const startTime = performance.now();

            const step = (now) => {
                const elapsed = now - startTime;
                const progress = Math.min(1, elapsed / duration);
                // easeOutCubic — calm deceleration, zero bounce
                const eased = 1 - Math.pow(1 - progress, 3);
                this.display = progress < 1 ? formatValue(target * eased) : raw;

                if (progress < 1) {
                    window.requestAnimationFrame(step);
                }
            };

            window.requestAnimationFrame(step);
        };

        if (!('IntersectionObserver' in window)) {
            return;
        }

        const observer = new IntersectionObserver(
            (entries) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        runCount();
                        observer.disconnect();
                    }
                });
            },
            { threshold: 0.3 }
        );

        observer.observe(this.$el);
    },
}));

/**
 * One-time Scroll Reveal via IntersectionObserver (respects reduced motion).
 */
function initScrollReveals() {
    const items = Array.from(document.querySelectorAll('[data-reveal-item]:not([data-gsap-managed]), [data-reveal-line]'));
    if (items.length === 0) {
        return;
    }

    const revealAll = () => {
        items.forEach((el) => el.classList.add('is-revealed'));
    };

    if (
        window.matchMedia('(prefers-reduced-motion: reduce)').matches
        || !('IntersectionObserver' in window)
    ) {
        revealAll();
        return;
    }

    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-revealed');
                    observer.unobserve(entry.target);
                }
            });
        },
        {
            rootMargin: '0px 0px -48px 0px',
            threshold: 0.08,
        }
    );

    items.forEach((el) => {
        const rect = el.getBoundingClientRect();
        if (rect.top < window.innerHeight * 0.92) {
            el.classList.add('is-revealed');
        } else {
            observer.observe(el);
        }
    });
}

/**
 * One-time Hero entrance release after first paint (respects reduced motion).
 */
function initHeroEntrance() {
    const root = document.documentElement;
    if (!root.classList.contains('m-enter')) {
        return;
    }

    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        root.classList.add('m-enter-done');
        return;
    }

    window.requestAnimationFrame(() => {
        window.requestAnimationFrame(() => {
            root.classList.add('m-enter-done');
        });
    });
}

/**
 * Generate a mathematically smooth Snell-style convex bevel displacement map
 * for Chromium `backdrop-filter: url(#ios-liquid-lens)` / `#ios-liquid-droplet`.
 * Keeps the interior crystal clear while refracting background pixels at edges.
 */
function buildLiquidBevelDataUrl({ size = 128, circular = false, bevelX = 0.16, bevelY = 0.26 } = {}) {
    const canvas = document.createElement('canvas');
    canvas.width = size;
    canvas.height = size;
    const ctx = canvas.getContext('2d');
    if (!ctx) {
        return null;
    }

    const imageData = ctx.createImageData(size, size);
    const data = imageData.data;

    for (let y = 0; y < size; y++) {
        const ny = (y / (size - 1)) * 2 - 1;
        for (let x = 0; x < size; x++) {
            const nx = (x / (size - 1)) * 2 - 1;
            let vx = 0;
            let vy = 0;

            if (circular) {
                const r = Math.hypot(nx, ny);
                if (r > 0.0001 && r <= 1) {
                    const curve = Math.pow(r, 2.35);
                    vx = -(nx / r) * curve;
                    vy = -(ny / r) * curve;
                }
            } else {
                const distX = 1 - Math.abs(nx);
                const distY = 1 - Math.abs(ny);

                if (distX < bevelX) {
                    const t = 1 - distX / bevelX;
                    vx = -Math.sign(nx) * Math.pow(t, 2.1);
                }
                if (distY < bevelY) {
                    const t = 1 - distY / bevelY;
                    vy = -Math.sign(ny) * Math.pow(t, 2.1);
                }
            }

            const idx = (y * size + x) * 4;
            data[idx] = Math.max(0, Math.min(255, Math.round(128 + vx * 124)));
            data[idx + 1] = Math.max(0, Math.min(255, Math.round(128 + vy * 124)));
            data[idx + 2] = 128;
            data[idx + 3] = 255;
        }
    }

    ctx.putImageData(imageData, 0, 0);
    return canvas.toDataURL('image/png');
}

function initIosLiquidGlassLens() {
    if (window.__editorialIosLensInitialized) {
        return;
    }
    window.__editorialIosLensInitialized = true;

    const barMapEl = document.getElementById('ios-lens-map-bar');
    const dropletMapEl = document.getElementById('ios-lens-map-droplet');
    if (!barMapEl || !dropletMapEl) {
        return;
    }

    const ua = navigator.userAgent || '';
    const isChromium = Boolean(window.chrome) && !/Firefox|FxiOS/i.test(ua);
    const supportsUrlBackdrop = isChromium
        && typeof CSS !== 'undefined'
        && typeof CSS.supports === 'function'
        && CSS.supports('backdrop-filter', 'url(#ios-liquid-lens)');

    if (!supportsUrlBackdrop) {
        return;
    }

    try {
        const barUrl = buildLiquidBevelDataUrl({ size: 128, circular: false, bevelX: 0.14, bevelY: 0.28 });
        const dropletUrl = buildLiquidBevelDataUrl({ size: 128, circular: true });

        if (barUrl) {
            barMapEl.setAttribute('href', barUrl);
        }
        if (dropletUrl) {
            dropletMapEl.setAttribute('href', dropletUrl);
        }

        document.documentElement.classList.add('supports-svg-backdrop');
    } catch {
        // Fallback gracefully to pure CSS crystal glass
    }
}

/**
 * Lightweight fine-pointer specular highlight tracker for `.editorial-card` & `.liquid-glass-panel`.
 * Updates `--mx` and `--my` CSS custom properties via a single delegated listener.
 */
function initCardSpecularTracking() {
    if (
        window.__editorialCardSpecularBound
        || !window.matchMedia('(hover: hover) and (pointer: fine)').matches
        || window.matchMedia('(prefers-reduced-motion: reduce)').matches
    ) {
        return;
    }

    window.__editorialCardSpecularBound = true;

    let rafId = null;
    let pendingTarget = null;
    let pendingX = 0;
    let pendingY = 0;

    document.addEventListener('pointermove', (event) => {
        const target = event.target instanceof Element
            ? event.target.closest('.editorial-card, .liquid-glass-panel')
            : null;
        if (!(target instanceof HTMLElement)) {
            return;
        }

        const rect = target.getBoundingClientRect();
        pendingTarget = target;
        pendingX = event.clientX - rect.left;
        pendingY = event.clientY - rect.top;

        if (rafId !== null) {
            return;
        }

        rafId = window.requestAnimationFrame(() => {
            if (pendingTarget && pendingTarget.isConnected) {
                pendingTarget.style.setProperty('--mx', `${pendingX.toFixed(1)}px`);
                pendingTarget.style.setProperty('--my', `${pendingY.toFixed(1)}px`);
            }
            rafId = null;
        });
    }, { passive: true });
}

window.Alpine = Alpine;

function bootEditorialFrontend() {
    initIosLiquidGlassLens();
    initHeroEntrance();
    initScrollReveals();
    initCardSpecularTracking();

    if (!window.__editorialAlpineStarted) {
        window.__editorialAlpineStarted = true;
        Alpine.start();
    }
}

if (document.readyState === 'complete') {
    bootEditorialFrontend();
} else {
    // Module scripts execute while readyState is 'interactive' and before DOMContentLoaded,
    // so deferring Alpine.start() ensures page-specific modules (e.g. admin-album-photos.js)
    // can register Alpine.data() hooks via `alpine:init` before Alpine walks the DOM.
    document.addEventListener('DOMContentLoaded', bootEditorialFrontend, { once: true });
    window.addEventListener('load', bootEditorialFrontend, { once: true });
}
