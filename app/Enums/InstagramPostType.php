<?php

declare(strict_types=1);

namespace App\Enums;

enum InstagramPostType: string
{
    case Post = 'post';
    case Carousel = 'carousel';
    case Reels = 'reels';

    public function label(): string
    {
        return match ($this) {
            self::Post => 'Post',
            self::Carousel => 'Carousel',
            self::Reels => 'Reels',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
