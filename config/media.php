<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Batas Unggahan Foto & Prasyarat Server PHP
    |--------------------------------------------------------------------------
    | Sesuai PRD Bagian 7 & 9, setiap unggahan foto dibatasi maksimal 10 MB
    | (10240 KB) sebelum dikonversi ke format WebP dan dibersihkan metadata
    | EXIF-nya untuk menjaga privasi dan performa muat halaman.
    |
    | Prasyarat minimum konfigurasi php.ini (lokal XAMPP / shared hosting):
    | - upload_max_filesize >= 10M (disarankan 20M)
    | - post_max_size       >= 64M (untuk multi-upload beberapa foto sekaligus)
    | - max_file_uploads    >= 30  (mendukung target 15-30 foto per sesi upload)
    | - memory_limit        >= 256M
    | - Ekstensi aktif      : gd (dukungan WebP & FreeType) atau imagick, fileinfo
    */
    'driver' => env('MEDIA_IMAGE_DRIVER', 'gd'),
    'disk' => env('MEDIA_DISK', 'public'),
    'max_upload_kb' => (int) env('MEDIA_MAX_UPLOAD_KB', 10240),

    'allowed_mimes' => ['jpg', 'jpeg', 'png', 'webp', 'heic', 'heif'],
    'allowed_mime_types' => [
        'image/jpeg',
        'image/png',
        'image/webp',
        'image/heic',
        'image/heif',
        'image/heic-sequence',
        'image/heif-sequence',
    ],

    // Konfigurasi unggahan file video lokal opsional (HTML5 <video> untuk Reels/karya mandiri)
    'video' => [
        'max_upload_kb' => (int) env('MEDIA_VIDEO_MAX_UPLOAD_KB', 30720), // 30 MB
        'allowed_mimes' => ['mp4', 'webm'],
        'allowed_mime_types' => ['video/mp4', 'video/webm'],
    ],

    'sizes' => [
        // Thumbnail Grid (PRD Bagian 7: 600-800 px, target ~40-120 KB WebP)
        'thumb' => [
            'max_width' => (int) env('MEDIA_THUMB_MAX_WIDTH', 720),
            'quality' => (int) env('MEDIA_THUMB_QUALITY', 80),
        ],
        // Tampilan Lightbox (PRD Bagian 7: 1400-1600 px, target ~150-350 KB WebP)
        'large' => [
            'max_width' => (int) env('MEDIA_LARGE_MAX_WIDTH', 1500),
            'quality' => (int) env('MEDIA_WEBP_QUALITY', 82),
        ],
    ],

    // Konfigurasi Watermark Teks Opsional Fase 2 (hanya diterapkan pada versi large/lightbox)
    'watermark' => [
        'font_path' => env('MEDIA_WATERMARK_FONT_PATH', resource_path('fonts/watermark-sans.ttf')),
        'text_color' => env('MEDIA_WATERMARK_TEXT_COLOR', 'rgba(255, 255, 255, 0.50)'),
        'shadow_color' => env('MEDIA_WATERMARK_SHADOW_COLOR', 'rgba(10, 25, 43, 0.35)'),
        'min_width' => (int) env('MEDIA_WATERMARK_MIN_WIDTH', 240),
    ],
];
