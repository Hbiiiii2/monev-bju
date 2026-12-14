<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\InternshipEvaluationAmendment;
use App\Models\InternshipMonthlyEvaluation;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InternshipEvaluationAmendment>
 */
class InternshipEvaluationAmendmentFactory extends Factory {
    /**
     * @return array<string, mixed>
     */
    public function definition(): array {
        return [
            'internship_monthly_evaluation_id' => InternshipMonthlyEvaluation::factory(),
            'amended_by' => User::factory()->internshipPic(),
            'previous_total_score' => 80.00,
            'new_total_score' => 85.00,
            'previous_details_snapshot' => [],
            'new_details_snapshot' => [],
            'reason' => 'Koreksi skor berdasarkan verifikasi pembimbing lapangan.',
        ];
    }
}
