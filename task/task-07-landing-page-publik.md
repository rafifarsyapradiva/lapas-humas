# Task 07 — Halaman Publik Utama (Landing Page 100% Dinamis)

> **Tahap:** 7 dari 10 (Public Frontend — Landing Page)
> **Prasyarat:** Task 01–06 selesai (seluruh data & pengaturan sudah bisa dikelola dari Panel Admin).
> **Acuan Utama:** `documentation/PRD-lapas-humas.md` (Bagian 1, 2, 4, FR-01, FR-02, FR-04, FR-05, Bagian 7).
> **Skill Wajib:** Baca dan terapkan `.agents/skills/design-taste-frontend/SKILL.md` (serta referensi terkait: `layout-v4.md`, `sections.md`, `motion.md`, `copy.md`, `perf.md`), `.agents/skills/senior-frontend/SKILL.md` (server-first Blade SSR, JS hanya di leaf interaktif, semantic HTML & aksesibilitas keyboard, budget performa LCP < 2,5 detik, serta bundle publik bersih tanpa Chart.js), dan `.agents/skills/senior-backend-dev/SKILL.md` (optimasi query `HomeController`, 0 N+1, caching).

---

## Prompt Siap Pakai

```markdown
Kamu adalah Senior Frontend & Laravel Blade Engineer. Sebelum menulis kode:
1. **WAJIB** baca `.agents/skills/design-taste-frontend/SKILL.md` (tasteskill 2.5.1) dan terapkan standar kualitas visualnya untuk situs non-tech/institusional foto-sentris:
   - Hero bersih dan kuat di layar pertama dengan animasi masuk satu kali (`data-enter`).
   - Tepi konten kiri dan kanan sejajar (*equal edges*) di seluruh 8 section; setiap section punya ritme visual yang jelas tanpa elemen dekoratif AI-slop atau efek shader/neon.
   - Hover micro-interactions tenang & presisi: kartu album/IG/video terangkat `2px`, foto zoom halus `1.02–1.03` di dalam frame, tombol step pada hover & press pada klik. Tanpa carousel otomatis bertimer atau animasi memantul.
   - Setiap visual tampil utuh dan rapi pada viewport `1440px`, `1024px`, `768px`, dan `390px`.
2. **WAJIB** baca `.agents/skills/senior-frontend/SKILL.md` (khusus `references/frontend_best_practices.md`): terapkan arsitektur *server-first* (render utama di Blade SSR, batasi Alpine.js hanya pada leaf interaktif seperti filter kategori & Facade Video Player), pastikan semantic HTML & navigasi keyboard berfungsi di setiap section, dan jaga agar bundle publik bebas dependensi berat (Chart.js tidak dimuat di halaman publik) demi target LCP < 2,5 detik.
3. Baca `.agents/skills/senior-backend-dev/SKILL.md` untuk memastikan query `HomeController` optimal (0 N+1 query, caching `site_settings` & statistik).
4. Baca `documentation/PRD-lapas-humas.md` Bagian 4 (Arsitektur Informasi & Urutan Section Landing Page) serta **FR-01, FR-02, FR-04, FR-05**.

### Tujuan Task
Membangun **Landing Page Publik** (`GET /`) yang **100% dinamis dari database MySQL** (Zero Hardcoded Content), cepat dimuat (target LCP < 2,5 detik pada mobile 4G), dan menyajikan seluruh 8 section PRD secara mengalir dan profesional.

### Ruang Lingkup & Langkah Kerja
1. **Controller Publik (`app/Http/Controllers/Public/HomeController.php`)**
   - Ambil seluruh data yang dibutuhkan untuk `GET /` secara efisien (hindari N+1 query dengan `with()` & `withCount()`):
     - `site_settings` dari cache (`SiteSettingService`).
     - **Statistik Dinamis:** Jika mode `auto`, hitung otomatis dari DB (`Album::published()->count()`, total `Photo` milik album terpublikasi, `Video::published()->count()`); jika mode `manual`, baca nilai override dari `site_settings`.
     - **Kategori aktif** (terurut berdasarkan `sort_order`, hanya tampilkan kategori yang relevan atau seluruh kategori aktif beserta jumlah album terpublikasi).
     - **Album Foto Terbaru** (`Album::published()->with('category')->withCount('photos')->latest('event_date')->take(...)`) — hanya konten `status = 'published'` DAN `is_cleared_for_public = true`.
     - **Highlight Instagram** (`InstagramHighlight::published()->ordered()->take(9)` — tampilkan 6 sampai 9 item terkurasi).
     - **Galeri Video:** 1 **Featured Video** (`Video::published()->featured()->first()`, dengan fallback ke video terpublikasi terbaru jika belum ada yang ditandai unggulan) + daftar **Video Lainnya** (`Video::published()->where('id', '!=', $featured?->id)->ordered()`).

2. **Implementasi 8 Section Landing Page (`resources/views/public/home.blade.php`)**
   Ikuti urutan persis sesuai PRD Bagian 4 menggunakan `layouts/public.blade.php`:
   1. **Sticky Navigation Bar** (sudah tersedia dari Task 03, pastikan active link & smooth scroll ke `#beranda`, `#foto-acara`, `#instagram`, `#video`, `#tentang` bekerja halus).
   2. **Hero Section (`#beranda` — `FR-01`)**
      - Visual utama foto dokumentasi unggulan / kolase editorial 2–3 foto dari `site_settings` dengan kontras teks yang tajam & aksesibel (fallback visual elegan jika gambar belum diunggah).
      - Judul ringkas, deskripsi 1–2 kalimat dari `site_settings`.
      - 2 tombol CTA: **Lihat Dokumentasi Foto** (primer, scroll ke `#foto-acara`) dan **Tonton Galeri Video** (sekunder, scroll ke `#video`).
      - Gambar Hero di *above the fold* menggunakan `fetchpriority="high"` dan TIDAK memakai `loading="lazy"` demi LCP cepat.
   3. **Pita Ringkasan Statistik (Dinamis)**
      - Tampilan strip/grid editorial bersih menampilkan 3 angka kunci (Album Acara, Foto Terpublikasi, Karya Video) secara otomatis dari DB/settings.
   4. **Section 1: Dokumentasi Foto Acara (`#foto-acara` — `FR-02`)**
      - Bar filter kategori dinamis (`Semua` + daftar kategori dari DB) dengan interaksi instan & halus menggunakan **Alpine.js** (atau endpoint JSON/partial untuk mendukung filter kategori tanpa reload berat) agar pengalaman di mobile sangat responsif.
      - Grid kartu album menampilkan: foto sampul WebP (`loading="lazy"`), badge kategori, judul acara, tanggal pelaksanaan (format Indonesia, misal *17 Desember 2026*), dan jumlah foto.
      - Klik kartu mengarah ke halaman detail album (`/galeri/{slug}`).
      - Tombol/tautan **Lihat Semua Arsip Foto** mengarah ke `/galeri`.
   5. **Section 2: Highlight Instagram `@lapasperempuansemarang` (`#instagram` — `FR-04`)**
      - Header section menampilkan nama akun (`@lapasperempuansemarang`), deskripsi singkat dari `site_settings`, dan tombol **Buka Profil Instagram**.
      - Grid 6–9 kartu postingan terkurasi dengan rasio seragam (4:5 atau 1:1) menggunakan thumbnail WebP lokal (`loading="lazy"`), badge jenis konten (`Post`, `Carousel`, `Reels`), cuplikan caption 2 baris (`line-clamp-2`), tanggal, dan tautan **Lihat di Instagram** (`target="_blank" rel="noopener noreferrer"`).
   6. **Section 3: Galeri Video Karya (`#video` — `FR-05`)**
      - **Featured Video (Video Unggulan)** berukuran besar di bagian atas lengkap dengan sinopsis singkat, durasi, kategori label, tanggal rilis, dan peran kreator (misal: *Videografer · Editor*).
      - **Facade Video Player (Wajib — FR-05 & Bagian 7):** JANGAN langsung merender `<iframe>` YouTube/Vimeo saat halaman dibuka! Tampilkan thumbnail ringan + tombol Play yang jelas; saat pengunjung mengklik tombol Play, Alpine.js baru menyuntikkan `<iframe>` dengan `autoplay=1` dan atribut keamanan (`allowfullscreen`, `referrerpolicy="strict-origin-when-cross-origin"`).
      - **Filter Jenis Video (opsional/dinamis)** berdasarkan `category_label` yang tersedia di DB (misal `Semua`, `Dokumenter`, `Aftermovie`, `Reels/Short`, `Profil`) menggunakan Alpine.js.
      - **Grid Video Lainnya** (2–3 kolom responsif) yang juga memakai *Facade Player* atau membuka modal pemutar video ringan saat diklik.
   7. **Section Tentang Website & Catatan Publikasi (`#tentang`)**
      - Penjelasan singkat tujuan website sebagai dokumentasi visual publik, kredit pembuat/pengelola, serta kotak catatan resmi mengenai status situs & izin publikasi (disclaimer etika pemasyarakatan) — seluruhnya dari `site_settings`.
   8. **Footer Dinamis** (dari `layouts/public.blade.php`).

3. **Empty State yang Bermartabat**
   - Jika salah satu modul (misal video atau highlight IG) belum memiliki data `Publik`, tampilkan empty state yang rapi atau sembunyikan section dengan bersih tanpa merusak tata letak.

### Batasan & Standar Kualitas
- **Zero Hardcoded Content:** Tidak ada judul acara, caption, teks Hero, statistik, atau teks Tentang yang ditulis statis di Blade.
- Pastikan seluruh gambar *below the fold* menggunakan `loading="lazy"` dan memiliki `alt` deskriptif serta dimensi/aspect-ratio tetap untuk mencegah *Cumulative Layout Shift (CLS)*.
- Uji tampilan di viewport `390px` (mobile), `768px` (tablet), `1024px`, dan `1440px` (desktop) untuk memastikan tidak ada elemen terpotong atau overflow horizontal.

### Kriteria Selesai (Definition of Done)
- [ ] `GET /` menampilkan seluruh 8 section secara urut sesuai PRD dengan data 100% dari database.
- [ ] Konten berstatus `Draft` atau `is_cleared_for_public = false` TIDAK PERNAH muncul di halaman publik.
- [ ] Filter kategori album dan filter jenis video berjalan mulus di mobile maupun desktop.
- [ ] Video menggunakan *Facade Player* (tidak ada `<iframe>` yang dimuat sebelum tombol Play diklik).
- [ ] Desain bersih, editorial, foto-sentris, dan bebas overflow horizontal pada layar smartphone.
```
