# Task 10 — Pemisahan Halaman Publik per Section (Arsitektur Multi-Page Dinamis & Terkelola CMS)

> **Tahap:** 10 dari 11 (Public Multi-Page Architecture & Dynamic CMS Refactor)
> **Prasyarat:** Task 01–09 selesai (Landing page 8 section, arsip `/galeri` + detail album Lightbox, CRUD Admin lengkap, SEO/Open Graph, tracking klik Instagram, dan hardening keamanan sudah berjalan).
> **Acuan Utama:** `documentation/PRD-lapas-humas.md` (Bagian 1, 4, 6, 7, 9, FR-01 s.d. FR-08, FR-10 s.d. FR-17) serta implementasi eksisting di `resources/views/public/home.blade.php`, `resources/views/layouts/public.blade.php`, `app/Services/PublicLandingService.php`, dan `app/Services/PublicGalleryService.php`.
> **Skill Wajib:** Baca dan terapkan `.agents/skills/design-taste-frontend/SKILL.md` (konsistensi editorial lintas halaman, equal left/right edges, hierarki tipografi & breadcrumb rapi, hover micro-interactions halus, bebas AI-slop, serta audit responsif pada viewport `1440`, `1024`, `768`, dan `390px`), `.agents/skills/senior-frontend/SKILL.md` (komponen Blade DRY & server-first SSR, navigasi multi-page aksesibel dengan `aria-current="page"`, WAI-ARIA modal/tab keyboard nav, serta bundle publik tetap ringan tanpa Chart.js demi LCP < 2,5 detik), dan `.agents/skills/senior-backend-dev/SKILL.md` (service layer bersih, 0 N+1 query, query pencarian/filter parameterized aman, cache invalidation konsisten, dan konsistensi sitemap XML).

---

## Prompt Siap Pakai

```markdown
Kamu adalah Senior Full-Stack Laravel & Frontend Architect. Sebelum menulis kode:
1. **WAJIB** baca `.agents/skills/senior-backend-dev/SKILL.md`, `.agents/skills/design-taste-frontend/SKILL.md`, dan `.agents/skills/senior-frontend/SKILL.md`.
2. Pelajari kondisi kode eksisting yang sudah terbangun dari Task 01–09:
   - Routing publik & admin di `routes/web.php`
   - Layout publik di `resources/views/layouts/public.blade.php` dan navigasi Alpine di `resources/js/app.js`
   - Landing page saat ini di `resources/views/public/home.blade.php` dan komponen interaktifnya di `resources/js/public-landing.js`
   - Arsip & detail galeri di `resources/views/public/gallery/index.blade.php` dan `show.blade.php`
   - Service publik di `app/Services/PublicLandingService.php`, `app/Services/PublicGalleryService.php`, `app/Services/SiteSettingService.php`, dan `app/Http/Controllers/Public/SitemapController.php`
   - Pengaturan CMS di `database/seeders/SiteSettingSeeder.php` dan `app/Http/Controllers/Admin/SiteSettingController.php`

### Tujuan Task
Mengembangkan portal publik dari pola single-page anchor (`#foto-acara`, `#instagram`, `#video`, `#tentang`) menjadi **arsitektur Multi-Page yang rapi, cepat, dan terstruktur**, di mana setiap section utama memiliki **halaman dedikasi sendiri** (`/galeri`, `/instagram`, `/video`, `/tentang`) sementara **Beranda (`/`)** tetap menampilkan **Hero + Pita Ringkasan Statistik + ringkasan/preview terkurasi** dari tiap bagian yang mengarahkan pengunjung ke halaman lengkapnya.

Seluruh halaman baru dan ringkasan di Beranda **WAJIB tetap 100% dinamis (Zero Hardcoded Content)** dan dapat diubah sepenuhnya oleh Admin melalui modul CRUD & CMS yang sudah ada (`/admin/categories`, `/admin/albums`, `/admin/instagram`, `/admin/videos`, dan `/admin/settings`).

### Ruang Lingkup & Langkah Kerja

1. **Arsitektur Routing Publik Multi-Page (`routes/web.php`)**
   Tetapkan struktur URL publik yang bersih, deskriptif, dan konsisten:
   - `GET /` (`home`) -> `HomeController@index` — **Beranda**: Hero + Pita Ringkasan Statistik + ringkasan/preview singkat Foto Acara, Highlight Instagram, Galeri Video, dan Tentang Portal.
   - `GET /galeri` (`gallery.index`) & `GET /galeri/{slug}` (`gallery.show`) -> `GalleryController` — **Halaman Dedikasi Foto Acara** (arsip penuh, pencarian, filter kategori, urutan, pagination, detail album & Lightbox).
   - `GET /instagram` (`instagram.index`) -> `InstagramPageController@index` (baru) — **Halaman Dedikasi Highlight Instagram**.
   - `GET /video` (`video.index`) -> `VideoPageController@index` (baru) — **Halaman Dedikasi Galeri Video Karya**.
   - `GET /tentang` (`about.index`) -> `AboutPageController@index` (baru) — **Halaman Dedikasi Tentang Website & Catatan Publikasi**.
   - Pertahankan endpoint eksisting tanpa merusak kompatibilitas: `GET /beranda/albums`, `GET /go/instagram/{highlight}`, `GET /go/instagram-profile`, `GET /sitemap.xml`.

2. **Ekstraksi Komponen Blade Reusable (DRY & Zero Duplication)**
   Sebelum memecah halaman, ekstrak bagian UI yang dipakai bersama di Beranda dan halaman dedikasi menjadi komponen/partial Blade yang bersih (misal di `resources/views/components/public/`):
   - **Pita Ringkasan Statistik (`stats-ribbon.blade.php`):** Pita gelap 3 kolom angka statistik dinamis (mode `auto` dari DB ter-cache atau `manual` dari `site_settings`, dengan label & nilai 100% dari admin) agar dapat ditampilkan di Beranda dan juga di halaman `/tentang`.
   - **Kartu & Modal Highlight Instagram (`instagram-card.blade.php` & `instagram-preview-modal.blade.php`):** Kartu rasio seragam dengan thumbnail WebP, badge jenis unggahan (`Post`, `Carousel`, `Reels`), caption, tanggal, tombol pratinjau, tautan tracking `/go/instagram/{highlight}`, serta modal pratinjau + embed on-demand Instagram (`FR-08`) yang aksesibel.
   - **Featured Video & Kartu/Modal Video (`featured-video.blade.php`, `video-card.blade.php`, `video-modal.blade.php`):** Facade Video Player inline (0 `<iframe>` di HTML awal) dan Modal Cinema Facade Player aksesibel untuk daftar video lainnya (`FR-05`).
   - Pastikan kartu album juga konsisten memanfaatkan `components/public/album-card.blade.php` baik di Beranda maupun di `/galeri`.

3. **Service Layer Publik yang Terpisah & Optimal (0 N+1 Query)**
   Buat service terdedikasi (atau pisahkan method secara rapi) dengan memanfaatkan `SiteSettingService` ter-cache dan aturan visibilitas ketat (`published()` / `is_cleared_for_public = true`):
   - **`PublicInstagramService` (`app/Services/PublicInstagramService.php`):**
     - Mengambil daftar `InstagramHighlight::published()->ordered()` dengan dukungan filter query string:
       - `?tipe=post|carousel|reels` (validasi ketat terhadap `InstagramPostType` enum).
       - `?q={keyword}` (pencarian caption aman menggunakan parameter binding & `ESCAPE '!'`).
       - `?urut=terbaru|terlama` (default mengikuti urutan kurasi `ordered()`).
     - Pagination rapi (misal 9 atau 12 item per halaman dengan `withQueryString()`), hitung ringkasan jumlah per jenis unggahan untuk tab/pill filter, serta serialisasi aman untuk Modal Pratinjau & Embed (`InstagramEmbedService`) dan meta SEO/Open Graph dinamis.
   - **`PublicVideoService` (`app/Services/PublicVideoService.php`):**
     - Mengambil **Video Unggulan** (`Video::published()->featured()->first()` dengan fallback video terpublikasi terbaru saat filter kosong).
     - Mengambil daftar video terpublikasi lainnya dengan dukungan filter query string:
       - `?kategori={category_label}` (filter berdasarkan `category_label` dinamis yang ada di DB).
       - `?q={keyword}` (pencarian aman pada `title`, `synopsis`, dan `creator_role`).
       - `?urut=terbaru|terlama`.
     - Pagination rapi (misal 9 atau 12 video per halaman dengan `withQueryString()`), daftar kategori video unik + jumlah masing-masing, serialisasi aman URL embed whitelist (`autoplay_embed_src`), serta meta SEO/Open Graph dinamis.
   - **`PublicAboutService` (`app/Services/PublicAboutService.php`):**
     - Menyiapkan seluruh konten dinamis dari `site_settings`: `about_title`, `about_description` (dipecah per paragraf bersih), `about_credit`, `about_publication_notice`, `about_image_path`, **Pita Ringkasan Statistik** (`PublicLandingService::getPublishedStats()`), informasi **Kanal Resmi & Kontak** (`instagram_handle`, `instagram_url` lewat `/go/instagram-profile`, `contact_email`, `contact_whatsapp`, `contact_address`, `footer_disclaimer`), serta meta SEO/Open Graph dinamis.
   - **Penyesuaian `PublicLandingService` (`app/Services/PublicLandingService.php`):**
     - Sesuaikan batas tampilan ringkasan di Beranda agar lebih fokus dan cepat dimuat (misal: Foto Acara terbaru 3–6 album, Highlight Instagram 3–6 sorotan terbaru, 1 Video Unggulan + 3 video terbaru, serta ringkasan Tentang Website).

4. **Implementasi Halaman Dedikasi Tiap Section**
   Setiap halaman baru menggunakan `layouts/public.blade.php` dengan standar visual editorial yang konsisten dengan `/galeri` (`editorial-wrap`, breadcrumb `Beranda / ...`, `data-enter` hero header halus, equal edges, dan empty state bermartabat):
   - **Halaman Foto Acara (`GET /galeri` — `resources/views/public/gallery/index.blade.php`):**
     - Verifikasi & selaraskan agar menjadi tujuan penuh Section 4 (`gallery_section_title` & `gallery_section_subtitle` dari `site_settings`, tab filter kategori album, pencarian, urutan, pagination, dan klik menuju `/galeri/{slug}`).
   - **Halaman Highlight Instagram (`GET /instagram` — `resources/views/public/instagram/index.blade.php`):**
     - Header editorial menampilkan breadcrumb (`Beranda / Instagram`), eyebrow handle (`instagram_handle`), judul (`instagram_section_title`), deskripsi (`instagram_section_description`), jumlah unggahan terpublikasi, serta tombol **Buka Profil Instagram** (melalui `route('go.instagram.profile')`).
     - Bar filter jenis konten (`Semua`, `Post`, `Carousel`, `Reels`) + kotak pencarian caption + tombol reset filter.
     - Grid kartu sorotan Instagram dengan pagination (`x-editorial-pagination`) dan **Modal Pratinjau + Embed On-Demand** yang tetap memuat pratinjau lokal WebP instan serta tombol fallback **Buka Langsung di Instagram** (melalui `route('go.instagram.highlight', ...)`).
     - Empty state informatif saat data kosong atau pencarian tidak menemukan hasil.
   - **Halaman Galeri Video Karya (`GET /video` — `resources/views/public/video/index.blade.php`):**
     - Header editorial menampilkan breadcrumb (`Beranda / Video`), judul (`video_section_title`), subjudul (`video_section_subtitle`), dan ringkasan jumlah karya video terpublikasi.
     - Bagian **Video Unggulan (Featured Video)** di atas dengan **Facade Video Player inline** (tampil penuh saat tidak sedang mencari kata kunci / saat di halaman 1 tanpa filter, atau tetap tampil rapi dengan indikator konteks).
     - Bar filter kategori video dinamis (`category_label` dari DB) + pencarian judul/sinopsis/peran kreator + urutan.
     - Grid kartu video karya lainnya dengan pagination (`x-editorial-pagination`) dan **Modal Cinema Facade Player** aksesibel (0 `<iframe>` pada HTML awal; iframe hanya dibuat saat Play diklik dan dibersihkan saat modal ditutup).
     - Empty state informatif saat belum ada video atau filter tidak cocok.
   - **Halaman Tentang Website & Catatan Publikasi (`GET /tentang` — `resources/views/public/about/index.blade.php`):**
     - Header editorial dengan breadcrumb (`Beranda / Tentang`), judul (`about_title`), dan pengantar singkat (`site_tagline`).
     - Blok utama 2 kolom: narasi lengkap (`about_description`), kredit pengelola (`about_credit`), foto tentang (`about_image_path` jika diunggah admin), dan kotak **Catatan Resmi & Etika Publikasi** (`about_publication_notice`) yang menonjol & mudah dibaca.
     - **Pita Ringkasan Statistik** (`stats-ribbon`) yang dinamis (auto/manual sesuai pengaturan admin) sebagai bukti transparansi dokumentasi portal.
     - Blok **Kanal Resmi & Kontak Pengelola** (Instagram resmi via tracking link, email, WhatsApp, alamat, serta tautan cepat menjelajahi `/galeri`, `/instagram`, dan `/video`) — seluruhnya hanya ditampilkan bila nilainya terisi di `site_settings`.

5. **Pembaruan Beranda (`resources/views/public/home.blade.php`)**
   Rapikan halaman Beranda agar berfungsi sebagai **etalase ringkas & pintu gerbang portal** yang tidak terlalu panjang, namun tetap lengkap secara informatif:
   - **Hero Section:** Tombol CTA primer mengarah ke `route('gallery.index')` (*Lihat Dokumentasi Foto*) dan CTA sekunder mengarah ke `route('video.index')` (*Tonton Galeri Video*), tetap memakai teks dinamis dari `site_settings`.
   - **Section 3 (Pita Ringkasan Statistik):** Tetap tampil utuh di bawah Hero menggunakan komponen reusable `stats-ribbon` (dinamis: mode auto atau manual).
   - **Section 4 (Ringkasan Dokumentasi Foto Acara):** Header section, tab filter kategori album, grid ringkas kartu album terpublikasi, serta tombol CTA jelas **"Lihat Semua Foto Acara"** -> `route('gallery.index')` (termasuk konteks `?kategori={slug}` saat tab kategori aktif).
   - **Section 5 (Ringkasan Highlight Instagram):** Header section dengan handle & tombol *Buka Profil Instagram*, grid ringkas sorotan terbaru (3–6 kartu) dengan modal pratinjau, serta tombol CTA **"Lihat Semua Highlight Instagram"** -> `route('instagram.index')`.
   - **Section 6 (Ringkasan Galeri Video Karya):** Header section, Video Unggulan (Facade Video Player inline) + ringkasan hingga 3 video terbaru (dengan modal pemutar), serta tombol CTA **"Lihat Semua Video Karya"** -> `route('video.index')`.
   - **Section 7 (Ringkasan Tentang Website & Catatan Publikasi):** Narasi ringkas/kutipan pengantar, kredit pengelola, foto tentang (jika ada) atau ringkasan Catatan Publikasi, serta tombol CTA **"Selengkapnya Tentang Portal & Etika Publikasi"** -> `route('about.index')`.

6. **Navigasi Publik, JS Bundle, SEO & Sitemap**
   - **Sticky Navbar & Footer (`resources/views/layouts/public.blade.php` & `resources/js/app.js`):**
     - Ubah seluruh link navigasi utama & footer dari anchor `#...` menjadi route halaman dedikasi masing-masing:
       - `Beranda` -> `route('home')` (`active` saat `request()->routeIs('home')`)
       - `Foto Acara` -> `route('gallery.index')` (`active` saat `request()->routeIs('gallery.*')`)
       - `Instagram` -> `route('instagram.index')` (`active` saat `request()->routeIs('instagram.*')`)
       - `Video` -> `route('video.index')` (`active` saat `request()->routeIs('video.*')`)
       - `Tentang` -> `route('about.index')` (`active` saat `request()->routeIs('about.*')`)
     - Pastikan indikator aktif (`aria-current="page"` + styling underline/dot mobile) bekerja akurat di desktop maupun mobile drawer, serta sederhanakan `editorialPublicNav` di `resources/js/app.js` (tidak lagi bergantung pada hash `#...` untuk status aktif menu).
   - **Aset JavaScript Publik (`resources/js/public-landing.js` & `vite.config.js`):**
     - Pastikan komponen Alpine (`editorialInstagramShowcase`, `editorialFeaturedVideo`, `editorialVideoGallery`) dimuat di halaman `/instagram` dan `/video` (baik dengan memuat bundle publik ringan bersama atau memisahkan entry yang efisien di `vite.config.js`), tanpa memuat Chart.js atau dependensi berat apa pun.
   - **SEO, Open Graph & `SitemapController`:**
     - Setiap halaman (`/galeri`, `/instagram`, `/video`, `/tentang`) wajib memiliki `<title>`, `meta description`, `canonical`, `og:title`, `og:description`, `og:image` (URL absolut), dan `twitter:card` yang dinamis dari `site_settings`/data halaman.
     - Perbarui `app/Http/Controllers/Public/SitemapController.php` agar `/sitemap.xml` menyertakan `/`, `/galeri`, `/instagram`, `/video`, `/tentang`, dan seluruh `/galeri/{slug}` yang `published`, serta pastikan cache sitemap di-invalidate saat konten terkait berubah.

7. **Sinkronisasi Panel Admin (CMS & CRUD Tetap Dinamis 100%)**
   - Pastikan **tidak ada regresi** pada seluruh modul CRUD & CMS Admin (`/admin/categories`, `/admin/albums`, `/admin/instagram`, `/admin/videos`, `/admin/settings`).
   - Pastikan cache invalidation (termasuk `PublicLandingService::clearStatsCache()`, `SiteSettingService::clearCache()`, dan `SitemapController::clearCache()`) tetap terpanggil saat admin menyimpan/menghapus data sehingga perubahan langsung muncul di Beranda maupun halaman dedikasi (`/galeri`, `/instagram`, `/video`, `/tentang`).
   - Perbarui tautan/petunjuk kecil di Panel Admin agar selaras dengan arsitektur multi-page (misal: tombol/link *"Lihat Halaman Publik"* di header daftar Admin Album -> `/galeri`, Admin Instagram -> `/instagram`, Admin Video -> `/video`, serta keterangan di tab `/admin/settings` bahwa judul/deskripsi/gambar section tampil di Beranda dan halaman dedikasinya).

### Batasan & Standar Kualitas
- **Zero Hardcoded Content:** Tidak ada judul, narasi, handle, kontak, statistik, atau catatan publikasi yang ditulis statis di Blade; seluruhnya diambil dari MySQL (`albums`, `photos`, `categories`, `instagram_highlights`, `videos`, `site_settings`).
- **Etika & Keamanan Publikasi:** Konten berstatus `draft` atau album dengan `is_cleared_for_public = false` TIDAK PERNAH tampil di `/`, `/galeri`, `/instagram`, maupun `/video`.
- **Performa & Facade Pattern:** 0 `<iframe>` YouTube/Vimeo/Instagram pada HTML awal halaman `/` maupun `/video` dan `/instagram`; semua gambar *below the fold* memakai `loading="lazy"` dan dimensi/aspect-ratio tetap (anti-CLS).
- **Aksesibilitas & Responsivitas:** Navigasi keyboard penuh (`Tab`, `Enter`, `Esc`, panah tablist), `aria-current="page"` akurat di setiap halaman, dan tampilan bersih tanpa overflow horizontal pada viewport `390px`, `768px`, `1024px`, dan `1440px`.

### Kriteria Selesai (Definition of Done)
- [ ] Route dan halaman terpisah tersedia & merespons `200 OK`: `/`, `/galeri`, `/galeri/{slug}`, `/instagram`, `/video`, dan `/tentang`.
- [ ] Sticky Navbar (desktop & mobile) dan Footer mengarah langsung ke masing-masing halaman dengan status aktif (`aria-current="page"`) yang akurat.
- [ ] Beranda (`/`) menampilkan Hero + Pita Ringkasan Statistik + ringkasan singkat tiap bagian dengan CTA mengarah ke halaman dedikasinya.
- [ ] Halaman `/instagram` mendukung filter jenis unggahan, pencarian caption, pagination, Modal Pratinjau + Embed On-Demand, serta tracking klik `/go/instagram/{highlight}` & `/go/instagram-profile`.
- [ ] Halaman `/video` mendukung Video Unggulan (Facade Player inline), filter kategori video, pencarian, pagination, dan Modal Cinema Facade Player tanpa iframe di HTML awal.
- [ ] Halaman `/tentang` menampilkan narasi lengkap, kredit pengelola, foto tentang (jika ada), Catatan Resmi & Etika Publikasi, Pita Ringkasan Statistik dinamis (auto/manual), serta Kanal Resmi & Kontak dari `site_settings`.
- [ ] Perubahan dari seluruh CRUD & CMS Admin (`/admin/categories`, `/admin/albums`, `/admin/instagram`, `/admin/videos`, `/admin/settings`) langsung tercermin pada Beranda dan setiap halaman terpisah.
- [ ] Meta SEO & Open Graph dinamis terpasang di semua halaman baru dan `/sitemap.xml` menyertakan `/`, `/galeri`, `/instagram`, `/video`, `/tentang`, serta album terpublikasi.
- [ ] `npm run build` berjalan bersih tanpa error, bundle publik tetap bebas Chart.js, dan tidak ada error console/PHP pada seluruh halaman.
```
