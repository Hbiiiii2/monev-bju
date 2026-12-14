<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\InternshipEvaluationCriterion;
use App\Models\InternshipEvaluationDetail;
use App\Models\InternshipMonthlyEvaluation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InternshipEvaluationDetail>
 */
class InternshipEvaluationDetailFactory extends Factory {
    /**
     * @return array<string, mixed>
     */
    public function definition(): array {
        return [
            'internship_monthly_evaluation_id' => InternshipMonthlyEvaluation::factory(),
            'internship_evaluation_criterion_id' => InternshipEvaluationCriterion::factory(),
            'score' => 85.00,
            'weight_snapshot' => 20.00,
            'weighted_score' => 17.00,
            'notes' => null,
        ];
    }
}
