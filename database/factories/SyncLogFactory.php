<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\SyncStatus;
use App\Models\AcademicPeriod;
use App\Models\IntegrationSource;
use App\Models\SyncLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SyncLog>
 */
class SyncLogFactory extends Factory {
    /**
     * @return array<string, mixed>
     */
    public function definition(): array {
        return [
            'integration_source_id' => IntegrationSource::factory(),
            'academic_period_id' => AcademicPeriod::factory(),
            'triggered_by' => User::factory()->campusHead(),
            'status' => SyncStatus::Success,
            'records_processed' => 10,
            'records_succeeded' => 10,
            'records_failed' => 0,
            'error_summary' => null,
            'details' => [],
            'started_at' => now()->subMinute(),
            'finished_at' => now(),
        ];
    }
}
