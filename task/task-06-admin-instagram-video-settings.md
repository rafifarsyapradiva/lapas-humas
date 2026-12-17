# Task 06 — Admin CMS: CRUD Highlight Instagram, Galeri Video & Pengaturan Situs

> **Tahap:** 6 dari 10 (Admin Content Management — Instagram, Video & Dynamic Settings)
> **Prasyarat:** Task 01–05 selesai (`ImageService` dan `SiteSettingService` sudah berfungsi).
> **Acuan Utama:** `documentation/PRD-lapas-humas.md` (FR-13, FR-14, FR-15, FR-16, FR-17, Bagian 7, 8A, 9).
> **Skill Wajib:** Baca dan terapkan `.agents/skills/senior-backend-dev/SKILL.md` (smallest surface area untuk whitelist domain embed, DB transaction untuk status `is_featured` tunggal, cache-aside invalidation `SiteSettingService`), `.agents/skills/design-taste-frontend/SKILL.md` (tampilan tab settings & tabel CRUD bersih dan konsisten), dan `.agents/skills/senior-frontend/SKILL.md` (aksesibilitas tab ARIA `role="tablist"`/`tabpanel`, navigasi keyboard, & validasi form yang jelas).

---

## Prompt Siap Pakai

```markdown
Kamu adalah Senior Full-Stack Laravel Engineer. Sebelum memulai:
1. Baca `.agents/skills/senior-backend-dev/SKILL.md`, `.agents/skills/design-taste-frontend/SKILL.md`, dan `.agents/skills/senior-frontend/SKILL.md` (terapkan pola ARIA tab yang aksesibel pada halaman `/admin/settings` dan label/error input yang terhubung dengan baik).
2. Baca `documentation/PRD-lapas-humas.md` khususnya **FR-13, FR-14, FR-15, FR-16, FR-17**, **Strategi Integrasi Instagram (Bagian 7)**, **Matriks CRUD (Bagian 8A)**, dan **Keamanan URL Embed (Bagian 9)**.

### Tujuan Task
Menyelesaikan seluruh modul manajemen konten tersisa di Panel Admin: **CRUD Highlight Instagram**, **CRUD Galeri Video** dengan sanitasi whitelist domain embed, serta **Pengaturan Umum Landing Page (`site_settings`)** agar 100% konten publik dapat dikelola tanpa menyentuh kode.

### Ruang Lingkup & Langkah Kerja
1. **CRUD Highlight Instagram (`Resource /admin/instagram` — `FR-14`, `FR-13`, `FR-17`)**
   - `Index`: Daftar postingan terkurasi dengan pratinjau thumbnail lokal (rasio seragam 4:5 atau 1:1), badge tipe (`Post` / `Carousel` / `Reels`), cuplikan caption, tanggal posting, urutan (`sort_order`), status (`Publik`/`Draft`), pencarian, filter tipe/status, dan pagination.
   - `Create` & `Edit`:
     - Input `post_url` (validasi format URL valid khusus domain `instagram.com` / `www.instagram.com` menggunakan custom rule).
     - Pilihan `post_type`: `post`, `carousel`, `reels`.
     - Input `caption` ringkas, `posted_at` (tanggal), `sort_order`.
     - Upload `thumbnail` lokal (diproses oleh `ImageService` ke WebP + strip EXIF agar grid tidak pernah rusak/blank saat API Instagram berubah).
     - Status `draft`/`published` + wajib centang `is_cleared_for_public` sebelum status `published`.
   - `Delete`: Hapus record sekaligus hapus file thumbnail WebP fisik di storage.
   - Saat thumbnail diganti di halaman `Edit`, file thumbnail lama wajib otomatis dihapus dari storage.

2. **CRUD Galeri Video (`Resource /admin/videos` — `FR-15`, `FR-13`, `FR-17`)**
   - Buat layanan/helper **`VideoEmbedService`** (`app/Services/VideoEmbedService.php`):
     - **Keamanan Whitelist Domain (Wajib — Bagian 9):** Hanya izinkan URL dari domain terpercaya (YouTube: `youtube.com`, `www.youtube.com`, `youtu.be`, `youtube-nocookie.com`; dan Vimeo: `vimeo.com`, `player.vimeo.com`). Tolak skema `javascript:`, tag `<script>`, atau domain tidak dikenal.
     - Otomatis mengubah link tonton biasa (misal `https://www.youtube.com/watch?v=XXXX` atau `https://youtu.be/XXXX` atau `https://vimeo.com/XXXX`) menjadi URL embed yang bersih dan aman (misal `https://www.youtube-nocookie.com/embed/XXXX`).
     - Opsional: jika admin tidak mengunggah thumbnail kustom untuk video YouTube, bisa menampilkan pratinjau atau fallback thumbnail yang rapi (namun tetap utamakan thumbnail kustom lokal WebP jika diunggah).
   - `Index`: Tabel video menampilkan thumbnail, judul, kategori label (`Dokumenter`, `Aftermovie`, `Reels/Short`, `Profil`, dll.), durasi, peran kreator, badge **Video Unggulan (`Featured`)**, status (`Publik`/`Draft`), pencarian, filter status/kategori, dan pagination.
   - `Create` & `Edit`:
     - Field: `title`, `slug` (auto-generate unik), `category_label`, `embed_url` (dengan bantuan pratinjau link embed), `duration`, `creator_role`, `synopsis`, `sort_order`, upload `thumbnail` kustom (auto WebP via `ImageService`).
     - **Toggle `is_featured` (Video Unggulan):** Terapkan aturan PRD Bagian 8A bahwa **hanya 1 video aktif** yang menjadi Video Unggulan utama; ketika 1 video ditandai `is_featured = true`, otomatis set `is_featured = false` pada video lain di dalam database transaction.
     - Status `draft`/`published` + wajib centang `is_cleared_for_public` sebelum `published`.
   - `Delete`: Hapus record dan hapus file thumbnail kustom dari storage.

3. **Pengaturan Umum Situs (`GET/PUT /admin/settings` — `FR-16`)**
   - Buat `Admin\SiteSettingController` dengan antarmuka tab/grup form yang rapi menggunakan Alpine.js (tanpa kehilangan data antar tab saat submit):
     - **Tab 1 — Identitas & Hero:** Nama website, tagline, judul Hero, subjudul/deskripsi Hero, label tombol CTA primer & sekunder, upload gambar latar/visual Hero utama (plus opsional 2–3 foto kolase editorial Hero) diproses via `ImageService` WebP.
     - **Tab 2 — Pita Statistik:** Mode statistik (`auto` hitung otomatis dari database vs `manual` override), beserta kolom nilai override opsional (jumlah album, jumlah foto, jumlah video) + label masing-masing statistik.
     - **Tab 3 — Tentang & Etika Publikasi:** Judul bagian Tentang, deskripsi tujuan website, kredit pembuat/pengelola, pernyataan resmi status situs & catatan izin publikasi (disclaimer), upload foto/ilustrasi bagian Tentang (opsional).
     - **Tab 4 — Sosial Media & Kontak Footer:** Handle Instagram (`@lapasperempuansemarang`), URL profil Instagram, teks ajakan/deskripsi section Instagram, kontak admin (email/WhatsApp opsional), teks hak cipta footer, dan catatan disclaimer singkat footer.
     - **Tab 5 — SEO & Media:** Default SEO `meta_title`, `meta_description`, upload default `og_image`, serta pengaturan persiapan Fase 2 seperti toggle `watermark_enabled` & `watermark_text`.
   - Setiap kali disimpan, jalankan `SiteSettingService::clearCache()` dan hapus file gambar lama jika ada gambar Hero/About/OG yang diganti.
   - Sediakan tombol opsional **Reset Pengaturan Teks ke Default** (dengan konfirmasi modal) jika diperlukan.

### Batasan & Standar Kualitas
- Semua Form Request validasi harus ketat (whitelist URL untuk IG & Video, MIME gambar, aturan `is_cleared_for_public` untuk konten `published`).
- Tidak boleh ada file gambar usang tertinggal di storage saat update thumbnail/gambar pengaturan atau delete record.
- Gunakan DB transaction untuk perubahan status `is_featured` agar selalu konsisten.

### Kriteria Selesai (Definition of Done)
- [ ] CRUD Highlight Instagram bekerja lengkap (validasi domain IG, thumbnail lokal WebP, status & izin publikasi, hapus file fisik).
- [ ] CRUD Galeri Video bekerja lengkap (`VideoEmbedService` memvalidasi whitelist YouTube/Vimeo & menormalkan URL embed, aturan tunggal `is_featured` berjalan akurat).
- [ ] Halaman `/admin/settings` mampu mengubah seluruh konten Hero, Statistik, Tentang, Sosial Media, Footer, dan SEO secara dinamis dengan cache otomatis ter-refresh.
- [ ] Seluruh tabel index dilengkapi pencarian, filter, dan pagination.
```
