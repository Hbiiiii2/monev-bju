<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\InternshipMemberRole;
use App\Models\InternshipAssignment;
use App\Models\InternshipAssignmentMember;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InternshipAssignmentMember>
 */
class InternshipAssignmentMemberFactory extends Factory {
    /**
     * @return array<string, mixed>
     */
    public function definition(): array {
        return [
            'internship_assignment_id' => InternshipAssignment::factory(),
            'user_id' => User::factory()->internshipPic(),
            'member_role' => InternshipMemberRole::Mentor,
            'assigned_from' => now()->startOfMonth()->toDateString(),
            'assigned_until' => null,
            'is_active' => true,
            'assigned_by' => null,
            'notes' => null,
        ];
    }
}
