import { registerInstagramShowcase } from './modules/public-instagram-showcase';

document.addEventListener('alpine:init', registerInstagramShowcase, { once: true });
if (window.Alpine && window.__editorialAlpineStarted) {
    registerInstagramShowcase();
}
