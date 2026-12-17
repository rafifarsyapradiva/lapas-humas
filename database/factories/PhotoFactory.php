<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Album;
use App\Models\Photo;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Photo>
 */
class PhotoFactory extends Factory
{
    protected $model = Photo::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $uuid = $this->faker->uuid();

        return [
            'album_id' => Album::factory(),
            'thumb_path' => "albums/thumb/{$uuid}.webp",
            'large_path' => "albums/large/{$uuid}.webp",
            'caption' => $this->faker->sentence(8),
            'alt_text' => $this->faker->sentence(6),
            'sort_order' => $this->faker->numberBetween(1, 30),
        ];
    }
}
