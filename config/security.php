<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | HTTP Security Headers & Content Security Policy (PRD Bagian 9)
    |--------------------------------------------------------------------------
    | Menetapkan header perlindungan dasar di seluruh respons web sambil tetap
    | kompatibel penuh dengan Alpine.js, Chart.js, Google Fonts, Facade Video
    | Player (YouTube/Vimeo), dan Modal Embed Instagram (FR-08).
    */
    'headers_enabled' => (bool) env('SECURITY_HEADERS_ENABLED', true),

    'hsts' => [
        'enabled' => (bool) env('SECURITY_HSTS_ENABLED', true),
        'max_age' => (int) env('SECURITY_HSTS_MAX_AGE', 31536000),
        'include_subdomains' => true,
    ],

    'csp' => [
        'enabled' => (bool) env('SECURITY_CSP_ENABLED', true),
        'script_src' => [
            'https://www.instagram.com',
        ],
        'style_src' => [
            "'self'",
            "'unsafe-inline'",
            'https://fonts.googleapis.com',
        ],
        'font_src' => [
            "'self'",
            'data:',
            'https://fonts.gstatic.com',
        ],
        'img_src' => [
            "'self'",
            'data:',
            'blob:',
            'https://i.ytimg.com',
            'https://i.vimeocdn.com',
        ],
        'frame_src' => [
            "'self'",
            'https://www.youtube-nocookie.com',
            'https://www.youtube.com',
            'https://player.vimeo.com',
            'https://www.instagram.com',
        ],
        'connect_src' => [
            "'self'",
        ],
        'media_src' => [
            "'self'",
        ],
        'worker_src' => [
            "'self'",
            'blob:',
        ],
    ],
];
