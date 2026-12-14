<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\AchievementType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AchievementType>
 */
class AchievementTypeFactory extends Factory {
    /**
     * @return array<string, mixed>
     */
    public function definition(): array {
        return [
            'code' => fake()->unique()->bothify('TYP_###'),
            'name' => fake()->randomElement(['Juara 1', 'Juara 2', 'Finalis', 'Penghargaan Khusus', 'Non-Peringkat']),
            'position' => fake()->numberBetween(1, 10),
            'is_active' => true,
        ];
    }
}
