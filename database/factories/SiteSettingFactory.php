<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\SiteSetting;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SiteSetting>
 */
class SiteSettingFactory extends Factory
{
    protected $model = SiteSetting::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'key' => 'setting_'.$this->faker->unique()->slug(2, '_'),
            'value' => $this->faker->sentence(),
            'group' => $this->faker->randomElement(['hero', 'stats', 'about', 'social', 'contact', 'seo', 'media']),
        ];
    }
}
