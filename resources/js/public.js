import Alpine from 'alpinejs';
import { initAsyncFilters } from './modules/public-async-filter';

/**
 * Sticky Public Navigation full-screen Manus-style circle reveal & zero-reflow scroll progress controller.
 */
Alpine.data('editorialPublicNav', () => ({
    mobileMenuOpen: false,
    isClosing: false,
    scrolled: false,
    scrollProgress: 0,
    _scrollTicking: false,
    _maxScroll: 0,
    _lastTriggerEl: null,
    _closeTimer: null,

    init() {
        this.$watch('mobileMenuOpen', (isOpen) => {
            if (isOpen) {
                document.documentElement.classList.add('manus-nav-lock');
            }
        });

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

        window.addEventListener('resize', () => {
            this._maxScroll = 0;
        }, { passive: true });
    },

    updateScrollState() {
        const scrollTop = window.scrollY || document.documentElement.scrollTop || 0;
        this.scrolled = this.scrolled ? scrollTop > 8 : scrollTop > 28;

        if (scrollTop <= 0) {
            this.scrollProgress = 0;
            return;
        }

        if (this._maxScroll <= 0) {
            this._maxScroll = Math.max(0, document.documentElement.scrollHeight - window.innerHeight);
        }

        if (this._maxScroll <= 0) {
            this.scrollProgress = 0;
            return;
        }

        const ratio = scrollTop / this._maxScroll;
        this.scrollProgress = Math.max(0, Math.min(1, ratio));
    },

    updateRevealOrigin(triggerEl = null) {
        const overlay = this.$refs.fullscreenNav || document.getElementById('public-mobile-nav');
        if (!(overlay instanceof HTMLElement)) {
            return;
        }

        const target = triggerEl instanceof HTMLElement
            ? triggerEl
            : (this._lastTriggerEl instanceof HTMLElement ? this._lastTriggerEl : this.$refs.menuToggle);

        const vw = window.innerWidth || document.documentElement.clientWidth || 390;
        const vh = window.innerHeight || document.documentElement.clientHeight || 844;

        let originX = vw - 40;
        let originY = 45;

        if (target instanceof HTMLElement) {
            const rect = target.getBoundingClientRect();
            if (rect.width > 0 && rect.height > 0) {
                originX = rect.left + (rect.width / 2);
                originY = rect.top + (rect.height / 2);
            }
        }

        const maxX = Math.max(originX, vw - originX);
        const maxY = Math.max(originY, vh - originY);
        const maxRadius = Math.ceil(Math.hypot(maxX, maxY)) + 8;

        overlay.style.setProperty('--reveal-x', `${originX.toFixed(1)}px`);
        overlay.style.setProperty('--reveal-y', `${originY.toFixed(1)}px`);
        overlay.style.setProperty('--reveal-r', `${maxRadius}px`);
    },

    toggle(event = null) {
        const triggerEl = event?.currentTarget instanceof HTMLElement
            ? event.currentTarget
            : this.$refs.menuToggle;

        if (this.mobileMenuOpen) {
            this.close(false);
        } else {
            this.open(triggerEl);
        }
    },

    open(triggerEl = null) {
        if (this.mobileMenuOpen) {
            return;
        }

        if (this._closeTimer !== null) {
            window.clearTimeout(this._closeTimer);
            this._closeTimer = null;
        }

        this.isClosing = false;
        this._lastTriggerEl = triggerEl instanceof HTMLElement ? triggerEl : this.$refs.menuToggle;
        this.updateRevealOrigin(this._lastTriggerEl);

        const commitOpen = () => {
            this.mobileMenuOpen = true;
            this.$nextTick(() => {
                window.requestAnimationFrame(() => {
                    this.$refs.overlayCloseBtn?.focus({ preventScroll: true });
                });
            });
        };

        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            commitOpen();
            return;
        }

        window.requestAnimationFrame(commitOpen);
    },

    finishClose() {
        if (this._closeTimer !== null) {
            window.clearTimeout(this._closeTimer);
            this._closeTimer = null;
        }

        this.isClosing = false;
        document.documentElement.classList.remove('manus-nav-lock');
    },

    close(restoreFocus = false) {
        if (!this.mobileMenuOpen) {
            return;
        }

        if (this._closeTimer !== null) {
            window.clearTimeout(this._closeTimer);
            this._closeTimer = null;
        }

        this.updateRevealOrigin(this._lastTriggerEl);
        this.mobileMenuOpen = false;

        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            this.finishClose();
        } else {
            this.isClosing = true;
            this._closeTimer = window.setTimeout(() => {
                this.finishClose();
            }, 640);
        }

        if (restoreFocus) {
            const returnTarget = this._lastTriggerEl instanceof HTMLElement
                ? this._lastTriggerEl
                : this.$refs.menuToggle;

            this.$nextTick(() => {
                returnTarget?.focus({ preventScroll: true });
            });
        }
    },

    handleOverlayTransitionEnd(event) {
        const overlay = this.$refs.fullscreenNav || document.getElementById('public-mobile-nav');
        if (
            event.target === overlay
            && event.propertyName === 'clip-path'
            && !this.mobileMenuOpen
            && this.isClosing
        ) {
            this.finishClose();
        }
    },

    handleResize() {
        if (this.mobileMenuOpen || this.isClosing) {
            this.updateRevealOrigin(this._lastTriggerEl);
        }
    },

    trapFocus(event) {
        if (!this.mobileMenuOpen) {
            return;
        }

        const overlay = this.$refs.fullscreenNav || document.getElementById('public-mobile-nav');
        if (!(overlay instanceof HTMLElement)) {
            return;
        }

        const focusables = Array.from(
            overlay.querySelectorAll('a[href], button:not([disabled]), [tabindex]:not([tabindex="-1"])')
        ).filter((el) => el instanceof HTMLElement && el.offsetParent !== null);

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

/**
 * Accessible flash & runtime toast notification stack.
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
 * One-time animated count-up for statistics ribbon numbers.
 */
Alpine.data('editorialStatCounter', (formattedValue = '') => ({
    display: String(formattedValue ?? ''),
    started: false,

    init() {
        const raw = String(formattedValue ?? '').trim();
        if (raw === '' || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            return;
        }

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

            const duration = 950;
            const startTime = performance.now();

            const step = (now) => {
                const elapsed = now - startTime;
                const progress = Math.min(1, elapsed / duration);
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
 * Blur-In Scroll Reveal via IntersectionObserver with post-transition settlement
 * so Liquid Glass `backdrop-filter` and card hover states stay crisp after reveal.
 */
const REVEAL_SELECTOR = '[data-reveal-item], [data-reveal-line], [data-gsap-header], [data-gsap-curtain], [data-gsap-sheen]';

function settleRevealedElement(el) {
    if (el instanceof HTMLElement && !el.classList.contains('is-reveal-settled')) {
        el.classList.add('is-reveal-settled');
    }
}

function revealElement(el) {
    if (!(el instanceof HTMLElement)) {
        return;
    }

    if (el.hasAttribute('data-gsap-sheen')) {
        el.classList.add('is-swept');
        return;
    }

    if (el.classList.contains('is-revealed')) {
        return;
    }

    el.classList.add('is-revealed');

    if (el.hasAttribute('data-reveal-line')) {
        settleRevealedElement(el);
        return;
    }

    let settled = false;
    let fallbackTimer = null;

    const finalize = () => {
        if (settled) {
            return;
        }
        settled = true;
        if (fallbackTimer !== null) {
            window.clearTimeout(fallbackTimer);
        }
        el.removeEventListener('transitionend', onTransitionEnd);
        settleRevealedElement(el);
    };

    const onTransitionEnd = (event) => {
        if (event.target === el && event.propertyName === 'filter') {
            finalize();
        }
    };

    el.addEventListener('transitionend', onTransitionEnd);
    fallbackTimer = window.setTimeout(finalize, 1450);
}

function initScrollReveals() {
    if (window.__editorialRevealInitialized) {
        return;
    }
    window.__editorialRevealInitialized = true;

    if (!('IntersectionObserver' in window)) {
        const revealAll = (root = document) => {
            const scope = root instanceof Element || root instanceof Document ? root : document;
            scope.querySelectorAll(REVEAL_SELECTOR).forEach((el) => {
                if (el.hasAttribute('data-gsap-sheen')) {
                    el.classList.add('is-swept');
                } else {
                    el.classList.add('is-revealed', 'is-reveal-settled');
                }
            });
        };

        revealAll(document);
        window.addEventListener('editorial:refresh-reveals', (event) => {
            revealAll(event.detail?.root || document);
        });
        return;
    }

    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    revealElement(entry.target);
                    observer.unobserve(entry.target);
                }
            });
        },
        {
            rootMargin: '0px 0px -56px 0px',
            threshold: 0.04,
        }
    );

    const observeTargets = (root = document, forceReobserve = false) => {
        const scope = root instanceof Element || root instanceof Document ? root : document;
        const targets = scope.querySelectorAll(REVEAL_SELECTOR);
        targets.forEach((el) => {
            if (el.classList.contains('is-revealed') || el.classList.contains('is-swept')) {
                return;
            }
            if (forceReobserve) {
                observer.unobserve(el);
            }
            observer.observe(el);
        });
    };

    // Zero synchronous getBoundingClientRect() calls: IntersectionObserver delivers
    // initial in-viewport intersections asynchronously without forcing layout reflow.
    observeTargets(document, false);

    // Ensure elements near the very bottom of the page always reveal when scrolling to page bottom.
    let bottomCheckTicking = false;
    window.addEventListener('scroll', () => {
        if (bottomCheckTicking) {
            return;
        }
        bottomCheckTicking = true;
        window.requestAnimationFrame(() => {
            bottomCheckTicking = false;
            const docEl = document.documentElement;
            if ((window.innerHeight + window.scrollY) >= (docEl.scrollHeight - 64)) {
                document.querySelectorAll(REVEAL_SELECTOR).forEach((el) => {
                    if (!el.classList.contains('is-revealed') && !el.classList.contains('is-swept')) {
                        const rect = el.getBoundingClientRect();
                        if (rect.top < window.innerHeight && rect.bottom > 0) {
                            revealElement(el);
                            observer.unobserve(el);
                        }
                    }
                });
            }
        });
    }, { passive: true });

    window.addEventListener('editorial:refresh-reveals', (event) => {
        observeTargets(event.detail?.root || document, true);
    });
}

/**
 * Deferred Desktop-only Convex Bevel Lens Map for Chromium `backdrop-filter: url(...)`.
 * Runs in idle time (zero TBT impact) and skips touch/mobile devices for 60fps scroll.
 */
function buildLiquidBevelDataUrl({ size = 64, circular = false, bevelX = 0.14, bevelY = 0.28 } = {}) {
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

function scheduleIosLiquidGlassLens() {
    if (
        window.__editorialIosLensInitialized
        || !window.matchMedia('(hover: hover) and (pointer: fine)').matches
        || window.matchMedia('(prefers-reduced-motion: reduce)').matches
    ) {
        return;
    }

    window.__editorialIosLensInitialized = true;

    const run = () => {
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
            const barUrl = buildLiquidBevelDataUrl({ size: 64, circular: false, bevelX: 0.14, bevelY: 0.28 });
            const dropletUrl = buildLiquidBevelDataUrl({ size: 64, circular: true });

            if (barUrl) {
                barMapEl.setAttribute('href', barUrl);
            }
            if (dropletUrl) {
                dropletMapEl.setAttribute('href', dropletUrl);
            }

            document.documentElement.classList.add('supports-svg-backdrop');
        } catch {
            // Fallback gracefully to pure CSS glass
        }
    };

    if (typeof window.requestIdleCallback === 'function') {
        window.requestIdleCallback(run, { timeout: 1800 });
    } else {
        window.setTimeout(run, 900);
    }
}

/**
 * Lightweight fine-pointer specular highlight tracker for `.editorial-card` & `.liquid-glass-panel`.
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
    let pendingClientX = 0;
    let pendingClientY = 0;

    document.addEventListener('pointermove', (event) => {
        const target = event.target instanceof Element
            ? event.target.closest('.editorial-card, .liquid-glass-panel')
            : null;
        if (!(target instanceof HTMLElement)) {
            return;
        }

        pendingTarget = target;
        pendingClientX = event.clientX;
        pendingClientY = event.clientY;

        if (rafId !== null) {
            return;
        }

        rafId = window.requestAnimationFrame(() => {
            if (pendingTarget && pendingTarget.isConnected) {
                const rect = pendingTarget.getBoundingClientRect();
                pendingTarget.style.setProperty('--mx', `${(pendingClientX - rect.left).toFixed(1)}px`);
                pendingTarget.style.setProperty('--my', `${(pendingClientY - rect.top).toFixed(1)}px`);
            }
            rafId = null;
        });
    }, { passive: true });
}

window.Alpine = Alpine;

/**
 * Progressive below-the-fold Alpine hydration: keeps initial TBT near zero by hydrating
 * offscreen interactive sections only as they approach the viewport (or on interaction).
 */
function initLazyAlpineTrees() {
    const targets = Array.from(document.querySelectorAll('[data-lazy-alpine]'));
    if (targets.length === 0) {
        return;
    }

    const cleanups = new Map();

    const hydrate = (el) => {
        if (!el || !el.hasAttribute('data-lazy-alpine')) {
            return;
        }
        el.removeAttribute('data-lazy-alpine');
        el.removeAttribute('x-ignore');
        delete el._x_ignore;
        delete el._x_ignoreSelf;

        const cleanup = cleanups.get(el);
        if (cleanup) {
            cleanup();
            cleanups.delete(el);
        }

        if (window.Alpine && typeof window.Alpine.initTree === 'function') {
            window.Alpine.initTree(el);
        }
    };

    if (!('IntersectionObserver' in window)) {
        targets.forEach(hydrate);
        return;
    }

    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    const el = entry.target;
                    observer.unobserve(el);
                    window.requestAnimationFrame(() => hydrate(el));
                }
            });
        },
        { rootMargin: '420px 0px', threshold: 0.01 }
    );

    targets.forEach((el) => {
        const onInteract = () => {
            observer.unobserve(el);
            hydrate(el);
        };
        el.addEventListener('pointerdown', onInteract, { once: true, capture: true, passive: true });
        el.addEventListener('focusin', onInteract, { once: true, capture: true, passive: true });
        el.addEventListener('click', onInteract, { once: true, capture: true, passive: true });
        cleanups.set(el, () => {
            el.removeEventListener('pointerdown', onInteract, { capture: true });
            el.removeEventListener('focusin', onInteract, { capture: true });
            el.removeEventListener('click', onInteract, { capture: true });
        });
        observer.observe(el);
    });
}

function bootPublicFrontend() {
    if (!window.__editorialAlpineStarted) {
        window.__editorialAlpineStarted = true;
        Alpine.start();
    }

    initLazyAlpineTrees();
    initAsyncFilters();

    window.requestAnimationFrame(() => {
        initScrollReveals();
    });

    if (typeof window.requestIdleCallback === 'function') {
        window.requestIdleCallback(() => {
            initCardSpecularTracking();
            scheduleIosLiquidGlassLens();
        }, { timeout: 1500 });
    } else {
        window.setTimeout(() => {
            initCardSpecularTracking();
            scheduleIosLiquidGlassLens();
        }, 600);
    }
}

if (document.readyState === 'complete') {
    bootPublicFrontend();
} else {
    document.addEventListener('DOMContentLoaded', bootPublicFrontend, { once: true });
    window.addEventListener('load', bootPublicFrontend, { once: true });
}
