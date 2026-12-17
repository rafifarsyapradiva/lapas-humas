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
 * Sticky Public Navigation mobile drawer & in-page anchor active state controller.
 */
const PUBLIC_HOME_ANCHORS = new Set(['#beranda', '#foto-acara', '#instagram', '#video', '#tentang']);

Alpine.data('editorialPublicNav', (isHome = false) => ({
    mobileMenuOpen: false,
    isHome: Boolean(isHome),
    activeSection: '#beranda',

    init() {
        this.syncHash();

        this.$watch('mobileMenuOpen', (isOpen) => {
            document.documentElement.classList.toggle('overflow-hidden', isOpen && window.innerWidth < 1024);
        });
    },

    syncHash() {
        if (!this.isHome) {
            return;
        }

        const hash = window.location.hash;
        this.activeSection = PUBLIC_HOME_ANCHORS.has(hash) ? hash : '#beranda';
    },

    setActiveSection(href) {
        if (!this.isHome || typeof href !== 'string') {
            return;
        }

        if (PUBLIC_HOME_ANCHORS.has(href)) {
            this.activeSection = href;
        }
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

window.Alpine = Alpine;

function bootEditorialFrontend() {
    initHeroEntrance();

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
