<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\RecipientStatus;
use App\Models\ScholarshipRecipient;
use App\Models\ScholarshipStatusHistory;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ScholarshipStatusHistory>
 */
class ScholarshipStatusHistoryFactory extends Factory {
    /**
     * @return array<string, mixed>
     */
    public function definition(): array {
        return [
            'scholarship_recipient_id' => ScholarshipRecipient::factory(),
            'from_status' => RecipientStatus::Active,
            'to_status' => RecipientStatus::OnMonitoring,
            'reason' => 'Pembinaan semester berjalan.',
            'effective_date' => now()->toDateString(),
            'performance_summary_id' => null,
            'actor_id' => User::factory()->campusHead(),
        ];
    }
}
