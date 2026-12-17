# Task 11 — Pengujian Otomatis (Feature Tests), QA Manual & Persiapan Deployment

> **Tahap:** 11 dari 11 (Verification, Quality Assurance & Production Readiness)
> **Prasyarat:** Task 01–10 selesai.
> **Acuan Utama:** `documentation/PRD-lapas-humas.md` (Bagian 2, 5, 6, 9, 10).
> **Skill Wajib:** Baca dan terapkan `.agents/skills/senior-backend-dev/SKILL.md` (*Automation is a feature*: automated tests, reversible migration check, backup & rollback plan), `.agents/skills/senior-frontend/SKILL.md` (verifikasi a11y keyboard/ARIA per komponen, `scripts/bundle_analyzer.py` & production `npm run build` gate, serta budget LCP < 2,5s), dan `.agents/skills/design-taste-frontend/SKILL.md` (audit visual menyeluruh di 4 viewport: `1440`, `1024`, `768`, `390px`, konsistensi copy & hover micro-interactions).

---

## Prompt Siap Pakai

```markdown
Kamu adalah Senior QA Automation & DevOps Laravel Engineer. Sebelum memulai:
1. Baca `.agents/skills/senior-backend-dev/SKILL.md`, `.agents/skills/senior-frontend/SKILL.md`, dan `.agents/skills/design-taste-frontend/SKILL.md`.
2. Baca `documentation/PRD-lapas-humas.md` secara menyeluruh untuk memverifikasi bahwa seluruh kebutuhan fungsional (**FR-01 s.d. FR-18**), non-fungsional (**Bagian 9**), dan alur pengguna (**Bagian 6**) telah terpenuhi 100%.

### Tujuan Task
Menulis suite **Automated Feature Tests** Laravel yang komprehensif, menjalankan audit QA fungsional & responsivitas (desktop + mobile), memperbaiki seluruh bug/edge case yang ditemukan, serta menyiapkan checklist & panduan **deployment produksi** (XAMPP lokal maupun Shared Hosting seperti Hostinger).

### Ruang Lingkup & Langkah Kerja
1. **Automated Feature & Unit Tests (`tests/Feature/` & `tests/Unit/`)**
   Konfigurasi environment testing (SQLite in-memory atau database MySQL khusus testing di `phpunit.xml`) dan tulis pengujian otomatis untuk skenario kritis berikut:
   - **`AdminAuthTest`:**
     - Tamu tidak bisa mengakses `/admin/dashboard`, `/admin/albums`, `/admin/settings`, dll. (redirect ke `/admin/login`).
     - Admin dapat login dengan kredensial valid dan logout dengan benar.
     - Percobaan login gagal berulang memicu rate limiting.
     - Route `/register` tidak tersedia (`404`).
     - Command `php artisan admin:reset-password` berhasil memperbarui password admin dengan hash yang valid.
   - **`CategoryAndAlbumCrudTest`:**
     - Admin dapat membuat, mengubah, dan menghapus kategori; kategori yang masih dipakai album tidak bisa dihapus.
     - Album **ditolak** untuk diset `published` jika `is_cleared_for_public` bernilai `false`.
     - Upload foto palsu (`UploadedFile::fake()->image(...)`) berhasil dikonversi ke WebP (`thumb_path` & `large_path`) di disk `Storage::fake('public')`.
     - Menghapus foto atau album benar-benar menghapus file WebP fisik dari storage.
   - **`InstagramVideoSettingsTest`:**
     - Highlight Instagram hanya menerima URL domain Instagram yang valid dan menghapus thumbnail saat record dihapus.
     - `VideoEmbedService` menerima URL YouTube/Vimeo yang valid dan **menolak** URL domain asing atau payload `javascript:`.
     - Menandai 1 video sebagai `is_featured = true` otomatis menonaktifkan status `is_featured` pada video lainnya.
     - Update `/admin/settings` memperbarui database dan menghapus cache `SiteSettingService`.
   - **`PublicPagesTest`:**
     - `GET /` mengembalikan `200`, hanya menampilkan album/highlight/video yang `published` DAN `is_cleared_for_public = true` (konten `draft` atau belum izin tayang tidak boleh tampil).
     - `GET /galeri` mendukung filter `?kategori=` dan pencarian `?q=`.
     - `GET /galeri/{slug}` mengembalikan `200` untuk album publik (beserta meta tag `og:title` & `og:image`), menambah `views_count` (terdeduplikasi per session), dan mengembalikan `404` untuk album `draft`.
     - `GET /instagram` mengembalikan `200`, mendukung filter `?tipe=` & pencarian `?q=`, hanya menampilkan highlight `published`, dan tidak membocorkan item `draft`.
     - `GET /video` mengembalikan `200`, mendukung filter `?kategori=` & pencarian `?q=`, hanya menampilkan video `published`, dan tidak merender `<iframe>` pada HTML awal.
     - `GET /tentang` mengembalikan `200` dan menampilkan narasi, kredit, catatan publikasi, statistik (auto/manual), serta kontak secara dinamis dari `site_settings`.
     - `GET /go/instagram/{highlight}` menambah `clicks_count` dan redirect ke URL Instagram asli (serta menolak highlight `draft` dengan `404`), dan `GET /go/instagram-profile` menambah counter klik profil IG.
     - `GET /sitemap.xml` mengembalikan XML valid berisi `/`, `/galeri`, `/instagram`, `/video`, `/tentang`, dan seluruh `/galeri/{slug}` publik saja.
   - Jalankan `php artisan test` dan pastikan **100% test lulus (PASS)**.

2. **Audit Kualitas & QA Manual (Alur PRD Bagian 6)**
   Verifikasi langsung (perbaiki jika ditemukan masalah):
   - **Alur 1 (Pengunjung Publik & Audit Visual `design-taste-frontend`):** Buka `/`, `/galeri`, `/instagram`, `/video`, dan `/tentang`, cek tata letak, status aktif Navbar (`aria-current="page"`), & equal edges pada 4 viewport (`390px`, `768px`, `1024px`, `1440px`) tanpa overflow/elemen kosong, uji filter kategori album, buka `/galeri/{slug}`, uji Lightbox (panah keyboard, `Esc`, swipe mobile, tombol salin tautan album & salin tautan per foto `#foto-{id}`), uji filter & Modal Highlight Instagram + tracking klik IG, uji filter & Facade Video Player (pastikan iframe hanya dimuat saat Play diklik), serta cek halaman `/tentang`.
   - **Alur 2 (Admin):** Login -> buat album -> multi-upload foto -> edit caption/urutan -> set sampul -> centang izin publikasi -> ubah ke `Publik` -> pastikan langsung muncul di `/` dan statistik ter-update -> hapus data uji dan cek storage bersih.
   - **Audit Aksesibilitas & Bundle Gate (`senior-frontend`):** Cek navigasi keyboard penuh (`Tab`, `Shift+Tab`, `Enter`, `Esc`, panah) pada Navbar mobile, filter kategori, modal konfirmasi admin, tab `/admin/settings`, dan Lightbox; jalankan `bundle_analyzer.py . --verbose` & `npm run build` untuk memastikan bundle produksi tetap ramping sesuai budget LCP < 2,5 detik.
   - Pastikan tidak ada error PHP di `storage/logs/laravel.log` dan tidak ada error JavaScript di browser console.

3. **Persiapan & Dokumentasi Deployment (`documentation/DEPLOYMENT.md`)**
   Buat panduan deployment praktis dan ringkas di `documentation/DEPLOYMENT.md` mencakup:
   - Cara menjalankan di lingkungan lokal **XAMPP** (setup VirtualHost / `php artisan serve`, import/migrasi via phpMyAdmin).
   - Panduan deploy ke **Shared Hosting (misal Hostinger)** dengan Laravel 12:
     - Build aset produksi (`npm run build`), optimasi Composer (`composer install --no-dev --optimize-autoloader`).
     - Konfigurasi `.env` produksi (`APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://...`, HTTPS force).
     - Perintah cache produksi (`php artisan config:cache`, `route:cache`, `view:cache`, `storage:link`).
     - Penyesuaian `php.ini` (`upload_max_filesize=20M`, `post_max_size=64M`, `max_file_uploads=30`, ekstensi `gd`/`imagick` aktif).
     - Prosedur backup berkala database MySQL (phpMyAdmin) dan folder `storage/app/public/`.
     - Catatan wajib mengganti password admin default sebelum go-live.

### Batasan & Standar Kualitas
- Jangan meninggalkan data uji/sampah di folder `storage/app/public/` setelah pengujian manual.
- Pastikan `.gitignore` mengecualikan `.env`, `/vendor`, `/node_modules`, `/public/build` (sesuai strategi deploy), dan file upload di `storage/app/public/*`.

### Kriteria Selesai (Definition of Done)
- [ ] Seluruh Feature & Unit Tests selesai ditulis dan `php artisan test` lulus 100% tanpa error/warning kritis.
- [ ] Seluruh fitur FR-01 hingga FR-18 terverifikasi berjalan sesuai `documentation/PRD-lapas-humas.md`.
- [ ] `npm run build` dan audit bundle/aksesibilitas `senior-frontend` berjalan bersih tanpa error maupun dependensi berat tak perlu di halaman publik.
- [ ] `documentation/DEPLOYMENT.md` tersedia dan lengkap untuk XAMPP maupun Shared Hosting.
- [ ] Proyek siap rilis (production-ready).
```
