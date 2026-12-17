# Task 04 — Autentikasi Admin Aman, Profil Admin & Dashboard Statistik (Chart.js)

> **Tahap:** 4 dari 10 (Admin Core & Analytics)
> **Prasyarat:** Task 01, 02, dan 03 selesai.
> **Acuan Utama:** `documentation/PRD-lapas-humas.md` (FR-09, FR-18, Bagian 8C, Bagian 9).
> **Skill Wajib:** Baca dan terapkan `.agents/skills/senior-backend-dev/SKILL.md` (autentikasi aman, rate limiting, validasi fail-fast, optimasi query), `.agents/skills/design-taste-frontend/SKILL.md` (tampilan halaman login & dashboard yang bersih, konsisten, anti-slop), dan `.agents/skills/senior-frontend/SKILL.md` (aksesibilitas form & pemuatan bundle Chart.js khusus halaman dashboard admin).

---

## Prompt Siap Pakai

```markdown
Kamu adalah Senior Full-Stack Laravel Engineer. Sebelum memulai:
1. Baca `.agents/skills/senior-backend-dev/SKILL.md`, `.agents/skills/design-taste-frontend/SKILL.md`, dan `.agents/skills/senior-frontend/SKILL.md` (terapkan praktik terbaik aksesibilitas form/label/error `aria-describedby` dan muat `resources/js/admin-charts.js` khusus di halaman dashboard admin agar bundle publik tetap bersih).
2. Baca `documentation/PRD-lapas-humas.md` khususnya **FR-09**, **FR-18**, dan **Bagian 8C (Struktur Routing Admin)**.

### Tujuan Task
Membangun sistem autentikasi panel admin yang privat & aman (tanpa registrasi publik), halaman kelola profil & ubah password admin, serta halaman **Dashboard Admin** berisi metrik statistik dinamis dan visualisasi grafik interaktif menggunakan **Chart.js**.

### Ruang Lingkup & Langkah Kerja
1. **Autentikasi Admin Privat (`FR-09`)**
   - Buat routing:
     - `GET /admin/login` (middleware `guest`) -> menampilkan halaman login khusus admin dengan estetika editorial navy yang bersih.
     - `POST /admin/login` (middleware `guest` + rate limiting, misal maks 5 percobaan per menit per email+IP menggunakan Laravel `RateLimiter`).
     - `POST /admin/logout` (middleware `auth`) -> invalidate session, regenerate CSRF token, redirect ke `/admin/login`.
     - Redirect `/admin` otomatis ke `/admin/dashboard` jika sudah login, atau `/admin/login` jika belum.
   - **Larangan Registrasi Publik:** Pastikan TIDAK ADA route `/register` atau `/admin/register`.
   - Terapkan `session()->regenerate()` setelah login berhasil untuk mencegah session fixation.
   - Tampilkan pesan error login yang informatif namun aman (tidak membocorkan apakah email terdaftar atau tidak, serta tampilkan sisa waktu tunggu saat terkena rate limit).

2. **Profil & Ubah Password Admin (`GET/PUT /admin/profile`)**
   - Buat `Admin\ProfileController` dan Form Request terpisah:
     - Form **Informasi Profil**: ubah `name` dan `email` (validasi unique mengabaikan user saat ini).
     - Form **Ubah Password**: wajib memverifikasi `current_password`, password baru minimal 8 karakter (`Password::defaults()`), dan konfirmasi password.
   - Tampilkan flash notification sukses/error menggunakan komponen alert/toast dari Task 03.
   - **Command Recovery Password Admin (`php artisan admin:reset-password`):** Buat Artisan command `app/Console/Commands/ResetAdminPassword.php` yang interaktif (meminta email admin & password baru dengan konfirmasi, memvalidasi minimal 8 karakter, lalu meng-hash password) sebagai jaring pengaman apabila admin lupa password di lingkungan shared hosting/XAMPP tanpa konfigurasi SMTP.

3. **Dashboard Statistik & Grafik Chart.js (`GET /admin/dashboard` — `FR-18`)**
   - Buat `Admin\DashboardController` yang mengumpulkan data 100% dinamis dari database MySQL:
     - **Kartu Metrik Ringkas:**
       - Total Album (`Publik` vs `Draft`)
       - Total Foto Terpublikasi
       - Total Highlight Instagram (`Publik` vs `Draft`)
       - Total Video Karya (`Publik` vs `Draft`)
     - **Grafik Interaktif Chart.js (minimal 2 grafik utama):**
       1. *Distribusi Album & Foto per Kategori* (Bar / Doughnut Chart) — menggunakan palet warna selaras tema navy/emas/slate.
       2. *Tren Publikasi Bulanan (6 atau 12 bulan terakhir)* (Line / Bar Chart) — menampilkan jumlah album/konten terpublikasi per bulan.
     - **Panel Aktivitas & Aksi Cepat:**
       - Daftar 5 album terbaru lengkap dengan status (`Publik`/`Draft`), indikator izin publikasi, dan tautan edit cepat.
       - Daftar pengingat konten yang masih berstatus `Draft` atau belum dicentang izin publikasinya.
       - Tombol pintas: `+ Buat Album Baru`, `+ Tambah Highlight IG`, `+ Tambah Video`.
   - Kirim data grafik dalam format JSON terstruktur dari controller ke view Blade agar Chart.js merender secara responsif tanpa error saat data masih kosong (0 data).

### Batasan & Standar Kualitas
- Semua route `/admin/*` (kecuali login) WAJIB dilindungi middleware `auth`.
- Gunakan Form Request classes (`LoginRequest`, `UpdateProfileRequest`, `UpdatePasswordRequest`) untuk menjaga controller tetap ramping dan bersih.
- Pastikan tampilan Dashboard tetap rapi saat database belum memiliki album/foto/video (empty state grafik dan tabel ditangani dengan baik).

### Kriteria Selesai (Definition of Done)
- [ ] Akses ke `/admin/dashboard` tanpa login otomatis diarahkan ke `/admin/login`.
- [ ] Login berhasil menggunakan akun hasil `AdminUserSeeder`, dan percobaan login gagal berulang dibatasi oleh rate limiter.
- [ ] Tidak ada halaman/route registrasi publik.
- [ ] Admin dapat memperbarui nama, email, dan mengganti password di `/admin/profile`, serta tersedia command `php artisan admin:reset-password` untuk recovery via CLI.
- [ ] `/admin/dashboard` menampilkan kartu metrik akurat dari MySQL serta 2 grafik interaktif **Chart.js** yang responsif.
```
