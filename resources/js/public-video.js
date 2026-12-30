import { registerVideoPlayer } from './modules/public-video-player';

document.addEventListener('alpine:init', registerVideoPlayer, { once: true });
if (window.Alpine && window.__editorialAlpineStarted) {
    registerVideoPlayer();
}
window.__editorialPageScriptExecuted = true;
window.dispatchEvent(new CustomEvent('editorial:components-registered'));
