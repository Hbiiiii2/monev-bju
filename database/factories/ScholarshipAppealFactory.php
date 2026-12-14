<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\AppealStatus;
use App\Models\PerformanceSummary;
use App\Models\ScholarshipAppeal;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ScholarshipAppeal>
 */
class ScholarshipAppealFactory extends Factory {
    /**
     * @return array<string, mixed>
     */
    public function definition(): array {
        return [
            'performance_summary_id' => PerformanceSummary::query()->value('id') ?? 1,
            'student_id' => Student::factory(),
            'submitted_by' => User::factory()->student(),
            'reason' => 'Terdapat kendala teknis sinkronisasi SIAKAD saat periode evaluasi.',
            'status' => AppealStatus::Submitted,
            'reviewed_by' => null,
            'reviewed_at' => null,
            'resolution_notes' => null,
        ];
    }
}
