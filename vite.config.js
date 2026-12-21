import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/css/admin.css',
                'resources/js/app.js',
                'resources/js/admin.js',
                'resources/js/public-landing.js',
                'resources/js/public-gallery.js',
                'resources/js/admin-charts.js',
                'resources/js/admin-album-photos.js',
                'resources/js/admin-media-forms.js',
            ],
            refresh: true,
        }),
        tailwindcss(),
    ],
});
