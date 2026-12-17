# Task 03 — Desain Sistem UI, Master Layout (Publik & Admin) & Komponen Blade

> **Tahap:** 3 dari 10 (Design System & Frontend Architecture)
> **Prasyarat:** Task 01 & Task 02 selesai.
> **Acuan Utama:** `documentation/PRD-lapas-humas.md` (Bagian 1, 4, 9).
> **Skill Wajib:** Baca dan terapkan `.agents/skills/design-taste-frontend/SKILL.md` (serta referensi terkait di `.agents/skills/design-taste-frontend/references/`: `system.md`, `layout-v4.md`, `motion.md`, `copy.md`) DAN `.agents/skills/senior-frontend/SKILL.md` (khusus `.agents/skills/senior-frontend/references/frontend_best_practices.md`: semantic HTML sejak awal, ARIA, keyboard navigation, visible focus states, arsitektur server-first Blade SSR + JS hanya pada leaf interaktif; **tetap gunakan Blade + Alpine.js, bukan React/Next.js**).

---

## Prompt Siap Pakai

```markdown
Kamu adalah Principal UI/UX Designer & Senior Frontend Engineer. Sebelum menulis kode desain:
1. Baca `documentation/PRD-lapas-humas.md` (Bagian 1, 4, dan 9).
2. **WAJIB** baca `.agents/skills/senior-frontend/SKILL.md` beserta `references/frontend_best_practices.md` untuk menerapkan disiplin engineering frontend sejak komponen pertama:
   - **Accessibility built-in (bukan tambalan akhir):** gunakan elemen semantik (`<header>`, `<nav>`, `<main>`, `<section>`, `<footer>`, `<button>`), `aria-label`/`aria-expanded`/`aria-controls`, *skip-to-content link*, fokus keyboard yang jelas (`focus-visible`), dan urutan tab logis di semua komponen.
   - **Server-first architecture:** seluruh struktur dirender server-side di Laravel Blade; gunakan Alpine.js hanya pada bagian interaktif kecil (menu mobile, toast, modal konfirmasi).
3. **WAJIB** baca `.agents/skills/design-taste-frontend/SKILL.md` (tasteskill 2.5.1) dan terapkan aturan anti-slop untuk situs **non-tech / institusional foto-sentris**:
   - **Flat editorial grounds & foto-sentris:** Gunakan warna dasar datar yang bersih, tipografi berkelas, dan fotografi sebagai pusat visual. **DILARANG** memakai shader WebGL, neon glow, blob gradasi acak, dark cyberpunk, atau efek tech/gaming yang tidak sesuai dengan lembaga pemasyarakatan.
   - **Equal left & right content edges:** Tepi konten kiri dan kanan konsisten sejajar di seluruh section.
   - **Hover micro-animations halus & tenang:** Kartu tautan terangkat `2px` (`-translate-y-0.5`), foto zoom halus `1.02–1.03` di dalam frame (`overflow-hidden`), tombol memiliki state hover & press yang presisi, hero masuk sekali saat load (`data-enter`). Tanpa efek tilt 3D norak atau carousel otomatis bertimer.
   - **Multi-viewport discipline:** Setiap komponen dan layout wajib rapi tanpa overflow atau elemen kosong pada lebar `1440px`, `1024px`, `768px`, dan `390px`.
   - *Catatan pengecualian PRD:* Khusus caption foto di dalam Lightbox (`FR-03`) dan cuplikan caption pada kartu Highlight Instagram (`FR-04`), tetap tampilkan secara bersih sesuai PRD karena merupakan data dokumentasi inti.

### Tujuan Task
Merancang dan mengimplementasikan **Design System** yang formal, kredibel, dan foto-sentris untuk **Portal Dokumentasi Publik Lapas Perempuan Semarang**, beserta dua Master Layout (`public` & `admin`) dan komponen Blade reusable.

### Arah Visual & Identitas Desain
- **Karakter:** Editorial modern, tenang, institusional namun hangat, foto-sentris (foto & video menjadi fokus utama, bukan elemen UI yang ramai).
- **Palet Warna:**
  - Primer (Institusional & Berwibawa): Biru Tua Navy (misalnya `#0F243E` / `#163252`).
  - Latar Utama (Ruang Kosong Lega): Putih Bersih (`#FFFFFF`) & Abu Hangat/Stone (`#F8F7F4` / `#F3F1EC`).
  - Teks: Slate/Charcoal Gelap (`#1E293B`) untuk kontras tinggi (WCAG AA), muted slate (`#64748B`) untuk metadata.
  - Aksen Halus (Formal): Emas Kalem / Warm Gold (`#B89146` / `#C6A15B`) atau Teal Lembut (`#2A6F77`) digunakan hemat untuk penekanan, indikator aktif, atau garis tipis editorial.
- **Tipografi:**
  - Pairing huruf yang bersih & berkelas (misalnya *Plus Jakarta Sans* / *Inter* untuk UI & body, dipadukan *Newsreader* / *Instrument Serif* / *Merriweather* atau bobot tipografi editorial yang tegas untuk heading utama).
  - Hirarki jelas, line-height nyaman dibaca di layar HP maupun desktop.
- **Prinsip Anti-Slop:**
  - Hindari gradasi pelangi mencolok, neon glow, blob latar acak, atau animasi memantul berlebihan.
  - Gunakan border tipis (`1px`), radius konsisten, spasi antar-section yang lapang, dan transisi hover yang tenang serta presisi.

### Ruang Lingkup & Langkah Kerja
1. **Konfigurasi Token Desain (`resources/css/app.css` / Tailwind Config)**
   - Definisikan token warna kustom (`navy`, `warm-paper`, `gold-accent`, `ink`, dll.), font family, container width standar, dan kelas utilitas editorial (seperti smooth scroll, focus ring aksesibel, aspect-ratio utilitas).

2. **Master Layout Publik (`resources/views/layouts/public.blade.php`)**
   - Slot `<head>` dinamis untuk `<title>`, meta description, canonical, dan Open Graph (`og:title`, `og:description`, `og:image`, `og:url`).
   - **Sticky Navigation Bar** (mengambil data dari `site_settings`):
     - Nama/logo situs di kiri.
     - Menu navigasi: `Beranda`, `Foto Acara`, `Instagram`, `Video`, `Tentang` (link anchor `#section` saat di beranda dan `url('/#section')` saat di halaman `/galeri`).
     - Tombol aksi kecil di kanan: `Ikuti Instagram` mengarah ke URL `@lapasperempuansemarang` (buka tab baru dengan `rel="noopener noreferrer"`).
     - **Hamburger Menu Mobile** yang mulus menggunakan **Alpine.js** (dengan keyboard `Esc` close & atribut `aria-expanded`).
   - **Footer Dinamis**:
     - Tautan navigasi cepat ke seluruh section, tautan akun `@lapasperempuansemarang`, kontak kreator/admin, catatan status/disclaimer singkat, dan baris hak cipta — seluruhnya dibaca dari `site_settings`.

3. **Master Layout Admin (`resources/views/layouts/admin.blade.php`)**
   - Layout dashboard modern, bersih, dan efisien di desktop maupun tablet/mobile (sidebar dapat di-collapse di mobile dengan Alpine.js).
   - Menu sidebar terstruktur sesuai routing PRD:
     - `Dashboard` (`/admin/dashboard`)
     - `Kategori Kegiatan` (`/admin/categories`)
     - `Album & Foto` (`/admin/albums`)
     - `Highlight Instagram` (`/admin/instagram`)
     - `Galeri Video` (`/admin/videos`)
     - `Pengaturan Situs` (`/admin/settings`)
     - `Profil Admin` (`/admin/profile`)
     - Link cepat `Lihat Website Publik` (tab baru) & tombol `Keluar` (form POST logout).
   - Topbar menampilkan judul halaman aktif, info nama admin, dan flash notification toast.

4. **Komponen Blade Reusable (`resources/views/components/`)**
   Buat komponen bersih dan terdokumentasi:
   - `x-button` (varian: `primary`, `secondary`, `outline`, `danger`, `ghost`)
   - `x-status-badge` (`Publik` vs `Draft`, plus indikator status izin publikasi)
   - `x-alert` / `x-toast` (flash message `success`, `error`, `warning` dengan auto-dismiss Alpine.js)
   - `x-confirm-modal` (modal konfirmasi hapus yang aksesibel dengan Alpine.js)
   - `x-section-header` (heading section publik bergaya editorial dengan label kategori tipis, judul, dan deskripsi opsional)
   - `x-empty-state` (tampilan kosong yang rapi jika belum ada data)
   - `x-form-input`, `x-form-textarea`, `x-form-select` (input form admin konsisten dengan pesan error validasi otomatis).

### Batasan & Standar Kualitas
- Seluruh teks navigasi/branding/footer di layout publik HARUS membaca dari `site_settings` (dengan fallback aman hanya jika key belum terisi).
- Seluruh elemen interaktif wajib aksesibel via keyboard (`focus-visible`) dan memiliki rasio kontras warna yang jelas.
- Pastikan tidak ada overflow horizontal pada viewport `390px` (mobile), `768px` (tablet), `1024px`, maupun `1440px` (desktop).

### Kriteria Selesai (Definition of Done)
- [ ] Token desain Tailwind (palet navy, warm paper, gold accent, tipografi) terkonfigurasi dan ter-build bersih (`npm run build`).
- [ ] `layouts/public.blade.php` selesai dengan Sticky Navbar responsif (Alpine.js), tombol `Ikuti Instagram`, SEO meta slot, dan Footer dinamis.
- [ ] `layouts/admin.blade.php` selesai dengan sidebar responsif, active state menu, dan area flash notification.
- [ ] Seluruh komponen Blade reusable tersedia dan siap dipakai di Task 04 hingga Task 08.
```
