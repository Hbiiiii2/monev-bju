<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\ComplianceStatus;
use App\Models\EvaluationPeriod;
use App\Models\PerformanceSummary;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PerformanceSummary>
 */
class PerformanceSummaryFactory extends Factory {
    /**
     * @return array<string, mixed>
     */
    public function definition(): array {
        return [
            'student_id' => Student::factory(),
            'evaluation_period_id' => EvaluationPeriod::factory(),
            'academic_score' => 90.00,
            'contribution_score' => 85.00,
            'internship_score' => 88.00,
            'achievement_bonus' => 0.00,
            'total_score' => 88.05,
            'compliance_status' => ComplianceStatus::Compliant,
            'compliance_details' => [],
            'missing_data' => [],
            'is_finalized' => false,
            'policy_snapshot' => null,
            'finalized_by' => null,
            'finalized_at' => null,
            'evaluator_notes' => null,
            'scholarship_decision_note' => null,
        ];
    }
}
