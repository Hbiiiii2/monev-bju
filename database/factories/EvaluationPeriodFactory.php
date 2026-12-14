<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\EvaluationPeriodStatus;
use App\Enums\InternshipAggregationMethod;
use App\Models\AcademicPeriod;
use App\Models\EvaluationPeriod;
use App\Models\Scholarship;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EvaluationPeriod>
 */
class EvaluationPeriodFactory extends Factory {
    /**
     * @return array<string, mixed>
     */
    public function definition(): array {
        return [
            'academic_period_id' => AcademicPeriod::factory(),
            'scholarship_id' => Scholarship::factory(),
            'name' => 'Evaluasi ' . fake()->sentence(2),
            'starts_at' => now()->startOfMonth(),
            'ends_at' => now()->addMonths(5)->endOfMonth(),
            'status' => EvaluationPeriodStatus::Open,
            'min_gpa' => 3.00,
            'min_ips' => 2.75,
            'require_all_contribution_categories' => false,
            'internship_aggregation_method' => InternshipAggregationMethod::Average,
            'academic_weight' => 40.00,
            'contribution_weight' => 25.00,
            'internship_weight' => 35.00,
            'achievement_bonus_points' => 5.00,
            'achievement_bonus_cap' => 10.00,
            'policy_version' => 1,
            'policy_notes' => 'Bobot simulasi awal (configurable oleh institusi).',
        ];
    }
}
