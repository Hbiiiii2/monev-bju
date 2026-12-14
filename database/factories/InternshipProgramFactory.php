<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\InternshipProgramStatus;
use App\Models\EvaluationPeriod;
use App\Models\InternshipPartner;
use App\Models\InternshipProgram;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InternshipProgram>
 */
class InternshipProgramFactory extends Factory {
    /**
     * @return array<string, mixed>
     */
    public function definition(): array {
        return [
            'internship_partner_id' => InternshipPartner::factory(),
            'evaluation_period_id' => EvaluationPeriod::factory(),
            'name' => 'Program Magang ' . fake()->sentence(2),
            'starts_at' => now()->startOfMonth(),
            'ends_at' => now()->addMonths(4)->endOfMonth(),
            'status' => InternshipProgramStatus::Active,
            'description' => fake()->sentence(),
        ];
    }
}
