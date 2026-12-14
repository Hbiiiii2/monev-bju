<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Scholarship;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Scholarship>
 */
class ScholarshipFactory extends Factory {
    /**
     * @return array<string, mixed>
     */
    public function definition(): array {
        return [
            'code' => fake()->unique()->bothify('BEA-###'),
            'name' => 'Beasiswa ' . fake()->sentence(2),
            'description' => fake()->sentence(),
            'is_active' => true,
            'coverage_percentage' => 100,
            'min_gpa' => 3.00,
            'min_ips' => null,
            'min_contributions' => 0,
            'min_digital_contents' => 0,
            'require_internship' => false,
            'require_achievement' => false,
            'min_achievements' => 0,
            'academic_weight' => 50.00,
            'contribution_weight' => 30.00,
            'internship_weight' => 20.00,
            'achievement_bonus_points' => 5.00,
            'achievement_bonus_cap' => 10.00,
        ];
    }
}
