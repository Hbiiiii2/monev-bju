<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\InternshipTransferStatus;
use App\Models\InternshipAssignment;
use App\Models\InternshipTransfer;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InternshipTransfer>
 */
class InternshipTransferFactory extends Factory {
    /**
     * @return array<string, mixed>
     */
    public function definition(): array {
        return [
            'internship_assignment_id' => InternshipAssignment::factory(),
            'student_id' => Student::factory(),
            'from_internship_program_id' => null,
            'to_internship_program_id' => null,
            'from_mentor_user_id' => null,
            'to_mentor_user_id' => null,
            'effective_date' => now()->toDateString(),
            'reason' => 'Penyesuaian kebutuhan penempatan mitra magang.',
            'status' => InternshipTransferStatus::Pending,
            'requested_by' => User::factory()->student(),
            'decided_by' => null,
            'decided_at' => null,
            'decision_notes' => null,
        ];
    }
}
