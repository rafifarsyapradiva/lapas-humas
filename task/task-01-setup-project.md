# Task 01 — Setup Proyek Laravel 12, Environment & Dependencies

> **Tahap:** 1 dari 10 (Fondasi Teknis)
> **Prasyarat:** PHP 8.2+, Composer, Node.js & NPM, serta MySQL (XAMPP / phpMyAdmin) sudah tersedia di mesin lokal.
> **Acuan Utama:** `documentation/PRD-lapas-humas.md` (Bagian 7: Arsitektur Teknis & Tech Stack).
> **Skill Wajib:** Baca dan terapkan `.agents/skills/senior-backend-dev/SKILL.md` dan `.agents/skills/senior-frontend/SKILL.md` (khusus hygiene dependensi `package.json`, konfigurasi Vite bundle terpisah, dan performa — **tetap gunakan stack PRD Laravel Blade + Tailwind + Alpine.js + Chart.js, JANGAN scaffold React/Next.js**).

---

## Prompt Siap Pakai

```markdown
Kamu adalah Senior Full-Stack Laravel Engineer. Sebelum memulai:
1. Baca `documentation/PRD-lapas-humas.md` untuk memahami arsitektur proyek **Portal Dokumentasi Publik Lapas Perempuan Semarang**.
2. Baca `.agents/skills/senior-backend-dev/SKILL.md` (prinsip *Correctness first*, *Explicit over clever*, *Design for failure*, *Smallest surface area*, *Boring battle-tested technology*, *Automation is a feature*) dan `.agents/skills/senior-frontend/SKILL.md` (khusus hygiene dependensi npm & pemisahan bundle Vite agar halaman publik tetap sangat ringan; **jangan** memakai scaffolder React/Next.js).

### Tujuan Task
Menginisialisasi proyek **Laravel 12** di direktori workspace `c:\xampp\htdocs\lapas-humas` secara bersih tanpa menimpa folder `documentation/`, `task/`, `.agents/`, dan `.git/`, serta menyiapkan seluruh konfigurasi dasar dan library resmi sesuai PRD.

### Ruang Lingkup & Langkah Kerja
1. **Inisialisasi Laravel 12**
   - Pastikan proyek Laravel 12 terpasang di root workspace `c:\xampp\htdocs\lapas-humas` (jaga agar folder `documentation/`, `task/`, dan `.agents/` tetap aman).
   - Verifikasi versi PHP, Composer, ekstensi PHP yang wajib aktif untuk pemrosesan gambar WebP (`gd` atau `imagick`, `fileinfo`, `mbstring`, `pdo_mysql`).

2. **Konfigurasi Environment (`.env` & `config/app.php`)**
   - Atur `APP_NAME="Portal Dokumentasi Lapas Perempuan Semarang"`.
   - Atur `APP_TIMEZONE=Asia/Jakarta`, `APP_LOCALE=id`, `APP_FALLBACK_LOCALE=id`.
   - Konfigurasi koneksi database MySQL untuk XAMPP lokal (`DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_DATABASE=lapas_humas`, `DB_USERNAME=root`, `DB_PASSWORD=`).
   - Pastikan `FILESYSTEM_DISK=public` atau disk `public` siap digunakan dan jalankan `php artisan storage:link`.
   - Perbarui `.env.example` agar mencerminkan konfigurasi proyek secara akurat (tanpa kredensial rahasia).

3. **Instalasi Package Backend & Frontend**
   - **Backend:** Pasang `intervention/image` (versi terbaru yang kompatibel dengan Laravel 12) untuk kebutuhan resize gambar, konversi WebP, dan penghapusan metadata EXIF.
   - **Frontend (NPM + Vite):** Pasang dan konfigurasi:
     - **Tailwind CSS** (beserta plugin `@tailwindcss/forms` & `@tailwindcss/typography` jika relevan)
     - **Alpine.js** (`alpinejs`)
     - **Chart.js** (`chart.js`)
   - Pastikan `resources/js/app.js` menginisialisasi **Alpine.js** secara ringan untuk publik & admin, dan pisahkan entry **`resources/js/admin-charts.js`** di `vite.config.js` untuk **Chart.js** agar halaman publik tidak ikut mengunduh bundle Chart.js (sesuai prinsip bundle hygiene `senior-frontend`).
   - Pastikan `resources/css/app.css` mengimpor Tailwind CSS.

4. **Struktur Direktori & Fondasi Kode**
   - Siapkan struktur folder yang rapi dan mudah dipelihara:
     - `app/Services/` (siapkan class dasar `SiteSettingService` dan `ImageService` sebagai struktur awal)
     - `app/Helpers/` (siapkan helper global seperti `site_setting($key, $default = null)` yang terdaftar di `composer.json` autoload `files`, atau via service container)
     - `resources/views/layouts/`, `resources/views/components/`, `resources/views/public/`, `resources/views/admin/`
   - Pastikan `npm run build` dan `php artisan about` berjalan sukses tanpa error.

### Batasan & Standar Kualitas
- Jangan menghapus atau memodifikasi file di dalam `documentation/` dan `task/`.
- Jangan menginstal starter kit autentikasi publik yang membawa fitur registrasi publik terbuka (registrasi publik dilarang sesuai FR-09).
- Pastikan konfigurasi upload PHP/Laravel mendokumentasikan kebutuhan batas unggahan foto minimal 10 MB per file.

### Kriteria Selesai (Definition of Done)
- [ ] Laravel 12 berjalan normal (`php artisan --version` & `php artisan about` berhasil).
- [ ] Koneksi MySQL ke database `lapas_humas` berhasil diverifikasi.
- [ ] `intervention/image` terpasang dan driver GD/Imagick mendukung format WebP.
- [ ] Tailwind CSS, Alpine.js, dan Chart.js terpasang dan `npm run build` sukses tanpa error.
- [ ] Symlink `public/storage` terbentuk (`php artisan storage:link`).
- [ ] Struktur folder `Services`, `Helpers`, dan `views` sudah rapi dan siap untuk Task 02.
```
