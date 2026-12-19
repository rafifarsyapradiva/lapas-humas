# Product Requirements Document (PRD)

Dokumen **Product Requirements Document (PRD)** sebagai acuan desain, pengembangan, maupun instruksi pengembangan untuk membangun website landing page publik dokumentasi **Lapas Perempuan Semarang**.

| Atribut | Detail |
| --- | --- |
| **Nama Proyek** | Portal Dokumentasi Publik Lapas Perempuan Semarang (working title) |
| **Tipe Produk** | Website Portal Dokumentasi Publik Dinamis (Full CRUD + Admin CMS) |
| **Akun Instagram Terkait** | `@lapasperempuansemarang` |
| **Akses Publik** | Terbuka untuk umum (tanpa login), seluruh konten dirender dinamis dari database |
| **Tech Stack** | Laravel 12, Blade, Tailwind CSS, Alpine.js, Chart.js, MySQL (phpMyAdmin) |
| **Versi Dokumen** | v1.3 (Pembaruan Tipografi Plus Jakarta Sans) |
| **Tanggal** | 19 Desember 2026 |

---

## 1. Ringkasan Proyek & Latar Belakang

Website ini berfungsi sebagai **etalase dokumentasi publik satu pintu** untuk menampilkan karya visual terkait kegiatan di dalam Lapas Perempuan Semarang dalam tampilan yang rapi, cepat diakses, dan mudah dijelajahi. Berbeda dengan media sosial yang membuat dokumentasi acara lama tenggelam di urutan feed, website ini mengelompokkan aset ke dalam tiga pilar utama:

1. **Galeri Foto Dokumentasi Acara** yang tertata rapi per album/kegiatan.
2. **Sorotan Postingan Instagram (`@lapasperempuansemarang`)** yang terkurasi dan terhubung langsung ke postingan asli.
3. **Galeri Video Karya Kreator** yang menampilkan video profil, liputan kegiatan, atau konten visual hasil produksi sendiri.

Arah visual yang disarankan adalah **editorial modern, bersih, dan foto-sentris** dengan ruang kosong yang lega, tipografi **Plus Jakarta Sans** di seluruh website (portal publik, panel admin, halaman login, halaman error, dan grafik Chart.js), serta palet warna tenang dan formal (misalnya biru tua navy, abu hangat/putih bersih, dan aksen emas atau teal lembut) agar foto dan video menjadi pusat perhatian tanpa terganggu ornamen dekoratif berlebihan.

> **Prinsip Sistem Dinamis (Zero Hardcoded Content):** Seluruh konten yang tampil di halaman publik—mulai dari teks & gambar Hero, kategori kegiatan, album & foto, highlight Instagram, galeri video, statistik ringkas, hingga informasi Tentang & Footer—bersifat **100% dinamis** dari database MySQL dan dapat dikelola penuh melalui operasi **CRUD (Create, Read, Update, Delete)** di Panel Admin Laravel tanpa menyentuh kode sumber.

---

## 2. Tujuan Produk & Indikator Keberhasilan

### Tujuan Utama

* Memberikan akses publik yang mudah untuk melihat dokumentasi kegiatan dan karya video tanpa harus mencari satu per satu di media sosial.
* Menyediakan arsip foto terstruktur per acara agar mudah dibagikan lewat tautan langsung (misalnya melalui WhatsApp atau bio Instagram).
* Membangun tampilan presentasi visual yang profesional, kredibel, dan menghormati etika publikasi di lingkungan pemasyarakatan.
* Memudahkan pemilik website memperbarui foto, tautan Instagram, dan video baru lewat panel admin sederhana tanpa mengedit kode.

### Target Indikator Keberhasilan (Estimasi Awal)

* **Performa Muat Halaman:** Target waktu muat konten utama (LCP) di bawah sekitar 2,5 detik pada koneksi seluler 4G melalui optimasi gambar dan pemuatan bertahap.
* **Kenyamanan Perangkat Seluler:** Seluruh grid foto, lightbox, dan pemutar video berjalan mulus di layar smartphone (mengingat sebagian besar trafik tautan bio media sosial biasanya berasal dari perangkat mobile).
* **Kemudahan Kelola Konten:** Admin dapat membuat satu album baru dan mengunggah sekitar 15 sampai 30 foto dalam waktu di bawah ~5 menit.
* **Keterlibatan Pengunjung:** Pengunjung membuka minimal 1 album foto atau memutar 1 video, atau mengklik tautan menuju `@lapasperempuansemarang`.

---

## 3. Target Audiens & Persona

| Persona | Kebutuhan Utama | Konteks Akses |
| --- | --- | --- |
| **Publik Umum & Keluarga WBP** | Melihat dokumentasi kegiatan pembinaan secara transparan, cepat, dan mudah dipahami. | Umumnya membuka lewat HP dari tautan WhatsApp atau bio Instagram. |
| **Mitra, Media & Instansi Terkait** | Menemukan arsip visual kegiatan tertentu, melihat profil karya video, dan memverifikasi tautan kanal resmi. | Campuran desktop dan mobile, butuh tampilan rapi dan informasi tanggal/konteks acara yang jelas. |
| **Admin / Kreator Website** | Mengunggah foto acara secara massal, memilih postingan Instagram untuk ditampilkan, menambah video, dan menyembunyikan konten yang belum disetujui tayang. | Desktop / laptop lewat panel admin privat. |

---

## 4. Arsitektur Informasi & Urutan Section Landing Page

Seluruh pengalaman publik terpusat dalam satu landing page yang mengalir logis, ditambah halaman/modal detail untuk album foto agar halaman utama tetap ringan.

1. **Header / Sticky Navigation Bar**
   * Nama/logo website di kiri.
   * Tautan menu singkat: `Beranda`, `Foto Acara`, `Instagram`, `Video`, dan `Tentang`.
   * Tombol aksi kecil di kanan: `Ikuti Instagram` (mengarah ke profil resmi).

2. **Hero Section**
   * Foto dokumentasi unggulan sebagai latar/visual utama (atau kolase editorial 2 sampai 3 foto terbaik) dengan kontras teks yang jelas.
   * Judul ringkas, deskripsi 1 sampai 2 kalimat yang menjelaskan isi website.
   * Dua tombol aksi: **Lihat Dokumentasi Foto** (primer, scroll ke galeri foto) dan **Tonton Galeri Video** (sekunder, scroll ke section video).

3. **Pita Ringkasan Statistik (Dinamis)**
   * Angka ringkas yang dihitung otomatis dari database, misalnya jumlah album acara, total foto terpublikasi, dan jumlah video karya.

4. **Section Utama 1: Dokumentasi Foto Acara**
   * Bar filter kategori kegiatan (contoh: `Semua`, `Pembinaan`, `Kunjungan`, `Hari Besar`, `Kesenian & Karya`, `Lainnya` - dapat disesuaikan di admin).
   * Grid kartu album acara (berisi foto sampul, judul acara, tanggal pelaksanaan, kategori, dan jumlah foto).
   * Klik kartu membuka halaman detail album (`/galeri/{slug}`) atau modal galeri penuh yang berisi deskripsi singkat acara, kredit fotografer, seluruh foto dalam grid masonry/rapi, serta **lightbox** untuk memperbesar foto dan geser kiri/kanan.

5. **Section Utama 2: Highlight Instagram `@lapasperempuansemarang`**
   * Header section dengan nama akun, deskripsi singkat, dan tombol **Buka Profil Instagram**.
   * Grid 6 sampai 9 postingan terkurasi (rasio persegi/4:5 konsisten seperti feed Instagram) dengan indikator jenis konten (`Post`, `Carousel`, `Reels`), potongan caption singkat, tanggal, dan tautan **Lihat di Instagram**.
   * Opsi interaksi: klik kartu bisa menampilkan pratinjau/modal embed postingan atau langsung membuka tab baru ke Instagram.

6. **Section Utama 3: Galeri Video Karya Saya**
   * **1 Video Unggulan (Featured Video)** berukuran besar di bagian atas dengan sinopsis singkat, durasi, tanggal rilis, dan peran kreator (misalnya: Videografer, Editor, Colorist).
   * **Daftar Video Lainnya** di bawahnya dalam grid 2 sampai 3 kolom (menggunakan thumbnail ringan yang baru memuat pemutar video saat diklik).
   * Filter opsional berdasarkan jenis video (misalnya: `Dokumenter`, `Aftermovie`, `Reels/Short`, `Profil`).

7. **Section Tentang Website & Catatan Publikasi**
   * Penjelasan singkat tujuan website sebagai dokumentasi visual publik, kredit pembuat/pengelola, serta catatan resmi mengenai status situs (apakah portal portofolio dokumentasi pribadi/independen atau bekerja sama dengan humas instansi) dan izin publikasi.

8. **Footer**
   * Tautan navigasi ulang ke setiap section, tautan akun `@lapasperempuansemarang`, kontak kreator/admin jika publik ingin bertanya terkait dokumentasi, dan baris hak cipta.

---

## 5. Kebutuhan Fungsional

Prioritas dibagi menjadi **P0 (Wajib untuk MVP)**, **P1 (Disarankan)**, dan **P2 (Pengembangan Lanjutan)**.

### A. Sisi Publik (Frontend)

| ID | Fitur | Deskripsi Fungsional | Prioritas |
| --- | --- | --- | --- |
| **FR-01** | Navigasi & Hero Dinamis | Menampilkan menu responsif (hamburger menu di mobile), gambar hero, judul, subjudul, dan CTA yang bisa diubah dari panel admin. | P0 |
| **FR-02** | Daftar Album & Filter Kategori | Menampilkan album foto terbaru terlebih dahulu, dengan filter kategori dan tombol *Muat Lebih Banyak* (pagination) agar halaman awal tidak berat. | P0 |
| **FR-03** | Detail Album & Lightbox | Setiap album menampilkan keterangan acara, tanggal, dan foto yang dapat diperbesar (support tombol panah keyboard, tombol tutup `Esc`, serta swipe di layar sentuh). | P0 |
| **FR-04** | Feed Highlight Instagram | Menampilkan postingan Instagram terpilih dengan gambar pratinjau rapi, badge jenis postingan, cuplikan caption, dan tombol menuju URL Instagram asli. | P0 |
| **FR-05** | Galeri Video dengan *Facade Player* | Menampilkan 1 video unggulan dan grid video lainnya; iframe pemutar baru dimuat ketika tombol *Play* diklik agar loading awal tetap cepat. | P0 |
| **FR-06** | Pratinjau Berbagi (SEO & Open Graph) | Meta tag `og:title`, `og:description`, dan `og:image` otomatis terisi pada beranda dan tiap halaman album agar tautan tampil menarik saat dibagikan ke WhatsApp. | P1 |
| **FR-07** | Pencarian Acara & Bagikan Tautan | Kolom pencarian judul/deskripsi acara di halaman arsip foto serta tombol *Salin Tautan Album*. | P1 |
| **FR-08** | Modal Embed Instagram Langsung | Pilihan untuk melihat pratinjau postingan IG langsung di dalam modal halaman tanpa meninggalkan website (dengan fallback link ke IG jika diblokir browser). | P2 |

### B. Sisi Pengelolaan (Admin CMS Privat)

| ID | Fitur | Deskripsi Fungsional | Prioritas |
| --- | --- | --- | --- |
| **FR-09** | Autentikasi & Akun Admin Aman | Halaman login terproteksi (tanpa registrasi publik), pembatasan percobaan login (*rate limiting*), serta fitur ubah profil & ganti password admin. | P0 |
| **FR-10** | CRUD Kategori Kegiatan | Tambah, lihat, ubah, dan hapus kategori acara secara dinamis (nama, slug otomatis, deskripsi singkat, urutan tampil) sehingga filter di halaman publik otomatis menyesuaikan. | P0 |
| **FR-11** | CRUD Album & Multi-Upload Foto | Tambah/lihat/ubah/hapus album, unggah banyak foto sekaligus (drag & drop), atur foto sampul, edit caption singkat & `alt text`, atur urutan tampil, serta hapus file fisik otomatis dari storage saat data dihapus. | P0 |
| **FR-12** | Konversi & Optimasi Gambar Otomatis | Sistem otomatis membuat ukuran thumbnail grid, ukuran tampilan lightbox, dan konversi ke format WebP untuk menghemat penyimpanan serta mempercepat akses. | P0 |
| **FR-13** | Status Publikasi & Checklist Izin | Setiap album, foto, highlight Instagram, dan video memiliki status `Draft` atau `Publik` plus kotak centang konfirmasi bahwa konten sudah layak/diizinkan tayang sebelum dipublikasikan. | P0 |
| **FR-14** | CRUD Highlight Instagram | Tambah/lihat/ubah/hapus postingan highlight: tempel URL postingan Instagram, pilih tipe (`Post`/`Reels`/`Carousel`), input caption ringkas, tanggal, urutan tampil, serta unggah thumbnail lokal agar tampilan tidak pernah rusak. | P0 |
| **FR-15** | CRUD Galeri Video | Tambah/lihat/ubah/hapus video: judul, URL embed/sumber video (misalnya YouTube Public/Unlisted atau platform streaming lain), thumbnail kustom, kategori video, durasi, peran kreator, dan toggle `Video Unggulan`. | P0 |
| **FR-16** | CRUD Pengaturan Umum Landing Page | Form dinamis untuk mengubah teks Hero, gambar Hero, mode statistik (hitung otomatis dari DB atau override manual), tautan akun sosial media, teks bagian *Tentang*, kontak admin, serta disclaimer footer tanpa menyentuh kode. | P0 |
| **FR-17** | Pencarian, Filter & Pagination Admin | Setiap tabel daftar CRUD di panel admin dilengkapi pencarian data, filter status (`Semua`/`Publik`/`Draft`), filter kategori, dan pagination agar pengelolaan data tetap cepat saat arsip membesar. | P1 |
| **FR-18** | Dashboard Statistik & Grafik | Panel admin menampilkan ringkasan metrik dinamis dan grafik interaktif berbasis **Chart.js** (distribusi album/foto per kategori, tren publikasi bulanan, serta metrik kunjungan di fase lanjutan). | P1 |

---

## 6. Alur Pengguna Utama

### Alur 1: Pengunjung Publik Menjelajahi Dokumentasi

1. Pengunjung membuka tautan website dari bio Instagram atau pesan WhatsApp.
2. Halaman Hero terbuka cepat, menampilkan konteks visual dan tombol navigasi utama.
3. Pengunjung menggulir ke **Dokumentasi Foto Acara**, memilih kategori atau mengklik salah satu album, lalu menelusuri foto melalui *lightbox*.
4. Pengunjung melanjutkan ke **Highlight Instagram** dan mengklik salah satu postingan untuk melihat unggahan asli di `@lapasperempuansemarang`.
5. Pengunjung memutar **Video Unggulan** atau video lain langsung di galeri video.

### Alur 2: Admin Menambah Album Dokumentasi Baru

1. Admin masuk ke panel admin (`/admin`).
2. Admin membuat album baru (judul, tanggal acara, kategori, deskripsi singkat).
3. Admin mengunggah kumpulan foto acara; sistem otomatis membuat versi WebP ringan untuk grid dan lightbox.
4. Admin meninjau foto untuk memastikan tidak ada informasi sensitif atau foto tanpa izin publikasi, lalu mencentang konfirmasi kelayakan tayang.
5. Admin mengubah status dari `Draft` menjadi `Publik`, sehingga album langsung muncul di landing page.

---

## 7. Arsitektur Teknis, Tech Stack & Strategi Media

Untuk implementasi yang praktis, mudah dirawat, dan hemat biaya hosting (misalnya shared hosting seperti Hostinger maupun lingkungan lokal XAMPP), berikut adalah **tech stack resmi** yang digunakan dalam pengembangan sistem ini:

### Spesifikasi Tech Stack

| Lapisan (Layer) | Teknologi yang Digunakan | Peran & Alasan Pemilihan |
| --- | --- | --- |
| **Backend** | **Laravel 12** | Framework PHP modern untuk routing, autentikasi admin, manajemen CRUD, validasi upload, pemrosesan gambar, serta arsitektur MVC yang terstruktur. |
| **Frontend & Templating** | **Laravel Blade + Tailwind CSS** | Rendering halaman server-side (SSR) yang cepat dan SEO-friendly dengan Blade, dipadukan dengan utility-first styling Tailwind CSS untuk desain editorial responsif. |
| **Database** | **MySQL (via phpMyAdmin)** | Penyimpanan relasional untuk data album, foto, highlight Instagram, video, kategori, dan pengaturan situs; mudah dikelola secara visual menggunakan phpMyAdmin. |
| **Interaktivitas & Animasi** | **Alpine.js** | Library JS ringan langsung di dalam template Blade untuk animasi transisi UI, menu mobile, filter kategori dinamis, modal, dan interaksi lightbox tanpa build SPA yang berat. |
| **Visualisasi Data (Grafik)** | **Chart.js** | Library grafik interaktif untuk menampilkan visualisasi data statistik pada Dashboard Admin (seperti distribusi konten per kategori, tren publikasi bulanan, dan statistik kunjungan). |

### Pendekatan Komponen & Media

| Komponen / Kebutuhan | Pendekatan yang Disarankan | Alasan Praktis |
| --- | --- | --- |
| **Pemrosesan Gambar** | Library image processing server (seperti Intervention Image di Laravel) | Otomatis resize, konversi WebP, dan hapus metadata EXIF saat upload foto. |
| **Lightbox & Animasi UI** | **Alpine.js** (transisi & kontrol state) + library lightbox opsional (misalnya GLightbox atau PhotoSwipe) | Ringan, terintegrasi langsung dengan Blade, mendukung navigasi sentuh di HP, dan menjaga animasi tetap halus. |
| **Grafik & Statistik** | **Chart.js** dengan data JSON dari controller Laravel | Ringan, responsif, dan mudah diintegrasikan dengan dashboard admin Blade + Tailwind CSS. |
| **Penyimpanan Video** | Embed platform eksternal (YouTube Public/Unlisted, Vimeo, atau cloud CDN video) | Menghindari file MP4 berukuran besar menguras kapasitas dan bandwidth shared hosting. |
| **Integrasi Instagram** | **Hybrid terkurasi** (thumbnail tersimpan lokal + URL asli + opsi embed) | Jauh lebih stabil dibanding mengambil data live dari Instagram di setiap kunjungan. |

### Catatan Kritis: Strategi Integrasi Instagram

Mengandalkan pengambilan otomatis langsung dari API atau embedding pihak ketiga Instagram pada setiap kunjungan berisiko menyebabkan halaman lambat, token kedaluwarsa, terkena batas permintaan (*rate limit*), atau gambar gagal dimuat saat kebijakan platform berubah. Pendekatan yang paling tahan gangguan untuk MVP adalah:

* **Model Kurasi di Admin (Direkomendasikan untuk P0):** Admin menginput tautan postingan asli, caption pendek, tipe konten, dan gambar cover lokal (rasio seragam). Tampilan grid dijamin rapi, cepat, dan tidak pernah blank.
* **Sinkronisasi Terjadwal / Widget Resmi (Opsional P2):** Jika suatu saat dibutuhkan otomatisasi penuh, gunakan integrasi terjadwal (*cronjob* dengan cache lokal) atau layanan widget resmi agar website tetap menyimpan salinan data cadangan jika koneksi ke Instagram sedang gagal.

### Catatan Kritis: Optimasi Foto & Video

* Batasi unggahan foto di sisi admin misalnya maksimal 10 MB per file sebelum diproses, lalu hasil simpan untuk publik diubah menjadi:
  * **Thumbnail Grid:** lebar sekitar 600 sampai 800 px (WebP, target ukuran sekitar 40 sampai 120 KB).
  * **Tampilan Lightbox:** lebar sekitar 1400 sampai 1600 px (WebP, target ukuran sekitar 150 sampai 350 KB).
* Terapkan atribut `loading="lazy"` pada semua foto di luar layar pertama (*below the fold*).
* Untuk video, gunakan *facade thumbnail* (gambar pratinjau ringan + tombol Play); elemen `iframe` pemutar video baru disuntikkan ke halaman ketika diklik pengunjung.

---

## 8. Rancangan Sistem Dinamis, Modul CRUD & Skema Database

Untuk memastikan seluruh website berjalan dinamis berbasis database MySQL, berikut adalah pemetaan modul CRUD, rancangan tabel utama, serta struktur routing Laravel yang menjadi acuan implementasi.

### A. Matriks Modul CRUD Panel Admin

| Modul | Create | Read | Update | Delete | Catatan Operasional |
| --- | --- | --- | --- | --- | --- |
| **Kategori Kegiatan** | Tambah kategori baru + auto-generate `slug` | Daftar kategori + jumlah album terkait | Ubah nama, `slug`, urutan tampil | Hapus kategori (dicegah/diperingatkan jika masih dipakai album) | Mengendalikan tab filter di landing page. |
| **Album Dokumentasi** | Buat album (judul, tanggal, kategori, deskripsi, kredit, status) | Tabel album + pencarian, filter kategori/status, pagination | Edit metadata album, ganti foto sampul, toggle `Draft`/`Publik` | Hapus album beserta seluruh file foto WebP terkait di storage | Wajib centang konfirmasi izin publikasi sebelum tayang `Publik`. |
| **Foto Galeri (per Album)** | Multi-upload drag & drop + auto-konversi WebP & hapus EXIF | Grid foto dalam halaman edit album | Edit `caption`, `alt_text`, urutan tampil (`sort_order`), set sebagai sampul | Hapus satuan/massal foto + hapus file WebP fisik dari storage | Mendukung *bulk delete* dan *reorder*. |
| **Highlight Instagram** | Input URL postingan, tipe, caption, tanggal, upload thumbnail | Daftar highlight dengan pratinjau thumbnail & status | Edit data, ganti thumbnail, ubah urutan, toggle `Draft`/`Publik` | Hapus data highlight beserta thumbnail lokalnya | Maksimal 6–9 item terbaru/terurut tampil di landing page. |
| **Galeri Video** | Tambah video (judul, tipe, URL embed, durasi, peran kreator, thumbnail) | Daftar video + status `Unggulan` & `Publik`/`Draft` | Edit metadata video, ganti thumbnail, set/unset `Video Unggulan` | Hapus video beserta file thumbnail kustomnya | Hanya 1 video aktif sebagai `Video Unggulan` utama di atas grid. |
| **Pengaturan Situs (`Site Settings`)** | Seeder default awal saat instalasi | Form terkelompok (Hero, Tentang, Sosial Media, Kontak, SEO) | Update teks, gambar Hero/About, dan toggle mode statistik | Reset ke nilai default (opsional) | Disimpan dalam pasangan `key`-`value` agar fleksibel dan mudah di-cache. |

### B. Rancangan Skema Database MySQL (Core Tables)

| Nama Tabel | Kolom Utama & Relasi | Fungsi |
| --- | --- | --- |
| `users` | `id`, `name`, `email`, `password`, `remember_token`, timestamps | Akun autentikasi admin CMS. |
| `categories` | `id`, `name`, `slug` (unique), `sort_order`, timestamps | Kategori dinamis untuk album dokumentasi. |
| `albums` | `id`, `category_id` (FK -> `categories.id`), `title`, `slug` (unique), `event_date`, `description`, `photographer`, `cover_photo_path`, `status` (`draft`/`published`), `is_cleared_for_public` (boolean), timestamps | Data induk setiap album acara. |
| `photos` | `id`, `album_id` (FK -> `albums.id` cascade), `thumb_path`, `large_path`, `caption`, `alt_text`, `sort_order`, timestamps | Menyimpan path gambar WebP hasil optimasi per album. |
| `instagram_highlights` | `id`, `post_url`, `post_type` (`post`/`carousel`/`reels`), `caption`, `thumbnail_path`, `posted_at`, `sort_order`, `status`, timestamps | Kurasi postingan `@lapasperempuansemarang`. |
| `videos` | `id`, `title`, `slug`, `category_label`, `embed_url`, `thumbnail_path`, `duration`, `creator_role`, `synopsis`, `is_featured` (boolean), `status`, timestamps | Daftar karya video & penanda video unggulan. |
| `site_settings` | `id`, `key` (unique), `value` (text/nullable), `group`, timestamps | Menyimpan konfigurasi dinamis landing page (Hero, Tentang, Footer, Kontak, SEO). |

### C. Struktur Routing Utama (Laravel)

* **Sisi Publik (Read Dinamis):**
  * `GET /` — Landing page dinamis (Hero, Statistik, Album Terbaru + Filter Kategori, Highlight Instagram, Galeri Video, Tentang, Footer).
  * `GET /galeri` — Halaman arsip album lengkap dengan pencarian, filter kategori, dan pagination.
  * `GET /galeri/{slug}` — Halaman detail album + grid foto + lightbox.
* **Sisi Admin (Protected Auth Middleware):**
  * `GET/POST /admin/login`, `POST /admin/logout` — Autentikasi admin.
  * `GET /admin/dashboard` — Ringkasan metrik dinamis & grafik **Chart.js**.
  * `Resource /admin/categories` — CRUD Kategori Kegiatan.
  * `Resource /admin/albums` — CRUD Album Dokumentasi + manajemen multi-upload & urutan foto (`POST /admin/albums/{album}/photos`, `PATCH /admin/photos/{photo}`, `DELETE /admin/photos/{photo}`).
  * `Resource /admin/instagram` — CRUD Highlight Instagram.
  * `Resource /admin/videos` — CRUD Galeri Video.
  * `GET/PUT /admin/settings` — Pengaturan Umum Landing Page (`site_settings`).
  * `GET/PUT /admin/profile` — Pengaturan profil & ubah password admin.

---

## 9. Kebutuhan Non-Fungsional & Etika Publikasi Pemasyarakatan

Bagian ini krusial karena subjek dokumentasi berada di lingkungan lembaga pemasyarakatan:

* **Privasi & Persetujuan Publikasi:** Setiap foto dan video yang diunggah wajib melewati pengecekan izin publikasi dari pihak terkait (humas/pejabat Lapas Perempuan Semarang) serta memperhatikan privasi Warga Binaan Pemasyarakatan (WBP) apabila terdapat individu yang tidak boleh atau tidak berkenan ditampilkan secara jelas.
* **Keamanan Fasilitas:** Kurasi visual perlu memastikan foto/video tidak menyoroti detail keamanan sensitif (misalnya sudut pengamanan terbatas, sistem kunci/gembok secara detail, titik kamera keamanan, jalur evakuasi internal, atau dokumen identitas pribadi).
* **Pembersihan Metadata EXIF:** Saat sistem memproses foto unggahan, hapus metadata EXIF (seperti koordinat GPS kamera atau detail perangkat) untuk menjaga privasi dan keamanan file publik.
* **Kejelasan Status & Disclaimer:** Cantumkan pernyataan ringkas di bagian *Tentang* atau footer yang menjelaskan sifat situs (misalnya apakah situs portofolio dokumentasi pribadi yang menyoroti karya/dokumentasi atau portal yang dikelola bersama instansi), lengkap dengan atribusi ke akun resmi `@lapasperempuansemarang`.
* **Keamanan Aplikasi Web:** Terapkan proteksi CSRF standar, validasi ketat ekstensi dan MIME type file unggahan, sanitasi URL embed (hanya izinkan domain video yang terdaftar di whitelist seperti YouTube/Vimeo agar terhindar dari injeksi skrip), enkripsi password admin, dan HTTPS wajib.
* **Aksesibilitas Dasar:** Kontras warna teks memenuhi keterbacaan standar, seluruh foto memiliki teks alternatif (`alt text`) deskriptif, dan tombol navigasi/lightbox dapat diakses menggunakan keyboard.
* **Proteksi Ringan Aset Karya (Opsional):** Jika dibutuhkan untuk mencegah penyalahgunaan foto, pertimbangkan watermark teks tipis semi-transparan di sudut bawah foto saat proses resize di server.

---

## 10. Roadmap Pengembangan

### Fase 1: Peluncuran Awal (MVP — Full Dinamis CRUD)

* Setup database MySQL (migrations & seeder default `site_settings`, kategori awal, dan akun admin).
* Landing page publik 100% dinamis & responsif (Hero, Statistik otomatis, Foto Acara, Highlight Instagram, Galeri Video, Tentang, Footer).
* Halaman arsip & detail album (`/galeri`, `/galeri/{slug}`) + lightbox foto (desktop & mobile).
* Admin CMS lengkap berbasis CRUD untuk Kategori, Album & Foto (multi-upload + auto WebP + hapus file fisik + status Draft/Publik), Highlight Instagram, Galeri Video, serta Pengaturan Situs.
* Pengaturan dasar SEO/Open Graph dan optimasi *lazy load*.

### Fase 2: Peningkatan & Otomasi

* Kolom pencarian acara dan fitur bagikan tautan langsung per foto/album.
* Watermark otomatis opsional saat unggah foto.
* Pratinjau modal embed postingan Instagram langsung di halaman (dengan fallback tautan eksternal).
* Analitik sederhana kunjungan dan visualisasi statistik di dashboard admin menggunakan **Chart.js** (misalnya album terpopuler, tren publikasi, dan klik menuju Instagram).

---

## 11. Pertanyaan Terbuka Sebelum Mulai Coding

Beberapa hal berikut sebaiknya dipastikan sebelum masuk ke tahap desain UI dan pembuatan database:

1. **Status Kepemilikan Website:** Apakah website ini diposisikan sebagai **portofolio dokumentasi karya pribadi** (Anda sebagai pembuat foto/video) atau **website informasi publik resmi** atas nama instansi? (Menentukan nada teks, logo yang boleh dipakai, dan isi disclaimer.)
2. **Sumber Video Utama:** Video karya saat ini paling banyak disimpan di mana (YouTube, Google Drive, Instagram Reels, atau file MP4 lokal)?
3. **Kebutuhan Watermark & Hak Unduh:** Apakah foto di galeri perlu diberi watermark otomatis saat tampil di publik, atau cukup dibiarkan bersih tanpa watermark?
4. **Domain & Kapasitas Hosting:** Apakah sudah ada domain khusus dan perkiraan berapa banyak album/foto yang akan diunggah per bulan?
