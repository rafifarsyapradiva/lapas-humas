# Task 05 — Admin CMS: CRUD Kategori, Album & Multi-Upload Foto (Auto WebP + Hapus EXIF)

> **Tahap:** 5 dari 10 (Admin Core Content Management — Galeri Foto)
> **Prasyarat:** Task 01–04 selesai.
> **Acuan Utama:** `documentation/PRD-lapas-humas.md` (FR-10, FR-11, FR-12, FR-13, FR-17, Bagian 7, 8A, 9).
> **Skill Wajib:** Baca dan terapkan `.agents/skills/senior-backend-dev/SKILL.md` (design for failure untuk upload & cleanup file, DB transaction, validasi fail-fast, pencegahan N+1 query), `.agents/skills/design-taste-frontend/SKILL.md` (UI manajemen album & drag-and-drop foto yang bersih, konsisten, anti-slop), dan `.agents/skills/senior-frontend/SKILL.md` (aksesibilitas form/upload via keyboard & manajemen state Alpine.js yang bersih tanpa library berat).

---

## Prompt Siap Pakai

```markdown
Kamu adalah Senior Full-Stack Laravel Engineer. Sebelum memulai:
1. Baca `.agents/skills/senior-backend-dev/SKILL.md` (terutama prinsip *Design for failure*: jika transaksi DB gagal saat upload/hapus, pastikan tidak ada file orphan tertinggal di storage), `.agents/skills/design-taste-frontend/SKILL.md`, dan `.agents/skills/senior-frontend/SKILL.md` (pastikan komponen drag-and-drop upload tetap aksesibel lewat keyboard/file picker standar serta memiliki status feedback `aria-live`).
2. Baca `documentation/PRD-lapas-humas.md` khususnya **FR-10, FR-11, FR-12, FR-13, FR-17**, **Catatan Kritis Optimasi Foto (Bagian 7)**, **Matriks CRUD (Bagian 8A)**, dan **Etika Publikasi Pemasyarakatan (Bagian 9)**.

### Tujuan Task
Membangun modul pengelolaan inti galeri foto di Panel Admin: **CRUD Kategori Kegiatan**, **CRUD Album Dokumentasi** dengan validasi izin publikasi, serta **Multi-Upload & Manajemen Foto** dengan layanan optimasi gambar otomatis (resize, konversi WebP, hapus EXIF, dan pembersihan file fisik).

### Ruang Lingkup & Langkah Kerja
1. **Layanan Pemrosesan Gambar (`app/Services/ImageService.php` — `FR-12`)**
   Implementasikan service reusable menggunakan `intervention/image`:
   - Validasi ketat tipe file gambar asli (`jpeg`, `jpg`, `png`, `webp`) & ukuran maks **10 MB** per file sebelum diproses.
   - **Pembersihan Metadata EXIF (Wajib — Bagian 9):** Pastikan proses encode ulang ke WebP menghapus seluruh metadata EXIF (koordinat GPS, info kamera/perangkat).
   - **Proses Album Photo (`processAlbumPhoto`):**
     - Menghasilkan 2 versi WebP di disk `public`:
       1. `thumb_path`: lebar maks **720px** (rentang PRD 600–800px, quality ~78–82%, aspek rasio terjaga, tidak membesarkan gambar kecil).
       2. `large_path`: lebar maks **1500px** (rentang PRD 1400–1600px, quality ~82–85%, untuk lightbox).
   - **Proses Single Image (`processCoverOrThumbnail`):**
     - Untuk thumbnail Instagram, thumbnail video, dan gambar Hero/About (konversi WebP + strip EXIF + resize proporsional).
   - **Hapus File Fisik (`deleteFiles`):**
     - Helper aman untuk menghapus satu atau beberapa path gambar dari `Storage::disk('public')` ketika data dihapus atau diganti.

2. **CRUD Kategori Kegiatan (`Resource /admin/categories` — `FR-10`, `FR-17`)**
   - `Index`: Tabel daftar kategori menampilkan nama, slug, jumlah album terkait (`withCount('albums')`), urutan (`sort_order`), pencarian nama, dan pagination.
   - `Create` & `Edit`: Input nama, slug (auto-generate dari nama jika dikosongkan, tetap bisa diedit dan tervalidasi unik), deskripsi singkat, dan `sort_order`.
   - `Delete`: Cegah penghapusan jika kategori masih memiliki album terkait, tampilkan pesan peringatan yang jelas (meminta admin memindahkan album ke kategori lain terlebih dahulu).

3. **CRUD Album Dokumentasi (`Resource /admin/albums` — `FR-11`, `FR-13`, `FR-17`)**
   - `Index`: Tabel album menampilkan thumbnail sampul, judul, kategori, tanggal acara, jumlah foto (`withCount('photos')`), status (`Publik`/`Draft`), status checklist izin, plus **pencarian**, **filter kategori**, **filter status**, dan **pagination**.
   - `Create` & `Edit`:
     - Field: judul, slug (auto-generate unik), kategori, tanggal pelaksanaan (`event_date`), deskripsi singkat acara, kredit fotografer (`photographer`), status (`draft`/`published`).
     - **Checklist Izin Publikasi (`is_cleared_for_public` — FR-13):** Kotak centang eksplisit *"Saya memastikan dokumentasi ini telah memperoleh izin publikasi dan tidak menampilkan detail keamanan sensitif atau privasi WBP tanpa persetujuan."*
     - **Aturan Bisnis Wajib:** Album **TIDAK BISA** disimpan dengan status `published` jika `is_cleared_for_public` belum dicentang (validasi di backend Form Request DAN indikator di UI).
   - `Delete`: Menghapus album beserta **seluruh file fisik WebP** (`thumb_path`, `large_path`, dan `cover_photo_path`) dari storage secara atomik/aman.

4. **Manajemen Multi-Upload & Grid Foto di Dalam Halaman Edit/Kelola Album (`FR-11`)**
   - Area **Drag & Drop Multi-Upload** (dibangun dengan Alpine.js + `fetch`/FormData atau submit multi-file yang menampilkan daftar file terpilih & progress upload) ke endpoint `POST /admin/albums/{album}/photos`.
   - Target pengalaman admin sesuai PRD Bagian 2: mampu mengunggah 15–30 foto sekaligus dengan lancar dan otomatis terkonversi ke WebP.
   - Jika album belum memiliki `cover_photo_path`, foto pertama yang diunggah otomatis ditetapkan sebagai foto sampul.
   - **Grid Pengelolaan Foto dalam Album:**
     - Edit inline / modal untuk `caption`, `alt_text`, dan `sort_order` (`PATCH /admin/photos/{photo}`).
     - Tombol **Jadikan Sampul Album** (`PATCH /admin/albums/{album}/cover/{photo}`).
     - Fitur **Atur Urutan Foto** (`PATCH /admin/albums/{album}/photos/reorder` — bisa lewat input urutan atau tombol naik/turun / drag reorder).
     - Hapus foto satuan (`DELETE /admin/photos/{photo}`) & **Bulk Delete** foto terpilih (`DELETE /admin/albums/{album}/photos/bulk`) yang juga menghapus file WebP fisik dan memperbarui sampul album jika foto sampul ikut terhapus.

### Batasan & Standar Kualitas
- Gunakan Form Request untuk semua validasi (`StoreCategoryRequest`, `UpdateCategoryRequest`, `StoreAlbumRequest`, `UpdateAlbumRequest`, `UploadPhotosRequest`).
- Hindari N+1 query pada tabel index (`with('category')`, `withCount('photos')`).
- Pastikan semua form memiliki proteksi CSRF dan modal konfirmasi hapus sebelum aksi destruktif.

### Kriteria Selesai (Definition of Done)
- [ ] `ImageService` berhasil mengonversi gambar upload ke WebP (`thumb` & `large`) dan membersihkan metadata EXIF.
- [ ] CRUD Kategori lengkap dengan auto-slug, urutan tampil, dan proteksi hapus saat masih dipakai album.
- [ ] CRUD Album lengkap dengan pencarian, filter kategori/status, pagination, serta penegakan aturan checklist `is_cleared_for_public` sebelum bisa dipublikasikan.
- [ ] Multi-upload drag & drop foto bekerja mulus, mendukung edit caption/alt_text, set sampul, reorder, hapus satuan, dan bulk delete.
- [ ] Saat foto atau album dihapus, seluruh file WebP terkait di `storage/app/public/` benar-benar ikut terhapus (tidak ada orphan file).
```
