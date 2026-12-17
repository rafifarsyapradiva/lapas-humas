# Daftar Prompt Task — Portal Dokumentasi Publik Lapas Perempuan Semarang

Folder ini berisi rangkaian **prompt task berurutan dari awal hingga akhir** untuk membangun **Portal Dokumentasi Publik Lapas Perempuan Semarang** secara bertahap berdasarkan [PRD-lapas-humas.md](../documentation/PRD-lapas-humas.md).

Seluruh sistem dirancang **100% dinamis (Zero Hardcoded Content)** menggunakan tech stack resmi:
**Laravel 12 · Blade · Tailwind CSS · Alpine.js · Chart.js · MySQL (phpMyAdmin)**

---

## 3 Skill Workspace yang Terpasang & Wajib Digunakan

Setiap prompt task telah ditautkan secara spesifik dengan **3 skill lokal** yang terpasang di `.agents/skills/`:

1. **`senior-backend-dev`** ([SKILL.md](../.agents/skills/senior-backend-dev/SKILL.md))
   * **Digunakan pada:** Task 01, 02, 04, 05, 06, 07, 08, 09, 10, 11.
   * **Fokus:** Arsitektur monolith Laravel yang bersih, migrations reversible & indexing terencana, pencegahan N+1 query, DB transaction & cleanup file, cache-aside + invalidation, validasi fail-fast, keamanan least-privilege, dan otomasi testing.
2. **`design-taste-frontend`** ([SKILL.md](../.agents/skills/design-taste-frontend/SKILL.md))
   * **Digunakan pada:** Task 03, 04, 05, 06, 07, 08, 09, 10, 11.
   * **Fokus:** Arah visual & desain editorial modern anti-slop untuk situs non-tech (foto-sentris, flat editorial grounds, equal left/right edges, hover micro-animations halus: card lift `2px` & photo zoom `1.02–1.03`, hero entrance `data-enter`, bebas efek shader/glow/AI-slop, serta audit responsif pada viewport `1440`, `1024`, `768`, dan `390px`).
3. **`senior-frontend`** ([SKILL.md](../.agents/skills/senior-frontend/SKILL.md))
   * **Digunakan pada:** Task 01, 03, 04, 05, 06, 07, 08, 09, 10, 11.
   * **Fokus:** Engineering frontend tingkat produksi — semantic HTML & aksesibilitas sejak awal (`references/frontend_best_practices.md`: ARIA, keyboard navigation, focus trap/restore, visible focus states), arsitektur *server-first* (render di Blade SSR, JS/Alpine.js hanya di elemen interaktif kecil), pemisahan bundle Vite (misal Chart.js hanya di-load di Admin, bukan halaman publik), audit dependensi berat via `scripts/bundle_analyzer.py`, dan budget performa LCP < 2,5 detik.
   * **Batasan Penting:** Jangan menggunakan scaffolder React/Next.js milik `senior-frontend`; tetap gunakan stack resmi PRD (**Laravel 12 + Blade + Tailwind CSS + Alpine.js + Chart.js + Vite**).

---

## Cara Menggunakan Prompt

1. Jalankan task secara **berurutan dari `task-01` hingga `task-11`** agar setiap fondasi, tabel database, layout, dan modul saling terhubung tanpa konflik.
2. Buka satu file task, salin seluruh isi prompt (atau minta agent membaca file task tersebut secara langsung, misalnya: *"Kerjakan `task/task-01-setup-project.md`"*).
3. Pastikan agent membaca file `SKILL.md` yang tercantum di bagian **Skill Wajib** pada tiap task sebelum menulis kode.
4. Pastikan seluruh poin pada bagian **Kriteria Selesai (Definition of Done)** terpenuhi dan diuji sebelum lanjut ke task berikutnya.

---

## Urutan Eksekusi Task (Start to Finish)

| Urutan | Status | File Prompt | Skill Wajib | Fokus & Deliverable Utama | Acuan PRD |
| :---: | :---: | :--- | :--- | :--- | :--- |
| 01 | `[ ]` | [task-01-setup-project.md](./task-01-setup-project.md) | `senior-backend-dev`, `senior-frontend` | Instalasi Laravel 12, `.env` & MySQL XAMPP, Tailwind CSS, Alpine.js, Chart.js (entry terpisah), Intervention Image, & hygiene dependensi Vite. | Bagian 7 |
| 02 | `[ ]` | [task-02-database-schema.md](./task-02-database-schema.md) | `senior-backend-dev` | Migrations 7 tabel inti MySQL (termasuk `views_count` & `clicks_count`), Eloquent Models + scopes, `SiteSettingService`, Seeder awal, & `DemoContentSeeder` opsional. | Bagian 8B |
| 03 | `[ ]` | [task-03-desain-ui.md](./task-03-desain-ui.md) | `design-taste-frontend`, `senior-frontend` | Design system editorial modern & foto-sentris, palet navy/putih/emas, master layout publik & admin, semantic HTML/ARIA, & komponen Blade reusable. | Bagian 1, 4, 9 |
| 04 | `[ ]` | [task-04-auth-dashboard-admin.md](./task-04-auth-dashboard-admin.md) | `senior-backend-dev`, `design-taste-frontend`, `senior-frontend` | Login admin privat (rate limiting, tanpa registrasi publik), profil & password, command CLI `admin:reset-password`, & Dashboard **Chart.js** (bundle khusus admin). | FR-09, FR-18 |
| 05 | `[ ]` | [task-05-admin-kategori-album-foto.md](./task-05-admin-kategori-album-foto.md) | `senior-backend-dev`, `design-taste-frontend`, `senior-frontend` | CRUD Kategori, CRUD Album + checklist izin publikasi, Multi-upload foto drag & drop aksesibel, auto-konversi WebP + hapus EXIF, reorder, bulk delete. | FR-10, FR-11, FR-12, FR-13, FR-17 |
| 06 | `[ ]` | [task-06-admin-instagram-video-settings.md](./task-06-admin-instagram-video-settings.md) | `senior-backend-dev`, `design-taste-frontend`, `senior-frontend` | CRUD Highlight Instagram (`@lapasperempuansemarang`), CRUD Galeri Video (whitelist embed + toggle Video Unggulan), & CRUD `site_settings` bertab ARIA + cache. | FR-13, FR-14, FR-15, FR-16, FR-17 |
| 07 | `[ ]` | [task-07-landing-page-publik.md](./task-07-landing-page-publik.md) | `design-taste-frontend`, `senior-frontend`, `senior-backend-dev` | Landing page publik (`GET /`) 100% dinamis, server-first Blade SSR, Sticky Navbar, Hero, Statistik, Foto Acara + filter, Highlight IG, *Facade Video Player*, Tentang, Footer. | Bagian 4, FR-01, FR-02, FR-04, FR-05 |
| 08 | `[ ]` | [task-08-arsip-detail-album-lightbox.md](./task-08-arsip-detail-album-lightbox.md) | `design-taste-frontend`, `senior-frontend`, `senior-backend-dev` | Halaman Arsip Galeri (`/galeri`) + pencarian & filter, Detail Album (`/galeri/{slug}`), salin tautan album & per foto (`#foto-{id}`), serta Lightbox aksesibel (ARIA dialog, focus trap, keyboard & swipe). | FR-02, FR-03, FR-07, Fase 2 |
| 09 | `[ ]` | [task-09-seo-keamanan-fase2.md](./task-09-seo-keamanan-fase2.md) | `senior-backend-dev`, `senior-frontend`, `design-taste-frontend` | SEO & Open Graph dinamis, audit keamanan & bundle (`bundle_analyzer.py`), modal embed IG (P2), watermark opsional, analitik kunjungan album & klik Instagram di Chart.js. | FR-06, FR-08, Bagian 9, Fase 2 |
| 10 | `[ ]` | [task-10-halaman-terpisah-multi-page.md](./task-10-halaman-terpisah-multi-page.md) | `senior-backend-dev`, `design-taste-frontend`, `senior-frontend` | Pemisahan halaman publik per section (`/galeri`, `/instagram`, `/video`, `/tentang`), Beranda (`/`) sebagai ringkasan + Hero & Pita Statistik, navigasi multi-page, komponen DRY, SEO/sitemap diperbarui, & tetap 100% dinamis via CRUD/CMS Admin. | Bagian 4, FR-01 s.d. FR-08 |
| 11 | `[ ]` | [task-11-testing-deployment.md](./task-11-testing-deployment.md) | `senior-backend-dev`, `senior-frontend`, `design-taste-frontend` | Feature tests otomatis Laravel, audit a11y & bundle gate, QA manual multi-viewport (`1440/1024/768/390px`) & performa LCP, serta panduan deployment produksi. | Bagian 2, 6, 9, 10 |

---

## Catatan Sebelum Mulai (Dari PRD Bagian 11)

Sebelum mengeksekusi **Task 03 (Desain UI)** dan **Task 06 (Site Settings)**, pastikan keputusan berikut sudah disepakati bersama pemilik proyek:
1. **Status Kepemilikan Website:** Portofolio dokumentasi karya pribadi/independen atau portal resmi instansi (menentukan nada bahasa & isi disclaimer).
2. **Sumber Video Utama:** YouTube Public/Unlisted, Vimeo, atau platform lain yang masuk whitelist embed.
3. **Kebutuhan Watermark:** Apakah foto galeri ditampilkan bersih atau memakai watermark teks semi-transparan opsional.
4. **Domain & Hosting Target:** Spesifikasi server PHP/MySQL dan perkiraan kuota penyimpanan foto bulanan.
