# Portal Dokumentasi & Humas — Lapas Perempuan Semarang

Aplikasi web dinamis berbasis **Laravel 12** untuk publikasi arsip foto kegiatan, sorotan Instagram terkurasi, karya video, dan profil kelembagaan **Lapas Perempuan Kelas IIA Semarang**. Seluruh konten publik dikelola melalui panel Admin CMS dengan lapisan verifikasi izin publikasi (*clearance guardrail*) agar konten berstatus *draft* atau belum berizin tidak pernah tampil ke publik.

> Spesifikasi lengkap produk tersedia di [documentation/PRD-lapas-humas.md](documentation/PRD-lapas-humas.md).

---

## Fitur Utama

### Portal Publik (Multi-Page)
- **Beranda (`/`)**: 8 section editorial dinamis — Hero slideshow otomatis dengan efek *liquid glass*, pita statistik otomatis ter-cache (`Dokumentasi`, `Berita`, `Video`), etalase Album Foto dengan filter kategori & **pagination AJAX** (`GET /beranda/albums?kategori=&page=`), ringkasan Highlight Instagram, etalase Video Karya (*Facade Player* tanpa `<iframe>` di HTML awal), dan ringkasan Tentang Website.
- **Arsip Galeri Foto (`/galeri` & `/galeri/{slug}`)**: pencarian aman (`ESCAPE '!'`), filter kategori, urutan (`terbaru`/`terlama`), pagination editorial, detail album lengkap, Lightbox interaktif aksesibel, dan pencatatan `views_count` unik per sesi.
- **Highlight Instagram (`/instagram`)**: filter tipe unggahan (`Post`, `Carousel`, `Reels`), pencarian caption, urutan kurasi/terbaru/terlama, modal pratinjau lokal WebP dengan *lazy embed* Instagram resmi, serta pelacakan klik aman (`/go/instagram/{highlight}` & `/go/instagram-profile`).
- **Galeri Video Karya (`/video`)**: panggung **Video Unggulan** (halaman 1 tanpa filter), filter kategori video, pencarian judul/sinopsis/peran kreator, dukungan embed ter-whitelist (**YouTube**, **Vimeo**, **Instagram**) serta pemutaran file **MP4/WebM** lokal.
- **Tentang Portal (`/tentang`)**: narasi kelembagaan, catatan etika publikasi, kredit pengelola, statistik otomatis, dan kanal resmi.
- **SEO & Keamanan**: meta tag & Open Graph dinamis, `sitemap.xml` otomatis ter-cache (ter-invalidate saat mutasi), `SecurityHeaders` dengan CSP berbasis nonce, serta halaman error editorial `404` dan `500`.

### Panel Admin CMS (`/admin`)
- **Autentikasi & Akun**: login aman dengan *rate limiting* (`throttle:25,1`), tanpa registrasi publik, manajemen profil & ganti password di `/admin/profile`, serta pemulihan darurat via CLI `php artisan admin:reset-password`.
- **Dashboard (`/admin/dashboard`)**: ringkasan metrik konten & interaksi (di-cache otomatis dengan invalidasi saat mutasi), grafik **Chart.js** lazy-loaded bertahap (distribusi kategori, tren publikasi 12 bulan, perbandingan interaksi), daftar **Top 5** album terpopuler, **5** album terbaru, dan **6** item perlu perhatian (*Draft* / belum izin tayang).
- **CRUD Kategori (`/admin/categories`)**: pengurutan `sort_order`, slug otomatis unik, proteksi penghapusan bila masih dipakai album, pencarian, dan pagination.
- **CRUD Album & Manajemen Foto (`/admin/albums`)**: multi-upload foto, konversi **WebP** lokal (ukuran `thumb` & `large`) + pembersihan metadata EXIF, dukungan input **HEIC/HEIF** (`heic-to` di browser + validasi server), *drag-and-drop reorder*, hapus massal, pemilihan sampul, dan watermark teks opsional.
- **CRUD Highlight Instagram (`/admin/instagram`)**: validasi URL domain resmi Instagram, thumbnail WebP lokal, checklist izin publikasi, dan urutan tampil.
- **CRUD Galeri Video (`/admin/videos`)**: validasi *whitelist* YouTube/Vimeo/Instagram, unggahan file video lokal opsional (`mp4`/`webm`, maks. 30 MB), thumbnail kustom WebP multi-rasio, dan penanda tunggal **Video Unggulan**.
- **Pengaturan Situs (`/admin/settings`)**: editor 5 tab terpadu untuk identitas situs, logo dinamis, Hero/kolase, teks section, Tentang/etika publikasi, SEO/OG, watermark, dan reset teks ke default.

---

## Teknologi

| Lapisan | Stack |
| --- | --- |
| **Backend** | PHP `^8.2`, Laravel `^12.0`, Intervention Image `^3.11` |
| **Frontend** | Blade, Tailwind CSS `^4.0`, Alpine.js `^3.17`, GSAP `^3.15`, Chart.js `^4.6`, `heic-to` |
| **Build Tool** | Vite `^6.0`, `laravel-vite-plugin` |
| **Testing** | PHPUnit `^11.5` |

---

## Konteks & Ambang Batas Pagination

Komponen global [resources/views/components/editorial-pagination.blade.php](resources/views/components/editorial-pagination.blade.php) didaftarkan sebagai `Paginator::defaultView(...)` di `AppServiceProvider`, sehingga seluruh navigasi pagination menggunakan **Bahasa Indonesia**, responsif (ringkas di mobile `< 640px`, bernomor lengkap di desktop `>= 640px`), dan memiliki *recovery state* aman bila `?page` melebihi `lastPage`.

| Area | URL | Default / Hal. | Opsi `per_page` | Minimal Data Muncul |
| --- | --- | :---: | :---: | :---: |
| **Admin** | `/admin/categories` | `9` | `[9, 18, 36]` | **10** kategori |
| **Admin** | `/admin/albums` | `9` | `[9, 18, 36]` | **10** album |
| **Admin** | `/admin/instagram` | `9` | `[9, 18, 36]` | **10** highlight |
| **Admin** | `/admin/videos` | `9` | `[9, 18, 36]` | **10** video |
| **Publik** | `/` (`#foto-acara`) | `9` (AJAX) | — | **10** album publik |
| **Publik** | `/galeri` | `9` | — | **10** album publik |
| **Publik** | `/instagram` | `9` | — | **10** unggahan publik |
| **Publik** | `/video` *(tanpa filter)* | `8` (+1 unggulan) | — | **10** video publik |

> Catatan: `#instagram` (maks. 6) dan `#video` (maks. 4) di Beranda `/` sengaja berupa ringkasan yang menautkan ke halaman arsip penuh (`/instagram` dan `/video`). Halaman `/admin/dashboard`, `/admin/settings`, `/admin/profile`, `/tentang`, dan daftar foto di `/admin/albums/{album}/edit` (*drag-and-drop reorder*) sengaja tidak dipaginasi.

---

## Optimasi Performa Panel Admin

Panel Admin diisolasi penuh dari aset halaman publik agar responsif tanpa lag di desktop maupun mobile:

- **Bundle CSS & JS Terisolasi**: [resources/css/admin.css](resources/css/admin.css) (`95.6 kB` raw / `16.4 kB` gzip / `13.2 kB` brotli) dan [resources/js/admin.js](resources/js/admin.js) (`4.95 kB` entry) dimuat khusus halaman admin tanpa membawa aset publik maupun `@tailwindcss/typography`.
- **Pemuatan Skrip Kondisional**:
  - `admin-charts.js` + dynamic import [admin-charts-runtime.js](resources/js/admin-charts-runtime.js) (dimuat via `IntersectionObserver` + `requestIdleCallback` bertahap) hanya di `/admin/dashboard`.
  - `admin-album-photos.js` hanya di `/admin/albums/{album}/edit`.
  - `admin-media-forms.js` hanya di form Instagram, Video, dan Settings (`heic-to` dimuat dinamis hanya saat file HEIC dipilih).
- **Font, Logo & Media Ringan**: Google Fonts `Plus Jakarta Sans` (`400;500;600;700`) non-blocking dengan metric-matched fallback font; logo & favicon admin dikompresi menjadi [logo-lapas-perempuan-admin.webp](public/images/logo-lapas-perempuan-admin.webp) (`4.4 kB`) dan [favicon-admin.png](public/images/favicon-admin.png) (`4.5 kB`). Seluruh thumbnail memiliki `width`, `height`, `loading="lazy"`, dan `decoding="async"`; grid view non-aktif pada Instagram/Video di-render malas (`<template x-if>`).
- **Efisiensi Main Thread & GPU**: background ambient dipusatkan pada satu layer GPU-composited (tanpa `background-attachment: fixed`), intensitas `backdrop-filter` diperingan di mobile (`< 1024px`), progress bar memakai `transform: scaleX(...)`, state preview form disatukan tanpa event `window` per keystroke, dan section bawah memakai `content-visibility: auto`.
- **Backend, Query, Caching & Index**: `select()` kolom eksplisit di seluruh list admin, cache `AdminDashboardService` + `Category::cachedOptions()` + `Video::cachedCategoryLabels()` dengan invalidasi otomatis lintas admin & publik (`PublicCacheService`, `PublicLandingService::clearStatsCache()`, `SitemapController::clearCache()`), reorder foto *batched* 1 SQL `UPDATE ... CASE`, `SiteSettingService::setMany()` ter-batch, serta migrasi index komposit `2026_12_21_000001_add_admin_performance_indexes.php`.
- **Kompresi & Cache HTTP**: [public/.htaccess](public/.htaccess) mengonfigurasi `mod_brotli`, `mod_deflate`, `mod_expires`, `Vary: Accept-Encoding`, serta `Cache-Control: public, max-age=31536000, immutable` untuk aset Vite.

---

## Prasyarat Server & Media

Sesuai [config/media.php](config/media.php):
- **Ekstensi PHP:** `gd` (dukungan WebP & FreeType) atau `imagick`, serta `fileinfo`.
- **Rekomendasi `php.ini`:**
  - `upload_max_filesize >= 10M` (disarankan `20M`)
  - `post_max_size >= 64M`
  - `max_file_uploads >= 30`
  - `memory_limit >= 256M`
- **Format foto didukung:** `jpg`, `jpeg`, `png`, `webp`, `heic`, `heif` (maks. `10 MB` / `10240 KB` per file; otomatis dikonversi ke WebP dan EXIF dibersihkan).
- **Format video lokal opsional:** `mp4`, `webm` (maks. `30 MB` / `30720 KB` per file).

---

## Instalasi & Menjalankan Lokal

```bash
# 1. Pasang dependensi PHP & Node.js
composer install
npm install

# 2. Konfigurasi environment
cp .env.example .env
php artisan key:generate

# 3. Buat symlink storage publik
php artisan storage:link

# 4. Migrasi & seed data fondasi awal (admin, 4 kategori default, site settings)
php artisan migrate --seed

# 5. (Opsional — khusus lokal/pratinjau) Simulasi 15 data dummy per modul
php artisan db:seed --class=DemoContentSeeder

# 6. Build aset frontend
npm run build
```

Untuk pengembangan lokal sekaligus (server Laravel, queue listener, logs, dan Vite dev server):

```bash
composer run dev
```

Atau jalankan terpisah:

```bash
php artisan serve
npm run dev
```

### Akun Admin Awal & Reset Password
`AdminUserSeeder` membuat 1 akun admin secara idempoten dengan membaca variabel `.env` berikut (fallback default berada di `database/seeders/AdminUserSeeder.php`):
- `ADMIN_SEED_NAME`
- `ADMIN_SEED_EMAIL` (default lokal: `admin@lapas-humas.local`)
- `ADMIN_SEED_PASSWORD` (default lokal: lihat `AdminUserSeeder::DEFAULT_PASSWORD`, **wajib diganti di produksi**)

Pemulihan kata sandi admin tanpa SMTP melalui CLI:

```bash
php artisan admin:reset-password admin@lapas-humas.local
```

### Kategori Default
`CategorySeeder` mengisi 4 kategori awal secara idempoten: `Kerohanian`, `Kegiatan Kerja`, `Kesehatan`, dan `Pelantikan`.

---

## Pengujian

```bash
# Jalankan seluruh test suite
php artisan test

# Jalankan test optimasi performa admin
php artisan test tests/Feature/AdminPerformanceOptimizationTest.php

# Jalankan test pagination saja
php artisan test --filter=PaginationContextTest
```

---

## Checklist Deploy Produksi

Untuk menjaga TTFB cepat, kompresi aktif, dan skor Lighthouse Desktop/Mobile **> 90**:

1. **Konfigurasi PHP**: aktifkan **OPcache** (`opcache.enable=1`) dan nonaktifkan **Xdebug**.
2. **Konfigurasi Apache / Web Server**: aktifkan `mod_brotli` (atau `mod_deflate`), `mod_expires`, dan `mod_headers` agar aturan pada [public/.htaccess](public/.htaccess) berjalan.
3. **Migrasi, Build & Cache Laravel** (jalankan di server produksi, bukan di lokal pengembangan):

```bash
composer install --no-dev --optimize-autoloader
php artisan migrate --force
npm ci && npm run build
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

> Jangan menjalankan `config:cache` di lingkungan lokal bila masih sering mengubah `.env` atau menjalankan `php artisan test`.

---

## Struktur Direktori Penting

```text
app/
├── Console/Commands/ResetAdminPassword.php   # Pemulihan password admin via CLI
├── Http/Controllers/Admin/                   # CMS Admin + trait ResolvesPerPage
├── Http/Controllers/Public/                  # Home, Gallery, Instagram, Video, About, Sitemap
├── Http/Middleware/SecurityHeaders.php       # Security headers & CSP nonce
├── Models/                                   # Album, Category, Photo, InstagramHighlight, Video, SiteSetting, User
└── Services/                                 # Logika bisnis, image/video pipeline, caching & SEO
config/media.php                              # Konfigurasi batas unggahan, ukuran WebP, watermark
database/seeders/                             # AdminUser, Category, SiteSetting, DemoContentSeeder (15 data/modul)
resources/css/                                # app.css, admin.css (terisolasi)
resources/js/                                 # Bundle terpisah: admin, admin-charts(-runtime), admin-album-photos, admin-media-forms, public-*
resources/views/
├── admin/                                    # Halaman CRUD CMS & dashboard
├── components/editorial-pagination.blade.php # Komponen pagination editorial Bahasa Indonesia
└── public/                                   # Beranda, galeri, detail album, instagram, video, tentang
tests/Feature/                                # Pengujian menyeluruh publik, admin, SEO, keamanan, pagination
```

---

## Lisensi

Proyek ini dibangun di atas framework Laravel yang berlisensi [MIT](https://opensource.org/licenses/MIT).
