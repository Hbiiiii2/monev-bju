<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\InternshipEvaluationCriterion;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InternshipEvaluationCriterion>
 */
class InternshipEvaluationCriterionFactory extends Factory {
    /**
     * @return array<string, mixed>
     */
    public function definition(): array {
        return [
            'code' => fake()->unique()->bothify('CRIT_###'),
            'name' => fake()->words(2, true),
            'description' => fake()->sentence(),
            'weight' => 20.00,
            'position' => fake()->numberBetween(1, 10),
            'is_active' => true,
        ];
    }
}
