<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\SocialLink;
use Illuminate\Database\Seeder;

class SocialLinkSeeder extends Seeder
{
    /**
     * Isi data awal tautan media sosial resmi LPP Semarang secara idempoten.
     */
    public function run(): void
    {
        $links = [
            [
                'platform' => 'instagram',
                'label' => 'Instagram',
                'handle' => '@lapasperempuansemarang',
                'url' => 'https://www.instagram.com/lapasperempuansemarang/',
                'is_active' => true,
                'sort_order' => 1,
            ],
            [
                'platform' => 'tiktok',
                'label' => 'TikTok',
                'handle' => '@lppsemarang',
                'url' => 'https://www.tiktok.com/@lppsemarang',
                'is_active' => true,
                'sort_order' => 2,
            ],
            [
                'platform' => 'threads',
                'label' => 'Threads',
                'handle' => '@lapasperempuansemarang',
                'url' => null,
                'is_active' => false,
                'sort_order' => 3,
            ],
            [
                'platform' => 'x',
                'label' => 'X (Twitter)',
                'handle' => '@LPP_Semarang',
                'url' => 'https://twitter.com/LPP_Semarang',
                'is_active' => true,
                'sort_order' => 4,
            ],
            [
                'platform' => 'youtube',
                'label' => 'YouTube',
                'handle' => '@lapasperempuan_semarang',
                'url' => 'https://www.youtube.com/channel/UCelFb0lzKkQhuFRzvQooCdA',
                'is_active' => true,
                'sort_order' => 5,
            ],
        ];

        foreach ($links as $item) {
            SocialLink::query()->updateOrCreate(
                ['platform' => $item['platform']],
                $item
            );
        }

        SocialLink::clearPublicCache();
    }
}
