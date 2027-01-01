<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Isi data fondasi awal secara idempoten.
     * DemoContentSeeder sengaja tidak dipanggil di sini agar database produksi tetap bersih.
     */
    public function run(): void
    {
        $this->call([
            AdminUserSeeder::class,
            CategorySeeder::class,
            SiteSettingSeeder::class,
            SocialLinkSeeder::class,
        ]);
    }
}
