import { registerInstagramShowcase } from './modules/public-instagram-showcase';

document.addEventListener('alpine:init', registerInstagramShowcase, { once: true });
if (window.Alpine && window.__editorialAlpineStarted) {
    registerInstagramShowcase();
}
window.__editorialPageScriptExecuted = true;
window.dispatchEvent(new CustomEvent('editorial:components-registered'));
