<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

use function ucfirst;

/**
 * @extends Factory<ActivityLog>
 */
class ActivityLogFactory extends Factory {
    /**
     * @return array<string, mixed>
     */
    public function definition(): array {
        $event = fake()->randomElement(['created', 'updated', 'contribution.reviewed', 'auth.login']);
        $subject = fake()->randomElement(['Student', 'ContributionActivity', 'InternshipLog', 'PerformanceSummary']);

        return [
            'user_id' => User::factory(),
            'campus_id' => null,
            'event' => $event,
            'subject_type' => $subject,
            'subject_id' => fake()->numberBetween(1, 100),
            'description' => ucfirst($event) . " $subject #" . fake()->numberBetween(1, 100),
            'metadata' => null,
            'created_at' => fake()->dateTimeBetween('-30 days'),
        ];
    }
}
