<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\InternshipAssignmentStatus;
use App\Models\EvaluationPeriod;
use App\Models\InternshipAssignment;
use App\Models\InternshipProgram;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InternshipAssignment>
 */
class InternshipAssignmentFactory extends Factory {
    /**
     * @return array<string, mixed>
     */
    public function definition(): array {
        return [
            'student_id' => Student::factory(),
            'internship_program_id' => InternshipProgram::factory(),
            'pic_user_id' => User::factory()->internshipPic(),
            'evaluation_period_id' => EvaluationPeriod::factory(),
            'starts_at' => now()->startOfMonth(),
            'ends_at' => now()->addMonths(4)->endOfMonth(),
            'status' => InternshipAssignmentStatus::Active,
            'notes' => null,
        ];
    }
}
