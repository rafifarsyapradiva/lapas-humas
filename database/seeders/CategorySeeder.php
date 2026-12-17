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
                'name' => 'Pembinaan',
                'slug' => 'pembinaan',
                'description' => 'Dokumentasi kegiatan pembinaan kepribadian, kemandirian, pelatihan kerja, dan edukasi Warga Binaan Pemasyarakatan.',
                'sort_order' => 1,
            ],
            [
                'name' => 'Kunjungan',
                'slug' => 'kunjungan',
                'description' => 'Dokumentasi kunjungan kerja instansi, mitra kolaborasi, studi tiru, serta layanan kunjungan publik.',
                'sort_order' => 2,
            ],
            [
                'name' => 'Hari Besar',
                'slug' => 'hari-besar',
                'description' => 'Peringatan hari besar nasional, keagamaan, dan Hari Bakti Pemasyarakatan di lingkungan lapas.',
                'sort_order' => 3,
            ],
            [
                'name' => 'Kesenian & Karya',
                'slug' => 'kesenian-karya',
                'description' => 'Pameran hasil karya kerajinan, busana, kuliner, serta pentas seni dan kreativitas warga binaan.',
                'sort_order' => 4,
            ],
            [
                'name' => 'Lainnya',
                'slug' => 'lainnya',
                'description' => 'Dokumentasi kegiatan umum, bakti sosial, dan liputan kegiatan pendukung lainnya.',
                'sort_order' => 5,
            ],
        ];
    }

    /**
     * Isi 5 kategori kegiatan awal secara idempoten.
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
