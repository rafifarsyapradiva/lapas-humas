<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\InstagramPostType;
use App\Enums\PublishStatus;
use App\Models\Album;
use App\Models\Category;
use App\Models\InstagramHighlight;
use App\Models\Photo;
use App\Models\Video;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Seeder opsional khusus pengembangan & pratinjau lokal.
 * Jalankan manual via: php artisan db:seed --class=DemoContentSeeder
 */
class DemoContentSeeder extends Seeder
{
    public function run(): void
    {
        if (Category::query()->count() === 0) {
            $this->call(CategorySeeder::class);
        }

        $categories = Category::query()->pluck('id', 'slug');
        $disk = (string) config('media.disk', 'public');

        $this->seedAlbumsAndPhotos($categories->all(), $disk);
        $this->seedInstagramHighlights($disk);
        $this->seedVideos($disk);
    }

    /**
     * @param  array<string, int>  $categories
     */
    private function seedAlbumsAndPhotos(array $categories, string $disk): void
    {
        $albums = [
            [
                'slug' => 'pelatihan-batik-tulis-kemandirian-2026',
                'category_slug' => 'kegiatan-kerja',
                'title' => 'Pelatihan Batik Tulis & Kemandirian Warga Binaan',
                'event_date' => '2026-11-18',
                'description' => 'Rangkaian pelatihan membatik tulis dan pewarnaan kain alami bagi Warga Binaan Pemasyarakatan sebagai bekal keterampilan wirausaha mandiri.',
                'photographer' => 'Tim Humas Lapas Perempuan Semarang',
                'status' => PublishStatus::Published,
                'is_cleared_for_public' => true,
                'views_count' => 142,
                'palette' => [[15, 39, 68], [201, 162, 77], [244, 241, 234]],
                'photos' => [
                    ['caption' => 'Sesi pembukaan pelatihan batik tulis bersama instruktur kriya Semarang.', 'alt' => 'Peserta mengikuti arahan instruktur pada sesi pembukaan pelatihan batik tulis'],
                    ['caption' => 'Proses pencantingan motif khas pesisir Jawa Tengah di ruang bimbingan kerja.', 'alt' => 'Proses membatik menggunakan canting di atas kain mori'],
                    ['caption' => 'Tahap pewarnaan kain menggunakan pewarna tekstil ramah lingkungan.', 'alt' => 'Pencelupan kain batik dalam bak pewarnaan'],
                    ['caption' => 'Hasil kain batik siap pamer yang telah melalui kurasi pembina kemandirian.', 'alt' => 'Kain batik tulis hasil karya warga binaan terbentang rapi'],
                ],
            ],
            [
                'slug' => 'kunjungan-kerja-kanwil-kemenkumham-jateng',
                'category_slug' => 'pelantikan',
                'title' => 'Kunjungan Kerja & Monitoring Layanan Publik Kanwil Jateng',
                'event_date' => '2026-10-29',
                'description' => 'Monitoring kualitas pelayanan publik, ruang kunjungan keluarga, serta peninjauan galeri hasil karya pembinaan oleh jajaran Kantor Wilayah Jawa Tengah.',
                'photographer' => 'Seksi Dokumentasi Humas',
                'status' => PublishStatus::Published,
                'is_cleared_for_public' => true,
                'views_count' => 98,
                'palette' => [[24, 54, 86], [71, 108, 138], [238, 242, 246]],
                'photos' => [
                    ['caption' => 'Penyambutan rombongan tim monitoring di halaman depan gedung utama.', 'alt' => 'Jajaran pegawai menyambut kunjungan kerja tim monitoring'],
                    ['caption' => 'Peninjauan area layanan informasi dan loket pendaftaran kunjungan keluarga.', 'alt' => 'Peninjauan meja layanan informasi publik terpadu'],
                    ['caption' => 'Diskusi evaluasi peningkatan standar pelayanan publik bersama pimpinan lapas.', 'alt' => 'Suasana rapat evaluasi pelayanan publik di ruang aula'],
                ],
            ],
            [
                'slug' => 'peringatan-hari-bakti-pemasyarakatan-2026',
                'category_slug' => 'kerohanian',
                'title' => 'Upacara & Tasyakuran Hari Bakti Pemasyarakatan ke-62',
                'event_date' => '2026-04-27',
                'description' => 'Upacara peringatan Hari Bakti Pemasyarakatan ke-62 yang dirangkaikan dengan bakti sosial dan tasyakuran bersama pegawai serta mitra.',
                'photographer' => 'Tim Humas Lapas Perempuan Semarang',
                'status' => PublishStatus::Published,
                'is_cleared_for_public' => true,
                'views_count' => 215,
                'palette' => [[20, 46, 76], [176, 136, 62], [247, 244, 236]],
                'photos' => [
                    ['caption' => 'Barisan peserta upacara Hari Bakti Pemasyarakatan di lapangan utama.', 'alt' => 'Peserta upacara mengenakan seragam dinas berbaris rapi'],
                    ['caption' => 'Pembacaan amanat dan penyerahan penghargaan pegawai berprestasi.', 'alt' => 'Penyerahan piagam penghargaan pada momen upacara'],
                    ['caption' => 'Pemotongan tumpeng tasyakuran bersama jajaran dan tamu undangan.', 'alt' => 'Suasana tasyakuran peringatan Hari Bakti Pemasyarakatan'],
                    ['caption' => 'Penyerahan paket bakti sosial untuk masyarakat sekitar lingkungan lapas.', 'alt' => 'Kegiatan penyerahan bantuan sosial kepada warga sekitar'],
                ],
            ],
            [
                'slug' => 'pameran-produk-unggulan-karya-wbp-semarang',
                'category_slug' => 'kegiatan-kerja',
                'title' => 'Pameran Produk Unggulan & Pentas Seni Karya Warga Binaan',
                'event_date' => '2026-08-21',
                'description' => 'Etalase produk kerajinan tangan, rajutan, busana, dan olahan boga unggulan karya Warga Binaan dalam festival pameran UMKM Kota Semarang.',
                'photographer' => 'Rafif — Tim Kreatif Dokumentasi',
                'status' => PublishStatus::Published,
                'is_cleared_for_public' => true,
                'views_count' => 176,
                'palette' => [[30, 58, 78], [46, 125, 118], [243, 245, 244]],
                'photos' => [
                    ['caption' => 'Stan pameran produk kerajinan tangan dan tas rajut karya warga binaan.', 'alt' => 'Display produk tas rajut dan aksesoris di stan pameran'],
                    ['caption' => 'Pengunjung melihat detail jahitan busana siap pakai hasil bimbingan kerja.', 'alt' => 'Pengunjung pameran mengamati koleksi busana hasil karya'],
                    ['caption' => 'Penampilan ansambel angklung dan paduan suara pada sesi penutupan.', 'alt' => 'Penampilan musik tradisional pada panggung pameran seni'],
                ],
            ],
            [
                'slug' => 'donor-darah-bakti-sosial-pegawai-2026',
                'category_slug' => 'kesehatan',
                'title' => 'Aksi Donor Darah & Bakti Sosial Bersama PMI Kota Semarang',
                'event_date' => '2026-09-14',
                'description' => 'Kegiatan kemanusiaan donor darah rutin pegawai bersama PMI Kota Semarang sebagai wujud kepedulian sosial terhadap ketersediaan stok darah.',
                'photographer' => 'Seksi Dokumentasi Humas',
                'status' => PublishStatus::Published,
                'is_cleared_for_public' => true,
                'views_count' => 64,
                'palette' => [[28, 45, 70], [168, 76, 84], [246, 242, 242]],
                'photos' => [
                    ['caption' => 'Pemeriksaan tekanan darah dan skrining kesehatan awal oleh petugas PMI.', 'alt' => 'Petugas medis PMI memeriksa kondisi kesehatan pendonor'],
                    ['caption' => 'Antusiasme pegawai mengikuti aksi donor darah di aula utama.', 'alt' => 'Pegawai mengikuti proses donor darah dengan pendampingan medis'],
                    ['caption' => 'Foto bersama jajaran pegawai dan tim medis PMI Kota Semarang.', 'alt' => 'Foto dokumentasi bersama setelah aksi donor darah selesai'],
                ],
            ],
            [
                'slug' => 'draft-rapat-koordinasi-internal-akhir-tahun',
                'category_slug' => 'pelantikan',
                'title' => '[Draft] Rapat Koordinasi Evaluasi Program Akhir Tahun',
                'event_date' => '2026-12-10',
                'description' => 'Album contoh berstatus draft dan belum memperoleh checklist izin publik untuk memverifikasi isolasi konten privat.',
                'photographer' => 'Tim Internal',
                'status' => PublishStatus::Draft,
                'is_cleared_for_public' => false,
                'views_count' => 0,
                'palette' => [[60, 72, 88], [130, 144, 162], [240, 242, 245]],
                'photos' => [
                    ['caption' => 'Dokumentasi internal belum disetujui untuk publikasi.', 'alt' => 'Dokumentasi draft rapat internal'],
                ],
            ],
        ];

        foreach ($albums as $albumIndex => $item) {
            $categoryId = $categories[$item['category_slug']] ?? reset($categories);

            $coverPath = sprintf('demo/albums/thumb/%s-cover.webp', $item['slug']);
            $this->writeEditorialWebp(
                disk: $disk,
                path: $coverPath,
                width: 720,
                height: 480,
                palette: $item['palette'],
                variant: $albumIndex + 1
            );

            $album = Album::query()->updateOrCreate(
                ['slug' => $item['slug']],
                [
                    'category_id' => $categoryId,
                    'title' => $item['title'],
                    'event_date' => $item['event_date'],
                    'description' => $item['description'],
                    'photographer' => $item['photographer'],
                    'cover_photo_path' => $coverPath,
                    'status' => $item['status'],
                    'is_cleared_for_public' => $item['is_cleared_for_public'],
                    'views_count' => $item['views_count'],
                ]
            );

            foreach ($item['photos'] as $photoIndex => $photoData) {
                $seq = $photoIndex + 1;
                $thumbPath = sprintf('demo/albums/thumb/%s-%02d.webp', $item['slug'], $seq);
                $largePath = sprintf('demo/albums/large/%s-%02d.webp', $item['slug'], $seq);

                $this->writeEditorialWebp(
                    disk: $disk,
                    path: $thumbPath,
                    width: 720,
                    height: 480,
                    palette: $item['palette'],
                    variant: ($albumIndex * 10) + $seq
                );

                $this->writeEditorialWebp(
                    disk: $disk,
                    path: $largePath,
                    width: 1500,
                    height: 1000,
                    palette: $item['palette'],
                    variant: ($albumIndex * 10) + $seq
                );

                Photo::query()->updateOrCreate(
                    [
                        'album_id' => $album->id,
                        'thumb_path' => $thumbPath,
                    ],
                    [
                        'large_path' => $largePath,
                        'caption' => $photoData['caption'],
                        'alt_text' => $photoData['alt'],
                        'sort_order' => $seq,
                    ]
                );
            }
        }
    }

    private function seedInstagramHighlights(string $disk): void
    {
        $highlights = [
            [
                'post_url' => 'https://www.instagram.com/p/DEMO_LPP_SMG_01/',
                'post_type' => InstagramPostType::Carousel,
                'caption' => 'Potret semangat pelatihan membatik tulis warga binaan di ruang bimbingan kerja Lapas Perempuan Semarang. #PemasyarakatanBerdampak',
                'posted_at' => '2026-11-19',
                'sort_order' => 1,
                'clicks_count' => 34,
                'palette' => [[15, 39, 68], [201, 162, 77], [244, 241, 234]],
            ],
            [
                'post_url' => 'https://www.instagram.com/reel/DEMO_LPP_SMG_02/',
                'post_type' => InstagramPostType::Reels,
                'caption' => 'Highlight singkat pameran karya kerajinan dan busana hasil pembinaan kemandirian di Festival UMKM Kota Semarang.',
                'posted_at' => '2026-11-05',
                'sort_order' => 2,
                'clicks_count' => 51,
                'palette' => [[22, 54, 78], [46, 125, 118], [240, 245, 244]],
            ],
            [
                'post_url' => 'https://www.instagram.com/p/DEMO_LPP_SMG_03/',
                'post_type' => InstagramPostType::Post,
                'caption' => 'Informasi jadwal layanan kunjungan tatap muka dan titipan barang terbaru di Lapas Perempuan Kelas IIA Semarang.',
                'posted_at' => '2026-10-25',
                'sort_order' => 3,
                'clicks_count' => 29,
                'palette' => [[26, 52, 84], [186, 148, 72], [245, 243, 238]],
            ],
            [
                'post_url' => 'https://www.instagram.com/p/DEMO_LPP_SMG_04/',
                'post_type' => InstagramPostType::Carousel,
                'caption' => 'Sinergi bersama PMI Kota Semarang dalam aksi donor darah rutin pegawai untuk kemanusiaan.',
                'posted_at' => '2026-09-15',
                'sort_order' => 4,
                'clicks_count' => 18,
                'palette' => [[34, 48, 72], [168, 76, 84], [245, 241, 241]],
            ],
            [
                'post_url' => 'https://www.instagram.com/reel/DEMO_LPP_SMG_05/',
                'post_type' => InstagramPostType::Reels,
                'caption' => 'Di balik dapur tata boga pembinaan: proses produksi roti dan kue kering unggulan siap edar.',
                'posted_at' => '2026-08-30',
                'sort_order' => 5,
                'clicks_count' => 42,
                'palette' => [[24, 46, 68], [190, 134, 74], [248, 244, 238]],
            ],
            [
                'post_url' => 'https://www.instagram.com/p/DEMO_LPP_SMG_06/',
                'post_type' => InstagramPostType::Post,
                'caption' => 'Selamat Hari Bakti Pemasyarakatan ke-62! Terus berkarya, berinovasi, dan memberikan pelayanan publik terbaik.',
                'posted_at' => '2026-04-27',
                'sort_order' => 6,
                'clicks_count' => 63,
                'palette' => [[18, 42, 72], [176, 136, 62], [246, 244, 239]],
            ],
        ];

        foreach ($highlights as $index => $item) {
            $thumbPath = sprintf('demo/instagram/highlight-%02d.webp', $index + 1);
            $this->writeEditorialWebp(
                disk: $disk,
                path: $thumbPath,
                width: 720,
                height: 900,
                palette: $item['palette'],
                variant: 100 + $index
            );

            InstagramHighlight::query()->updateOrCreate(
                ['post_url' => $item['post_url']],
                [
                    'post_type' => $item['post_type'],
                    'caption' => $item['caption'],
                    'thumbnail_path' => $thumbPath,
                    'posted_at' => $item['posted_at'],
                    'sort_order' => $item['sort_order'],
                    'status' => PublishStatus::Published,
                    'is_cleared_for_public' => true,
                    'clicks_count' => $item['clicks_count'],
                ]
            );
        }
    }

    private function seedVideos(string $disk): void
    {
        $videos = [
            [
                'slug' => 'profil-pembinaan-kemandirian-lapas-perempuan-semarang',
                'title' => 'Profil Pembinaan Kemandirian & Layanan Publik Lapas Perempuan Semarang',
                'category_label' => 'Profil',
                'embed_url' => 'https://www.youtube.com/watch?v=aqz-KE-bpKQ',
                'duration' => '04:32',
                'creator_role' => 'Videografer · Editor · Colorist',
                'synopsis' => 'Video profil resmi yang menampilkan rangkaian program pembinaan kemandirian, layanan publik transparan, serta ruang karya Warga Binaan Pemasyarakatan.',
                'is_featured' => true,
                'sort_order' => 1,
                'palette' => [[15, 39, 68], [201, 162, 77], [244, 241, 234]],
            ],
            [
                'slug' => 'dokumenter-karya-batik-pesisir-wbp',
                'title' => 'Mini Dokumenter: Merajut Harapan Lewat Batik Tulis Pesisir',
                'category_label' => 'Dokumenter',
                'embed_url' => 'https://youtu.be/ysz5S6PUM-U',
                'duration' => '06:15',
                'creator_role' => 'Sutradara · Videografer',
                'synopsis' => 'Kisah perjalanan pelatihan membatik tulis sebagai bekal keterampilan dan kemandirian ekonomi pasca-pembinaan.',
                'is_featured' => false,
                'sort_order' => 2,
                'palette' => [[24, 58, 76], [46, 125, 118], [241, 245, 244]],
            ],
            [
                'slug' => 'aftermovie-hari-bakti-pemasyarakatan-2026',
                'title' => 'Aftermovie Peringatan Hari Bakti Pemasyarakatan ke-62',
                'category_label' => 'Aftermovie',
                'embed_url' => 'https://www.youtube-nocookie.com/embed/jNQXAC9IVRw',
                'duration' => '02:48',
                'creator_role' => 'Videografer · Editor',
                'synopsis' => 'Rangkuman visual momen upacara, bakti sosial, dan pentas apresiasi karya pada peringatan Hari Bakti Pemasyarakatan ke-62.',
                'is_featured' => false,
                'sort_order' => 3,
                'palette' => [[28, 48, 78], [176, 136, 62], [246, 244, 238]],
            ],
        ];

        foreach ($videos as $index => $item) {
            $thumbPath = sprintf('demo/videos/video-%02d.webp', $index + 1);
            $this->writeEditorialWebp(
                disk: $disk,
                path: $thumbPath,
                width: 1280,
                height: 720,
                palette: $item['palette'],
                variant: 200 + $index
            );

            Video::query()->updateOrCreate(
                ['slug' => $item['slug']],
                [
                    'title' => $item['title'],
                    'category_label' => $item['category_label'],
                    'embed_url' => $item['embed_url'],
                    'thumbnail_path' => $thumbPath,
                    'duration' => $item['duration'],
                    'creator_role' => $item['creator_role'],
                    'synopsis' => $item['synopsis'],
                    'is_featured' => $item['is_featured'],
                    'status' => PublishStatus::Published,
                    'is_cleared_for_public' => true,
                    'sort_order' => $item['sort_order'],
                ]
            );
        }
    }

    /**
     * Hasilkan gambar placeholder WebP lokal yang valid (RIFF....WEBP) dengan komposisi editorial bersih
     * menggunakan ekstensi GD tanpa ketergantungan jaringan eksternal maupun font eksternal.
     *
     * @param  array{0: array{0: int, 1: int, 2: int}, 1: array{0: int, 1: int, 2: int}, 2: array{0: int, 1: int, 2: int}}  $palette
     */
    private function writeEditorialWebp(
        string $disk,
        string $path,
        int $width,
        int $height,
        array $palette,
        int $variant
    ): void {
        if (! extension_loaded('gd') || ! function_exists('imagewebp')) {
            throw new RuntimeException('Ekstensi PHP GD dengan dukungan WebP wajib aktif untuk menjalankan DemoContentSeeder.');
        }

        $canvas = imagecreatetruecolor($width, $height);
        if ($canvas === false) {
            throw new RuntimeException("Gagal mengalokasikan kanvas GD untuk {$path}.");
        }

        [$primaryRgb, $accentRgb, $lightRgb] = $palette;
        $primary = imagecolorallocate($canvas, $primaryRgb[0], $primaryRgb[1], $primaryRgb[2]);
        $accent = imagecolorallocate($canvas, $accentRgb[0], $accentRgb[1], $accentRgb[2]);
        $light = imagecolorallocate($canvas, $lightRgb[0], $lightRgb[1], $lightRgb[2]);
        $midPrimary = imagecolorallocate(
            $canvas,
            min(255, $primaryRgb[0] + 18),
            min(255, $primaryRgb[1] + 22),
            min(255, $primaryRgb[2] + 26)
        );

        // Latar dasar navy/editorial.
        imagefilledrectangle($canvas, 0, 0, $width, $height, $primary);

        // Blok geometris editorial yang bervariasi ringan antar foto agar mudah dibedakan saat preview.
        $splitX = (int) round($width * (0.52 + (($variant % 4) * 0.05)));
        imagefilledrectangle($canvas, $splitX, 0, $width, $height, $midPrimary);

        $bandTop = (int) round($height * (0.64 + (($variant % 3) * 0.04)));
        imagefilledrectangle($canvas, 0, $bandTop, $width, $height, $light);

        // Garis aksen emas/teal tipis dan frame editorial di tengah.
        $accentHeight = max(6, (int) round($height * 0.015));
        imagefilledrectangle($canvas, 0, $bandTop - $accentHeight, $width, $bandTop, $accent);

        $margin = (int) round(min($width, $height) * 0.08);
        imagerectangle($canvas, $margin, $margin, $width - $margin, $bandTop - $margin, $accent);

        ob_start();
        $encoded = imagewebp($canvas, null, 82);
        $binary = ob_get_clean();
        imagedestroy($canvas);

        if (! $encoded || ! is_string($binary) || $binary === '') {
            throw new RuntimeException("Gagal mengonversi placeholder demo ke format WebP: {$path}.");
        }

        Storage::disk($disk)->put($path, $binary);
    }
}
