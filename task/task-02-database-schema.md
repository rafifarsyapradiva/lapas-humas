# Task 02 — Skema Database MySQL, Migrations, Models & Seeder Awal

> **Tahap:** 2 dari 10 (Data Layer)
> **Prasyarat:** Task 01 selesai dan database MySQL `lapas_humas` sudah terkoneksi.
> **Acuan Utama:** `documentation/PRD-lapas-humas.md` (Bagian 8A, 8B, 9).
> **Skill Wajib:** Baca dan terapkan `.agents/skills/senior-backend-dev/SKILL.md`.

---

## Prompt Siap Pakai

```markdown
Kamu adalah Senior Backend Developer. Sebelum menulis kode:
1. Baca `.agents/skills/senior-backend-dev/SKILL.md` (khususnya bagian *Core Principles* & *Database Design, Queries & Optimization*: reversible migrations `up`/`down`, indexing terencana, pencegahan N+1 query, parameterized query, dan strategi cache-aside + invalidation).
2. Baca `documentation/PRD-lapas-humas.md` Bagian 8 (Rancangan Sistem Dinamis, Modul CRUD & Skema Database) dan Bagian 9 (Kebutuhan Non-Fungsional).

### Tujuan Task
Membangun seluruh skema database MySQL, migration, Eloquent Model beserta relasi & scopes, serta Seeder data awal agar seluruh konten website 100% dinamis (Zero Hardcoded Content).

### Ruang Lingkup & Langkah Kerja
1. **Database Migrations (`database/migrations/`)**
   Buat migration terstruktur dengan tipe kolom, foreign key, dan index yang tepat untuk 7 tabel inti:
   - **`users`**: `id`, `name`, `email` (unique), `password`, `remember_token`, timestamps.
   - **`categories`**: `id`, `name`, `slug` (unique), `description` (nullable), `sort_order` (unsignedInteger, default 0), timestamps. Index pada `sort_order`.
   - **`albums`**: `id`, `category_id` (FK -> `categories.id`, `restrictOnDelete()` agar kategori yang masih dipakai tidak terhapus tanpa sengaja), `title`, `slug` (unique), `event_date` (date), `description` (text, nullable), `photographer` (string, nullable), `cover_photo_path` (string, nullable), `status` (enum/string: `draft`, `published`, default `draft`), `is_cleared_for_public` (boolean, default false), `views_count` (unsignedBigInteger, default 0 — disiapkan untuk analitik Fase 2), timestamps. Composite index pada `['status', 'event_date']` dan `['category_id', 'status']`.
   - **`photos`**: `id`, `album_id` (FK -> `albums.id`, `cascadeOnDelete()`), `thumb_path` (string), `large_path` (string), `caption` (string, nullable), `alt_text` (string, nullable), `sort_order` (unsignedInteger, default 0), timestamps. Index pada `['album_id', 'sort_order']`.
   - **`instagram_highlights`**: `id`, `post_url` (string), `post_type` (enum/string: `post`, `carousel`, `reels`, default `post`), `caption` (text, nullable), `thumbnail_path` (string), `posted_at` (date, nullable), `sort_order` (unsignedInteger, default 0), `status` (enum/string: `draft`, `published`, default `draft`), `is_cleared_for_public` (boolean, default false), `clicks_count` (unsignedBigInteger, default 0 — disiapkan untuk analitik klik menuju Instagram di Fase 2), timestamps. Index pada `['status', 'sort_order']`.
   - **`videos`**: `id`, `title` (string), `slug` (unique), `category_label` (string, nullable — contoh: `Dokumenter`, `Aftermovie`, `Reels/Short`, `Profil`), `embed_url` (string), `thumbnail_path` (string, nullable), `duration` (string, nullable — contoh `03:45`), `creator_role` (string, nullable), `synopsis` (text, nullable), `is_featured` (boolean, default false), `status` (enum/string: `draft`, `published`, default `draft`), `is_cleared_for_public` (boolean, default false), `sort_order` (unsignedInteger, default 0), timestamps. Index pada `['status', 'is_featured']`.
   - **`site_settings`**: `id`, `key` (unique), `value` (longText, nullable), `group` (string — contoh: `hero`, `stats`, `about`, `social`, `contact`, `seo`, `media`), timestamps. Index pada `group`.

2. **Eloquent Models (`app/Models/`)**
   Buat model untuk `Category`, `Album`, `Photo`, `InstagramHighlight`, `Video`, dan `SiteSetting` lengkap dengan:
   - `$fillable` yang eksplisit (hindari `$guarded = []`).
   - `$casts` yang tepat (`event_date => date`, `posted_at => date`, `is_cleared_for_public => boolean`, `is_featured => boolean`).
   - Relasi lengkap (`Category::albums()`, `Album::category()`, `Album::photos()`, `Photo::album()`).
   - Query Scopes reusable:
     - `scopePublished($query)` -> wajib memastikan `status = 'published'` DAN `is_cleared_for_public = true` (sebagai lapisan pengaman etika publikasi!).
     - `scopeOrdered($query)` -> urutan tampil konsisten.
     - `scopeFeatured($query)` pada `Video`.
   - Accessor/Helper praktis pada model (misal `$album->cover_url`, `$photo->thumb_url`, `$photo->large_url`, `$video->embed_src`).

3. **Service Pengaturan Situs (`app/Services/SiteSettingService.php`)**
   - Sediakan method `get(string $key, mixed $default = null)`, `getGroup(string $group)`, `allCached()`, `setMany(array $data)`, dan `clearCache()`.
   - Simpan hasil pembacaan `site_settings` di Laravel Cache agar halaman publik tidak melakukan query berulang pada setiap request.

4. **Database Seeder (`database/seeders/`)**
   - `AdminUserSeeder`: Membuat 1 akun admin awal (email & password awal yang jelas didokumentasikan untuk login pengembangan lokal).
   - `CategorySeeder`: Mengisi kategori default (`Pembinaan`, `Kunjungan`, `Hari Besar`, `Kesenian & Karya`, `Lainnya`) dengan `sort_order` berurutan.
   - `SiteSettingSeeder`: Mengisi seluruh key default `site_settings` (teks Hero, subjudul, tombol CTA, mode statistik `auto`, nama akun `@lapasperempuansemarang` & URL Instagram, `instagram_profile_clicks = 0`, teks Tentang Website, catatan izin publikasi/disclaimer, kontak admin, teks hak cipta footer, default SEO meta title/description, dan flag `watermark_enabled = 0`).
   - `DatabaseSeeder`: Memanggil `AdminUserSeeder`, `CategorySeeder`, dan `SiteSettingSeeder` secara idempoten (`updateOrCreate` / `firstOrCreate`) sehingga aman dijalankan ulang tanpa duplikasi data.
   - `DemoContentSeeder` **(Opsional khusus pengembangan lokal — JANGAN dipanggil otomatis di `DatabaseSeeder`)**: Membuat 4–6 contoh album terpublikasi + beberapa foto placeholder WebP lokal yang valid di `storage/app/public/demo/`, 6 contoh highlight Instagram, dan 3 contoh video (1 unggulan) agar pengujian tampilan Landing Page (Task 07) dan Lightbox (Task 08) dapat langsung berjalan mulus via `php artisan db:seed --class=DemoContentSeeder`.

### Batasan & Standar Kualitas
- Semua nama tabel dan kolom harus 100% selaras dengan PRD Bagian 8B.
- Pastikan tidak ada konten teks publik yang perlu di-hardcode di View nanti; seluruh key `site_settings` harus lengkap sejak awal.
- Jalankan `php artisan migrate:fresh --seed` dan verifikasi hasilnya di database MySQL tanpa error.

### Kriteria Selesai (Definition of Done)
- [ ] Semua 7 tabel berhasil dimigrasi di MySQL lengkap dengan foreign key, index, kolom analitik (`views_count`, `clicks_count`), serta method `down()` yang reversible.
- [ ] Seluruh Eloquent Model memiliki relasi, casts, dan `scopePublished()` yang memverifikasi `is_cleared_for_public = true`.
- [ ] `SiteSettingService` bekerja dengan caching dan invalidasi cache.
- [ ] `php artisan migrate:fresh --seed` berjalan sukses dan mengisi admin default, 5 kategori awal, serta seluruh key `site_settings`.
- [ ] `DemoContentSeeder` opsional tersedia dan dapat dijalankan terpisah untuk kebutuhan preview lokal.
```
