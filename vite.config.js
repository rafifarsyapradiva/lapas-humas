import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/css/admin.css',
                'resources/css/public.css',
                'resources/js/app.js',
                'resources/js/admin.js',
                'resources/js/public.js',
                'resources/js/public-home.js',
                'resources/js/public-landing.js',
                'resources/js/public-gallery.js',
                'resources/js/public-instagram.js',
                'resources/js/public-video.js',
                'resources/js/admin-charts.js',
                'resources/js/admin-album-photos.js',
                'resources/js/admin-media-forms.js',
            ],
            refresh: true,
        }),
        tailwindcss(),
    ],
});
