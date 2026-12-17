# Task 09 — SEO & Open Graph, Hardening Keamanan, Optimasi & Fitur Fase 2

> **Tahap:** 9 dari 10 (Polish, Security, SEO & Phase 2 Enhancements)
> **Prasyarat:** Task 01–08 selesai (seluruh fitur MVP P0 & P1 inti sudah berjalan).
> **Acuan Utama:** `documentation/PRD-lapas-humas.md` (FR-06, FR-08, Bagian 2, 9, 10 Fase 2).
> **Skill Wajib:** Baca dan terapkan `.agents/skills/senior-backend-dev/SKILL.md` (security hardening, least privilege, cache invalidation, query profiling, rate limiting), `.agents/skills/senior-frontend/SKILL.md` (audit bundle & dependensi via `scripts/bundle_analyzer.py`, verifikasi ukuran output `npm run build`, dan optimasi Core Web Vitals / LCP < 2,5s), dan `.agents/skills/design-taste-frontend/SKILL.md` (modal embed Instagram & halaman error 404/500 editorial yang konsisten).

---

## Prompt Siap Pakai

```markdown
Kamu adalah Senior Security, Performance & Full-Stack Laravel Engineer. Sebelum memulai:
1. Baca `.agents/skills/senior-backend-dev/SKILL.md`, `.agents/skills/senior-frontend/SKILL.md`, dan `.agents/skills/design-taste-frontend/SKILL.md`.
2. Baca `documentation/PRD-lapas-humas.md` khususnya **FR-06 (SEO & Open Graph)**, **FR-08 (Modal Embed Instagram)**, **Bagian 9 (Kebutuhan Non-Fungsional & Etika Publikasi)**, dan **Bagian 10 (Roadmap Fase 2)**.

### Tujuan Task
Menyempurnakan kualitas produksi website melalui **SEO & Open Graph dinamis**, **hardening keamanan & etika pemasyarakatan**, **optimasi performa muat halaman (LCP < 2,5s)**, serta implementasi fitur peningkatan **Fase 2** (modal embed Instagram, watermark teks opsional, dan analitik kunjungan album pada dashboard Chart.js).

### Ruang Lingkup & Langkah Kerja
1. **SEO, Open Graph & Pratinjau WhatsApp (`FR-06`)**
   - Lengkapi meta tag dinamis pada `layouts/public.blade.php` dan setiap halaman publik:
     - **Beranda (`/`):** `title`, `meta description`, `canonical`, `og:type="website"`, `og:title`, `og:description`, `og:image` (URL absolut dari `site_settings`), `twitter:card="summary_large_image"`.
     - **Arsip Galeri (`/galeri`):** Meta title & description dinamis (menyesuaikan kategori yang difilter jika ada).
     - **Detail Album (`/galeri/{slug}`):** `og:title` = judul album + nama situs, `og:description` = ringkasan deskripsi acara (maks ~155 karakter, strip HTML), `og:image` = URL absolut foto sampul album, `og:type="article"`.
   - Sediakan halaman error publik yang rapi dan selaras tema editorial (`resources/views/errors/404.blade.php` & `500.blade.php`).
   - Buat endpoint ringan `GET /sitemap.xml` (menghasilkan XML sitemap dinamis untuk `/`, `/galeri`, dan seluruh `/galeri/{slug}` yang `published`) serta pastikan `public/robots.txt` mengizinkan crawl halaman publik dan melarang `/admin`.

2. **Fitur Peningkatan Fase 2 (`FR-08` & Roadmap Fase 2)**
   - **Modal Pratinjau Embed Instagram (`FR-08`):**
     - Pada kartu Highlight Instagram di landing page, sediakan opsi klik untuk membuka **Modal Pratinjau** (Alpine.js) yang menampilkan foto pratinjau lengkap, caption penuh, tanggal, opsi pemuatan embed Instagram (`blockquote.instagram-media` / iframe embed jika didukung), serta **tombol fallback jelas "Buka Langsung di Instagram"** jika browser pengguna memblokir embed pihak ketiga.
   - **Watermark Teks Opsional di `ImageService` (Bagian 9 & Fase 2):**
     - Hubungkan pengaturan `watermark_enabled` dan `watermark_text` dari `site_settings` ke `ImageService`.
     - Jika aktif, saat admin mengunggah foto baru, sistem otomatis menambahkan watermark teks tipis semi-transparan di sudut bawah foto versi `large` (lightbox) tanpa mengganggu estetika visual.
   - **Analitik Kunjungan Album & Tracking Klik Menuju Instagram + Chart.js Dashboard (PRD Fase 2):**
     - **Kunjungan Album (`views_count`):** Implementasikan pencatatan kunjungan pada halaman detail album (`/galeri/{slug}`) dengan deduplikasi ringan berbasis session (agar refresh berulang oleh pengunjung yang sama tidak menggembungkan angka secara tidak wajar).
     - **Tracking Klik Menuju Instagram (`clicks_count`):**
       - Sediakan endpoint redirect/tracking aman yang hanya meneruskan ke URL Instagram valid yang tersimpan di database (bukan open redirect!):
         - `GET /go/instagram/{highlight}` -> memverifikasi highlight `published()`, menambah `clicks_count` (dengan rate limit / deduplikasi ringan), lalu redirect `302` ke `$highlight->post_url`.
         - `GET /go/instagram-profile` -> menambah counter `instagram_profile_clicks` di `site_settings` (atau tabel metrik ringan), lalu redirect `302` ke URL profil `@lapasperempuansemarang` dari `site_settings`.
       - Arahkan tombol *"Lihat di Instagram"* dan *"Ikuti / Buka Profil Instagram"* di halaman publik melalui endpoint tracking tersebut (`target="_blank" rel="noopener noreferrer"`).
     - **Visualisasi di Dashboard Admin (`/admin/dashboard`):** Tambahkan kartu total klik menuju Instagram, widget **"Album Paling Banyak Dilihat"**, serta grafik **Chart.js** perbandingan interaksi (album terpopuler & klik menuju Instagram).

3. **Audit & Hardening Keamanan + Etika Publikasi (Bagian 9)**
   - **HTTP Security Headers Middleware:** Tambahkan middleware keamanan dasar (`X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `Referrer-Policy: strict-origin-when-cross-origin`, serta pengaturan `Content-Security-Policy` yang kompatibel dengan Alpine.js, Chart.js, YouTube/Vimeo embed, dan Instagram embed).
   - **Verifikasi Upload & EXIF:** Pastikan validasi ekstensi & MIME real (`mimes:jpg,jpeg,png,webp`, `image`, `max:10240`) diterapkan di seluruh endpoint upload, dan verifikasi ulang bahwa file WebP hasil simpan bersih dari metadata EXIF/GPS.
   - **Verifikasi Sanitasi Output & Embed:** Pastikan tidak ada `{!! !!}` yang menampilkan input mentah tanpa sanitasi, dan semua URL video tetap lewat whitelist `VideoEmbedService`.
   - **Optimasi Performa Query & Audit Bundle (`senior-frontend`):**
     - Audit semua halaman publik untuk memastikan **0 N+1 query**.
     - Pastikan `site_settings` dan statistik ringkas ter-cache dengan baik (dan otomatis di-invalidate ketika admin menambah/mengubah/menghapus album, foto, video, atau settings).
     - Jalankan audit dependensi frontend menggunakan `.agents/skills/senior-frontend/scripts/bundle_analyzer.py . --verbose` (jika Python tersedia) dan periksa ukuran real aset hasil `npm run build` di `public/build/` untuk memastikan tidak ada library berat yang terbawa ke bundle halaman publik (Chart.js tetap terisolasi hanya di bundle admin).

### Batasan & Standar Kualitas
- Jangan merusak fungsionalitas Alpine.js, Chart.js, atau Facade Video Player saat menerapkan HTTP Security Headers / CSP.
- Semua URL `og:image` harus berupa URL absolut (`https://...` / `asset(...)`) agar terbaca oleh scraper WhatsApp & media sosial.

### Kriteria Selesai (Definition of Done)
- [ ] Meta tag SEO & Open Graph dinamis terpasang sempurna di `/`, `/galeri`, dan `/galeri/{slug}` (terverifikasi pada source HTML).
- [ ] `/sitemap.xml` menghasilkan daftar URL publik terpublikasi dan `robots.txt` mengecualikan `/admin`.
- [ ] Modal pratinjau Highlight Instagram bekerja dengan fallback tautan langsung ke Instagram.
- [ ] Watermark teks semi-transparan opsional dapat diaktifkan/dinonaktifkan dari `/admin/settings` dan bekerja pada upload baru.
- [ ] Counter `views_count` album dan **tracking klik menuju Instagram** (`/go/instagram/{highlight}` & `/go/instagram-profile`, aman dari open-redirect) tercatat akurat dan tampil di Dashboard Admin **Chart.js**.
- [ ] Middleware security headers aktif, audit bundle `senior-frontend` & output `npm run build` bersih dari dependensi berat di halaman publik, dan tidak ada error console pada seluruh halaman publik maupun admin.
```
