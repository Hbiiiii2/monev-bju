<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\RecipientStatus;
use App\Models\Scholarship;
use App\Models\ScholarshipRecipient;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ScholarshipRecipient>
 */
class ScholarshipRecipientFactory extends Factory {
    /**
     * @return array<string, mixed>
     */
    public function definition(): array {
        return [
            'student_id' => Student::factory(),
            'scholarship_id' => Scholarship::factory(),
            'started_at' => now()->startOfYear(),
            'ended_at' => now()->addYears(2)->endOfYear(),
            'status' => RecipientStatus::Active,
            'notes' => null,
        ];
    }
}
