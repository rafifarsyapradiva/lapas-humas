<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * @return list<array{name: string, slug: string, description: string, sort_order: int}>
     */
    public static function defaults(): array
    {
        return [
            [
                'name' => 'Kerohanian',
                'slug' => 'kerohanian',
                'description' => 'Dokumentasi kegiatan pembinaan keagamaan, ibadah, pengajian, dan kerohanian Warga Binaan Pemasyarakatan maupun pegawai.',
                'sort_order' => 1,
            ],
            [
                'name' => 'Kegiatan Kerja',
                'slug' => 'kegiatan-kerja',
                'description' => 'Dokumentasi pelatihan kemandirian, bimbingan kerja, produksi karya, dan keterampilan Warga Binaan Pemasyarakatan.',
                'sort_order' => 2,
            ],
            [
                'name' => 'Kesehatan',
                'slug' => 'kesehatan',
                'description' => 'Dokumentasi layanan kesehatan, pemeriksaan medis, donor darah, dan penyuluhan hidup sehat di lingkungan lapas.',
                'sort_order' => 3,
            ],
            [
                'name' => 'Pelantikan',
                'slug' => 'pelantikan',
                'description' => 'Dokumentasi upacara pelantikan, serah terima jabatan, pengambilan sumpah, dan kegiatan kepegawaian resmi.',
                'sort_order' => 4,
            ],
        ];
    }

    /**
     * Isi 4 kategori kegiatan awal secara idempoten.
     */
    public function run(): void
    {
        foreach (self::defaults() as $category) {
            Category::query()->updateOrCreate(
                ['slug' => $category['slug']],
                [
                    'name' => $category['name'],
                    'description' => $category['description'],
                    'sort_order' => $category['sort_order'],
                ]
            );
        }
    }
}
