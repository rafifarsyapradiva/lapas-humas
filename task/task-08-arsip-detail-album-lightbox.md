# Task 08 — Halaman Arsip Galeri (`/galeri`), Detail Album (`/galeri/{slug}`) & Lightbox

> **Tahap:** 8 dari 10 (Public Frontend — Gallery Archive & Interactive Lightbox)
> **Prasyarat:** Task 01–07 selesai.
> **Acuan Utama:** `documentation/PRD-lapas-humas.md` (Bagian 4, FR-02, FR-03, FR-07, Bagian 7, 8C, 9, Fase 2).
> **Skill Wajib:** Baca dan terapkan `.agents/skills/design-taste-frontend/SKILL.md` (tata letak galeri foto-sentris, equal edges, micro-interaction zoom halus `1.02–1.03`, rapi di `1440/1024/768/390px`, sambil tetap mempertahankan caption foto di Lightbox sesuai FR-03), `.agents/skills/senior-frontend/SKILL.md` (aksesibilitas modal/Lightbox tingkat produksi: `role="dialog"`, `aria-modal="true"`, focus trap, restore focus saat ditutup, semantic HTML & keyboard nav), dan `.agents/skills/senior-backend-dev/SKILL.md` (query pencarian parameterized aman & 0 N+1 query).

---

## Prompt Siap Pakai

```markdown
Kamu adalah Senior Frontend & Laravel Engineer. Sebelum memulai:
1. Baca `.agents/skills/design-taste-frontend/SKILL.md`, `.agents/skills/senior-frontend/SKILL.md` (khusus `references/frontend_best_practices.md` untuk aksesibilitas modal dialog, focus management, dan semantic controls), dan `.agents/skills/senior-backend-dev/SKILL.md`.
2. Baca `documentation/PRD-lapas-humas.md` khususnya **FR-02, FR-03, FR-07**, **Alur 1 (Bagian 6)**, **Aksesibilitas Dasar (Bagian 9)**, dan **Bagian 10 Fase 2 (bagikan tautan langsung per foto/album)**.

### Tujuan Task
Membangun halaman **Arsip Album Foto** (`GET /galeri`) lengkap dengan pencarian, filter kategori, dan pagination, serta halaman **Detail Album** (`GET /galeri/{slug}`) dengan grid foto rapi, tombol *Salin Tautan Album*, dan **Lightbox interaktif** yang mulus di desktop maupun smartphone.

### Ruang Lingkup & Langkah Kerja
1. **Controller Galeri Publik (`app/Http/Controllers/Public/GalleryController.php`)**
   - **`index(Request $request)` -> `GET /galeri` (`FR-02`, `FR-07`):**
     - Mengambil daftar album `Album::published()` dengan eager loading `category` dan `withCount('photos')`.
     - Mendukung query string filter:
       - `?kategori={slug}` — filter berdasarkan kategori kegiatan.
       - `?q={keyword}` — pencarian pada `title` dan `description` album (gunakan parameter binding aman).
       - `?urut=terbaru|terlama` (opsional, default terbaru berdasarkan `event_date` desc).
     - Pagination rapi (misal 9 atau 12 album per halaman dengan `withQueryString()`, atau tombol *Muat Lebih Banyak* yang ramah mobile).
   - **`show(string $slug)` -> `GET /galeri/{slug}` (`FR-03`):**
     - Cari album berdasarkan `slug` khusus yang `published()` (`status = 'published'` dan `is_cleared_for_public = true`); jika tidak ditemukan atau masih `draft`, kembalikan `404 Not Found`.
     - Eager load `category` dan `photos` terurut berdasarkan `sort_order` asc lalu `id` asc.
     - Ambil 3 album terkait (`relatedAlbums`) dari kategori sama atau terbaru (selain album saat ini) untuk menjaga keterlibatan pengunjung.

2. **View Arsip Galeri (`resources/views/public/gallery/index.blade.php`)**
   - Header editorial dengan breadcrumb (`Beranda / Foto Acara`), judul halaman, dan jumlah total album yang ditemukan.
   - Bar **Pencarian & Filter Kategori** yang nyaman di mobile (horizontal scroll pills untuk kategori + kotak pencarian dengan tombol reset filter).
   - Grid kartu album yang konsisten dengan Landing Page (sampul WebP, kategori, judul, tanggal acara, jumlah foto).
   - Empty state informatif jika pencarian/filter tidak menemukan hasil + tombol *Reset Filter*.

3. **View Detail Album (`resources/views/public/gallery/show.blade.php`)**
   - **Header Album:**
     - Breadcrumb (`Beranda / Foto Acara / {Judul Album}`).
     - Badge kategori, judul acara, tanggal pelaksanaan, jumlah foto, dan kredit fotografer (jika terisi).
     - Deskripsi lengkap acara dengan tipografi editorial yang nyaman dibaca.
     - **Tombol Aksi Berbagi (`FR-07`):**
       - Tombol **Salin Tautan Album** menggunakan `navigator.clipboard.writeText(window.location.href)` (dengan fallback aman) + notifikasi toast *"Tautan album berhasil disalin"*.
       - Opsional tombol **Bagikan ke WhatsApp** (`https://wa.me/?text=...`) yang memudahkan publik/keluarga WBP berbagi tautan.
   - **Grid Foto Album:**
     - Grid responsif rapi (atau layout masonry CSS/Tailwind bersih) menampilkan `thumb_url` WebP dengan `loading="lazy"`, rasio/proporsi terjaga, dan `alt` teks deskriptif (`$photo->alt_text ?: $album->title`).
     - Setiap kartu foto berupa elemen interaktif (`<button>`) yang dapat difokuskan via keyboard untuk membuka Lightbox pada indeks foto tersebut.
   - **Section Album Terkait:** Menampilkan hingga 3 album lainnya di bagian bawah halaman.

4. **Lightbox Interaktif (`FR-03`)**
   Implementasikan Lightbox yang ringan, halus, dan sangat nyaman di HP maupun desktop (menggunakan **Alpine.js** murni yang terstruktur rapi, atau library ringan seperti PhotoSwipe/GLightbox):
   - Memuat versi resolusi tinggi (`large_url` WebP 1400–1600px) saat lightbox dibuka (bukan seluruh foto besar dimuat sekaligus di awal).
   - Menampilkan **caption foto**, nomor urutan foto (misal `4 / 24`), tombol **Sebelumnya / Berikutnya**, tombol **Salin Tautan Foto**, dan tombol **Tutup (`X`)**.
   - **Bagikan Tautan Langsung per Foto (PRD Fase 2):**
     - Setiap foto memiliki tautan langsung berbasis hash URL, misalnya `/galeri/{slug}#foto-{photo_id}` (perbarui URL hash via `history.replaceState` saat berpindah foto di Lightbox dan bersihkan hash saat Lightbox ditutup).
     - Tombol **Salin Tautan Foto** di dalam Lightbox menyalin tautan langsung foto aktif ke clipboard beserta notifikasi toast singkat.
     - Saat pengunjung membuka URL `/galeri/{slug}#foto-{photo_id}` langsung (misalnya dari WhatsApp), halaman otomatis membuka Lightbox tepat pada foto tersebut.
   - **Dukungan Keyboard & ARIA Dialog (Aksesibilitas — Bagian 9 & `senior-frontend`):**
     - Gunakan atribut `role="dialog"`, `aria-modal="true"`, dan `aria-label` deskriptif.
     - Panah Kiri (`ArrowLeft`) & Panah Kanan (`ArrowRight`) untuk berpindah foto.
     - Tombol `Escape` untuk menutup lightbox.
     - Terapkan *focus trap* di dalam dialog, kunci scroll body saat lightbox terbuka, dan kembalikan fokus ke tombol foto asal saat lightbox ditutup.
   - **Dukungan Layar Sentuh Mobile (`FR-03`):**
     - Gestur **swipe kiri/kanan** (`touchstart` / `touchend` threshold yang presisi) untuk geser antar foto di smartphone.
   - Indikator loading ringan saat gambar `large_url` sedang dimuat.

### Batasan & Standar Kualitas
- Album berstatus `draft` atau belum `is_cleared_for_public` HARUS mengembalikan HTTP `404` jika diakses langsung lewat `/galeri/{slug}`.
- Pastikan teks `alt` selalu hadir pada seluruh tag `<img>`.
- Pastikan semua transisi dan navigasi lightbox tidak bocor/error ketika album hanya memiliki 1 foto.

### Kriteria Selesai (Definition of Done)
- [ ] `/galeri` menampilkan arsip album terpublikasi dengan pencarian kata kunci, filter kategori, dan pagination yang mempertahankan query string.
- [ ] `/galeri/{slug}` menampilkan detail lengkap album, kredit fotografer, deskripsi, tombol *Salin Tautan Album*, grid foto WebP, dan album terkait.
- [ ] Akses langsung ke `/galeri/{slug}` milik album `Draft` menghasilkan halaman `404`.
- [ ] Lightbox berfungsi penuh dengan gambar `large_url`, caption, counter, tombol panah keyboard, `Esc`, gestur *swipe* di perangkat mobile, serta **tautan langsung per foto (`/galeri/{slug}#foto-{id}`)** dan tombol *Salin Tautan Foto*.
```
