<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    public const DEFAULT_NAME = 'Administrator Humas';

    public const DEFAULT_EMAIL = 'admin@lapas-humas.local';

    public const DEFAULT_PASSWORD = 'AdminLapas#2026';

    /**
     * Buat 1 akun admin awal secara idempoten tanpa menimpa password jika akun sudah ada.
     */
    public function run(): void
    {
        $name = (string) env('ADMIN_SEED_NAME', self::DEFAULT_NAME);
        $email = (string) env('ADMIN_SEED_EMAIL', self::DEFAULT_EMAIL);
        $password = (string) env('ADMIN_SEED_PASSWORD', self::DEFAULT_PASSWORD);

        User::query()->firstOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => $password,
                'email_verified_at' => now(),
            ]
        );
    }
}
