<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\AcademicRecordStatus;
use App\Models\AcademicPeriod;
use App\Models\AcademicRecord;
use App\Models\IntegrationSource;
use App\Models\Student;
use App\Models\SyncLog;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AcademicRecord>
 */
class AcademicRecordFactory extends Factory {
    /**
     * @return array<string, mixed>
     */
    public function definition(): array {
        return [
            'student_id' => Student::factory(),
            'academic_period_id' => AcademicPeriod::factory(),
            'integration_source_id' => IntegrationSource::factory(),
            'sync_log_id' => SyncLog::factory(),
            'ips' => fake()->randomFloat(2, 2.80, 4.00),
            'ipk' => fake()->randomFloat(2, 3.00, 4.00),
            'semester_credits' => 20,
            'total_credits' => 84,
            'academic_status' => AcademicRecordStatus::Active,
            'source_reference' => 'SIAKAD-' . fake()->numerify('#####'),
            'version' => 1,
            'is_current' => true,
            'synced_at' => now(),
        ];
    }
}
