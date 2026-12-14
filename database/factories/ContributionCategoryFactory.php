<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\ContributionCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ContributionCategory>
 */
class ContributionCategoryFactory extends Factory {
    /**
     * @return array<string, mixed>
     */
    public function definition(): array {
        return [
            'code' => fake()->unique()->bothify('CAT_###'),
            'name' => fake()->sentence(2),
            'form_type' => null,
            'description' => fake()->sentence(),
            'is_achievement' => false,
            'position' => fake()->numberBetween(1, 20),
            'is_active' => true,
        ];
    }
}
