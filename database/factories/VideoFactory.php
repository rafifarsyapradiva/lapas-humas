<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\PublishStatus;
use App\Models\Video;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Video>
 */
class VideoFactory extends Factory
{
    protected $model = Video::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = ucfirst($this->faker->words(5, true));

        return [
            'title' => $title,
            'slug' => Str::slug($title).'-'.$this->faker->unique()->numberBetween(1000, 9999),
            'category_label' => $this->faker->randomElement(['Dokumenter', 'Aftermovie', 'Reels/Short', 'Profil']),
            'embed_url' => 'https://www.youtube.com/watch?v=aqz-KE-bpKQ',
            'thumbnail_path' => 'videos/'.$this->faker->uuid().'.webp',
            'duration' => '03:45',
            'creator_role' => 'Videografer · Editor',
            'synopsis' => $this->faker->paragraph(),
            'is_featured' => false,
            'status' => PublishStatus::Draft,
            'is_cleared_for_public' => false,
            'sort_order' => $this->faker->numberBetween(1, 20),
        ];
    }

    public function published(): static
    {
        return $this->state(fn (): array => [
            'status' => PublishStatus::Published,
            'is_cleared_for_public' => true,
        ]);
    }

    public function draft(): static
    {
        return $this->state(fn (): array => [
            'status' => PublishStatus::Draft,
            'is_cleared_for_public' => false,
        ]);
    }

    public function featured(): static
    {
        return $this->state(fn (): array => [
            'is_featured' => true,
        ]);
    }
}
