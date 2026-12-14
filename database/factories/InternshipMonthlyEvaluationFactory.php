<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\MonthlyEvaluationStatus;
use App\Models\InternshipAssignment;
use App\Models\InternshipMonthlyEvaluation;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InternshipMonthlyEvaluation>
 */
class InternshipMonthlyEvaluationFactory extends Factory {
    /**
     * @return array<string, mixed>
     */
    public function definition(): array {
        return [
            'internship_assignment_id' => InternshipAssignment::factory(),
            'evaluator_id' => User::factory()->internshipPic(),
            'evaluation_month' => now()->format('Y-m'),
            'total_score' => 85.00,
            'narrative_notes' => fake()->sentence(),
            'status' => MonthlyEvaluationStatus::Draft,
            'criteria_snapshot' => null,
            'finalized_at' => null,
        ];
    }
}
