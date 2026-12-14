<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\ApprovalStatus;
use App\Models\InternshipAssignment;
use App\Models\InternshipLog;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InternshipLog>
 */
class InternshipLogFactory extends Factory {
    /**
     * @return array<string, mixed>
     */
    public function definition(): array {
        $startedAt = now()->subDays(fake()->numberBetween(1, 20));

        return [
            'internship_assignment_id' => InternshipAssignment::factory(),
            'activity_date' => $startedAt->toDateString(),
            'started_at' => $startedAt,
            'ended_at' => (clone $startedAt)->addHours(2),
            'title' => fake()->sentence(4),
            'work_description' => fake()->paragraph(),
            'evidence_url' => fake()->url(),
            'status' => ApprovalStatus::Draft,
            'submitted_at' => null,
            'reviewed_by' => null,
            'reviewed_at' => null,
            'reviewer_notes' => null,
        ];
    }
}
