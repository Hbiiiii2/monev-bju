<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\AchievementLevel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AchievementLevel>
 */
class AchievementLevelFactory extends Factory {
    /**
     * @return array<string, mixed>
     */
    public function definition(): array {
        return [
            'code' => fake()->unique()->bothify('LVL_###'),
            'name' => fake()->randomElement(['Internal Kampus', 'Kota/Kabupaten', 'Provinsi', 'Nasional', 'Internasional']),
            'position' => fake()->numberBetween(1, 10),
            'is_active' => true,
        ];
    }
}
