<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\ApprovalStatus;
use App\Models\ContributionActivity;
use App\Models\ContributionCategory;
use App\Models\EvaluationPeriod;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ContributionActivity>
 */
class ContributionActivityFactory extends Factory {
    /**
     * @return array<string, mixed>
     */
    public function definition(): array {
        return [
            'student_id' => Student::factory(),
            'evaluation_period_id' => EvaluationPeriod::factory(),
            'contribution_category_id' => ContributionCategory::factory(),
            'organization_id' => null,
            'title' => fake()->sentence(4),
            'description' => fake()->paragraph(),
            'activity_date' => now()->subDays(fake()->numberBetween(1, 30)),
            'role_in_activity' => fake()->randomElement(['Ketua Panitia', 'Anggota', 'Peserta', 'Delegasi']),
            'organizer' => fake()->company(),
            'evidence_url' => fake()->url(),
            'status' => ApprovalStatus::Draft,
            'submitted_at' => null,
            'reviewed_by' => null,
            'reviewed_at' => null,
            'reviewer_notes' => null,
        ];
    }
}
