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

        $this->seedSimulationCategories();

        $categories = Category::query()->pluck('id', 'slug');
        $disk = (string) config('media.disk', 'public');

        $this->seedAlbumsAndPhotos($categories->all(), $disk);
        $this->seedInstagramHighlights($disk);
        $this->seedVideos($disk);
    }

    /**
     * Tambahkan kategori dummy hingga total 15 data untuk simulasi pagination admin.
     */
    private function seedSimulationCategories(): void
    {
        $existingCount = Category::query()->count();
        $target = 15;

        if ($existingCount >= $target) {
            return;
        }

        $nextOrder = ((int) Category::query()->max('sort_order')) + 1;

        for ($i = $existingCount + 1; $i <= $target; $i++) {
            $num = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
            Category::query()->updateOrCreate(
                ['slug' => "simulasi-kategori-{$num}"],
                [
                    'name' => "Kategori Simulasi {$num}",
                    'description' => "Data dummy kategori ke-{$num} untuk simulasi tampilan pagination.",
                    'sort_order' => $nextOrder++,
                ]
            );
        }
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
                'photographer' => 'Rafif - Tim Kreatif Dokumentasi',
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

        $categoryKeys = array_values(array_keys($categories));
        $dummyPalettes = [
            [[22, 48, 78], [190, 152, 74], [244, 241, 234]],
            [[26, 62, 72], [58, 128, 118], [241, 245, 244]],
            [[36, 48, 74], [156, 108, 78], [245, 242, 238]],
            [[30, 52, 82], [142, 132, 172], [243, 242, 248]],
        ];

        for ($i = count($albums) + 1; $i <= 15; $i++) {
            $num = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
            $day = str_pad((string) max(1, 28 - $i), 2, '0', STR_PAD_LEFT);
            $catSlug = $categoryKeys[($i - 1) % max(1, count($categoryKeys))] ?? 'kegiatan-kerja';

            $albums[] = [
                'slug' => "simulasi-album-dummy-{$num}",
                'category_slug' => $catSlug,
                'title' => "Simulasi Album Dokumentasi Dummy #{$num}",
                'event_date' => "2026-07-{$day}",
                'description' => "Caption dan deskripsi dummy ke-{$num} untuk simulasi pagination album admin & publik.",
                'photographer' => 'Tim Humas (Dummy)',
                'status' => PublishStatus::Published,
                'is_cleared_for_public' => true,
                'views_count' => $i * 5,
                'palette' => $dummyPalettes[($i - 1) % count($dummyPalettes)],
                'photos' => [
                    [
                        'caption' => "Caption foto dummy album simulasi #{$num}.",
                        'alt' => "Foto dummy simulasi album #{$num}",
                    ],
                ],
            ];
        }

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
                'post_url' => 'https://www.instagram.com/p/DhAK-U0mPd1/?knvt=MzRlODBiNWFlZA==&avpt=MzRlODBiNWFlZA==',
                'post_type' => InstagramPostType::Post,
                'caption' => 'Melalui kegiatan ibadah gereja, warga binaan Lapas Perempuan Kelas IIA Semarang mendapatkan kesempatan untuk memperkuat iman, menenangkan hati, serta melakukan refleksi diri. Dengan penuh khidmat, kegiatan ini menjadi bagian dari pemenuhan hak beribadah sekaligus pembinaan kerohanian guna menumbuhkan harapan dan semangat untuk menjadi pribadi yang lebih baik. Lapas Perempuan Semarang terus berkomitmen menghadirkan pembinaan yang humanis dan berkelanjutan, sehingga setiap warga binaan memiliki bekal spiritual, moral, dan mental untuk kembali ke masyarakat. #pemasyarakatan #pembinaankerohanian #lppsemarang #ibadahgereja',
                'posted_at' => '2026-11-05',
                'sort_order' => 2,
                'clicks_count' => 51,
                'palette' => [[22, 54, 78], [46, 125, 118], [240, 245, 244]],
            ],
            [
                'post_url' => 'https://www.instagram.com/p/Dg9gVIVmC6S/?fqnt=MzRlODBiNWFlZA==&avpt=MzRlODBiNWFlZA==',
                'post_type' => InstagramPostType::Post,
                'caption' => 'Menyambut Natal, warga binaan Lapas Perempuan Kelas IIA Semarang berkreasi melalui kegiatan pembinaan kemandirian bidang bakery. Beragam kue kering seperti nastar, kastengel, sagu keju, kue kacang, hingga cookies chocochip dibuat dengan penuh semangat dan ketelitian. Tak sekadar menghasilkan camilan lezat, kegiatan ini menjadi wadah untuk mengasah keterampilan, kreativitas, sekaligus menumbuhkan jiwa kewirausahaan warga binaan. Aneka kue kering hasil karya warga binaan ini juga terbuka untuk pemesanan masyarakat umum. Yuk, jadikan sebagai sajian atau bingkisan Natal untuk orang-orang tersayang sekaligus dukung karya dan proses pembinaan warga binaan. Yuk order di @sekarmaheswari_lppsemarang 🤩 @ditjenpas @kemenimipas #lppsemarang #ditjenpas #lapas #natal #kuekering',
                'posted_at' => '2026-10-25',
                'sort_order' => 3,
                'clicks_count' => 29,
                'palette' => [[26, 52, 84], [186, 148, 72], [245, 243, 238]],
            ],
            [
                'post_url' => 'https://www.instagram.com/p/Dg68o0iGBJf/?bqrl=MzRlODBiNWFlZA==&avpt=MzRlODBiNWFlZA==',
                'post_type' => InstagramPostType::Post,
                'caption' => 'Lukisan karya Wilaiwan Boonyiam, warga binaan asal Thailand di Lapas Perempuan Kelas IIA Semarang, ini merekam perjalanan batin serta tekad kuatnya untuk bangkit dari keterpurukan menuju lembaran hidup yang baru. Melalui visualisasi siluet perempuan yang memutuskan rantai di tengah gelap lalu melangkah menyusuri jalan setapak berbunga menuju rumah hangat di kejauhan, karya ini menggambarkan upaya melepaskan belenggu penyesalan masa lalu sekaligus doa mendalam untuk dapat kembali ke kampung halamannya di Thailand dan berkumpul bersama keluarga. Di balik dinginnya tembok lapas, Wilaiwan mengolah rasa pilu dan kerinduannya menjadi energi positif dengan tekun mengikuti berbagai pelatihan kemandirian mulai dari menjahit, membatik, salon, hingga bakery sebagai bekal nyata untuk kembali ke masyarakat, sembari membawa pesan menyentuh bahwa masa lalu bukanlah akhir dari segalanya, melainkan titik balik bagi setiap manusia untuk terus bertumbuh, berkarya, dan menata masa depan yang lebih berarti. #pemasyarakatan #lppsemarang #karyawargabinaan #lombamelukis',
                'posted_at' => '2026-09-15',
                'sort_order' => 4,
                'clicks_count' => 18,
                'palette' => [[34, 48, 72], [168, 76, 84], [245, 241, 241]],
            ],
            [
                'post_url' => 'https://www.instagram.com/p/Dg1mYcuGETj/?fqnt=MzRlODBiNWFlZA==&avpt=MzRlODBiNWFlZA==',
                'post_type' => InstagramPostType::Post,
                'caption' => 'Acara boleh formal, tapi suasana di balik layarnya tetap penuh canda dan tawa 👀 Inilah beberapa momen keluarga besar Lapas Perempuan Semarang di balik kegiatan Serah Terima Jabatan dan Pisah Sambut. Beda tugas, beda kesibukan, tapi tetap satu cerita: kebersamaan yang selalu punya tempat tersendiri. #lppsemarang #ditjenpas #pemasyarakatan #lapas',
                'posted_at' => '2026-08-30',
                'sort_order' => 5,
                'clicks_count' => 42,
                'palette' => [[24, 46, 68], [190, 134, 74], [248, 244, 238]],
            ],
            [
                'post_url' => 'https://www.instagram.com/p/DgzfIpKGDHZ/?knvt=MzRlODBiNWFlZA==&avpt=MzRlODBiNWFlZA==',
                'post_type' => InstagramPostType::Post,
                'caption' => 'SEMARANG – Lapas Perempuan Kelas IIA Semarang menggelar Serah Terima Jabatan dan Pisah Sambut Kepala Lapas dari Pelaksana Tugas (Plt.) Kalapas, Susilowati, kepada Kalapas yang baru, Dewi Andriani, Jumat (11/12). Kegiatan berlangsung khidmat dan dihadiri Kepala Kantor Wilayah Direktorat Jenderal Pemasyarakatan Jawa Tengah, Dodot Adikoeswanto, beserta jajaran dan tamu undangan. Dalam kesempatan tersebut, Susilowati menyampaikan terima kasih atas dukungan dan kebersamaan seluruh jajaran selama menjalankan amanah sebagai Plt. Kalapas. Sementara itu, Dewi Andriani menyatakan komitmennya untuk melanjutkan capaian positif serta memperkuat integritas, soliditas, dan kualitas pelayanan maupun pembinaan bagi warga binaan. Pergantian kepemimpinan ini menjadi momentum untuk memperkuat sinergi dan semangat baru seluruh jajaran dalam mewujudkan Lapas Perempuan Semarang yang semakin baik, profesional, dan berintegritas. @ditjenpas @kemenimipas #lppsemarang #ditjenpas #pemasyarakatan #lapas #kemenimipas',
                'posted_at' => '2026-04-27',
                'sort_order' => 6,
                'clicks_count' => 63,
                'palette' => [[18, 42, 72], [176, 136, 62], [246, 244, 239]],
            ],
        ];

        $igTypes = [
            InstagramPostType::Post,
            InstagramPostType::Carousel,
            InstagramPostType::Reels,
        ];

        for ($i = count($highlights) + 1; $i <= 15; $i++) {
            $num = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
            $day = str_pad((string) max(1, 28 - $i), 2, '0', STR_PAD_LEFT);

            $highlights[] = [
                'post_url' => "https://www.instagram.com/p/DEMO_SIM_{$num}/",
                'post_type' => $igTypes[($i - 1) % count($igTypes)],
                'caption' => "Caption dummy highlight Instagram simulasi #{$num} untuk uji tampilan pagination. #SimulasiPagination",
                'posted_at' => "2026-03-{$day}",
                'sort_order' => $i,
                'clicks_count' => $i * 3,
                'palette' => [[20 + ($i % 5) * 4, 46, 76], [176, 138, 68], [245, 243, 238]],
            ];
        }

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
                'synopsis' => 'Dari Lapas siap jadi barista kalcer merintis di coffeeshop kecil 🫡Warga Binaan Lapas Perempuan Semarang lagi upgrade skill lewat pelatihan barista!Penasaran sama keseruannya? Gas, tonton sampai habis![@ditjenpas](https://www.instagram.com/ditjenpas/) [@kemenimipas](https://www.instagram.com/kemenimipas/) [@bbpvp_semarang](https://www.instagram.com/bbpvp_semarang/)[#lppsemarang](https://www.instagram.com/explore/tags/lppsemarang/)[#ditjenpas](https://www.instagram.com/explore/tags/ditjenpas/)[#pemasyarakatan](https://www.instagram.com/explore/tags/pemasyarakatan/)[#bbpvpsemarang](https://www.instagram.com/explore/tags/bbpvpsemarang/)[#barista](https://www.instagram.com/explore/tags/barista/)',
                'is_featured' => true,
                'sort_order' => 1,
                'palette' => [[15, 39, 68], [201, 162, 77], [244, 241, 234]],
            ],
            [
                'slug' => 'coffeeshop-sekar-maheswari-lapas-perempuan-semarang',
                'title' => 'Coffeeshop Sekar Maheswari Lapas Perempuan Kelas IIA Semarang',
                'category_label' => 'Reels',
                'embed_url' => 'https://www.instagram.com/reel/Dg6ULoSx9mt/?dmpr=MzRlODBiNWFlZA==&avpt=MzRlODBiNWFlZA==',
                'duration' => '00:00',
                'creator_role' => 'Tim Humas Lapas Perempuan Semarang',
                'synopsis' => 'Suasana penuh keseruan dan kehangatan hadir di Coffeeshop Sekar Maheswari Lapas Perempuan Kelas IIA Semarang. Di balik secangkir kopi yang tersaji, ada semangat dan keterampilan warga binaan yang turut mewarnai aktivitas hari ini. Ada yang sibuk meracik dan menyiapkan kopi, ada yang sigap bertugas sebagai kasir mencatat setiap pesanan, hingga ada yang dengan ramah mengantarkan pesanan kepada para pegawai dan pengunjung lapas.Bukan sekadar menikmati kopi, Coffeeshop Sekar Maheswari juga menjadi ruang bagi warga binaan untuk belajar, berlatih, dan mengembangkan keterampilan di bidang pelayanan dan kewirausahaan. Dari meracik hingga menyajikan, setiap proses menjadi pengalaman berharga untuk membangun kepercayaan diri dan mempersiapkan bekal kemandirian. Karena di sini, setiap cangkir kopi punya cerita tentang semangat, kreativitas, dan kesempatan untuk menjadi lebih baik[#pemasyarakatan](https://www.instagram.com/explore/tags/pemasyarakatan/)[#kemandirian](https://www.instagram.com/explore/tags/kemandirian/)[#coffeeshop](https://www.instagram.com/explore/tags/coffeeshop/)[#barista](https://www.instagram.com/explore/tags/barista/)',
                'is_featured' => false,
                'sort_order' => 2,
                'palette' => [[30, 44, 62], [184, 132, 74], [246, 242, 236]],
            ],
            [
                'slug' => 'kain-batik-karya-warga-binaan-lapas-perempuan-semarang',
                'title' => 'Kain Batik Hasil Karya Warga Binaan Lapas Perempuan Kelas IIA Semarang',
                'category_label' => 'Reels',
                'embed_url' => 'https://www.instagram.com/reel/Dg9tw7zxjwM/?bqrl=MzRlODBiNWFlZA==&avpt=MzRlODBiNWFlZA==',
                'duration' => '00:00',
                'creator_role' => 'Tim Humas Lapas Perempuan Semarang',
                'synopsis' => 'Keindahan batik bukan hanya terletak pada motif dan warnanya, tetapi juga pada cerita dan proses di balik pembuatannya. Inilah kain batik hasil karya warga binaan Lapas Perempuan Kelas IIA Semarang yang dibuat dengan penuh kreativitas, ketekunan, dan keterampilan melalui program pembinaan kemandirian. Setiap helai kain menjadi bukti bahwa warga binaan mampu terus berkarya, mengembangkan potensi, dan menghasilkan produk yang bernilai.[#lapas](https://www.instagram.com/explore/tags/lapas/)[#pemasyarakatan](https://www.instagram.com/explore/tags/pemasyarakatan/)[#kainbatik](https://www.instagram.com/explore/tags/kainbatik/)[#outfitcheck](https://www.instagram.com/explore/tags/outfitcheck/)',
                'is_featured' => false,
                'sort_order' => 3,
                'palette' => [[28, 48, 78], [176, 136, 62], [246, 244, 238]],
            ],
        ];

        $videoCategories = ['Dokumenter', 'Liputan Kegiatan', 'Aftermovie', 'Reels/Short', 'Profil'];

        for ($i = count($videos) + 1; $i <= 15; $i++) {
            $num = str_pad((string) $i, 2, '0', STR_PAD_LEFT);

            $videos[] = [
                'slug' => "simulasi-video-dummy-{$num}",
                'title' => "Simulasi Video Karya Dummy #{$num}",
                'category_label' => $videoCategories[($i - 1) % count($videoCategories)],
                'embed_url' => 'https://www.youtube.com/watch?v=aqz-KE-bpKQ',
                'duration' => sprintf('0%d:%02d', ($i % 5) + 1, ($i * 7) % 60),
                'creator_role' => 'Tim Humas (Dummy)',
                'synopsis' => "Caption dan sinopsis dummy video simulasi #{$num} untuk pengujian pagination galeri video.",
                'is_featured' => false,
                'sort_order' => $i,
                'palette' => [[22 + ($i % 5) * 4, 48, 74], [182, 140, 72], [244, 242, 238]],
            ];
        }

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
