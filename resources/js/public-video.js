import { registerVideoPlayer } from './modules/public-video-player';

document.addEventListener('alpine:init', registerVideoPlayer, { once: true });
if (window.Alpine && window.__editorialAlpineStarted) {
    registerVideoPlayer();
}
