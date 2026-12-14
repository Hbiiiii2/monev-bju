<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\ChairApprovalStatus;
use App\Models\ContributionActivity;
use App\Models\OrganizationPortfolioEvent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrganizationPortfolioEvent>
 */
class OrganizationPortfolioEventFactory extends Factory {
    /**
     * @return array<string, mixed>
     */
    public function definition(): array {
        return [
            'contribution_activity_id' => ContributionActivity::factory(),
            'event_name' => fake()->sentence(3),
            'event_at' => now()->subDays(fake()->numberBetween(1, 20)),
            'location' => 'Aula Kampus Utama',
            'event_role' => 'Koordinator Acara',
            'event_jobdesk' => fake()->sentence(8),
            'event_description' => fake()->paragraph(),
            'evidence_url' => fake()->url(),
            'chair_approval_status' => ChairApprovalStatus::Pending,
            'chair_decided_by' => null,
            'chair_decided_at' => null,
            'chair_notes' => null,
            'position' => 0,
        ];
    }
}
