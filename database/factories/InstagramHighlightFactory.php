<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\InstagramPostType;
use App\Enums\PublishStatus;
use App\Models\InstagramHighlight;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InstagramHighlight>
 */
class InstagramHighlightFactory extends Factory
{
    protected $model = InstagramHighlight::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $code = strtoupper($this->faker->unique()->bothify('??###??###'));

        return [
            'post_url' => "https://www.instagram.com/p/{$code}/",
            'post_type' => $this->faker->randomElement(InstagramPostType::cases()),
            'caption' => $this->faker->sentence(12),
            'thumbnail_path' => 'instagram/'.$this->faker->uuid().'.webp',
            'posted_at' => $this->faker->dateTimeBetween('-6 months', 'now')->format('Y-m-d'),
            'sort_order' => $this->faker->numberBetween(1, 20),
            'status' => PublishStatus::Draft,
            'is_cleared_for_public' => false,
            'clicks_count' => 0,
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
}
