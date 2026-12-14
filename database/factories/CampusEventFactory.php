<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\CampusEventType;
use App\Models\CampusEvent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CampusEvent>
 */
class CampusEventFactory extends Factory {
    /**
     * @return array<string, mixed>
     */
    public function definition(): array {
        $startedAt = now()->addDays(fake()->numberBetween(3, 30))->setTime(9, 0);

        return [
            'campus_id' => null,
            'event_type' => fake()->randomElement([
                CampusEventType::Seminar,
                CampusEventType::Workshop,
                CampusEventType::Delegation,
            ]),
            'name' => fake()->sentence(4),
            'started_at' => $startedAt,
            'ended_at' => $startedAt->copy()->addHours(3),
            'location' => 'Auditorium Kampus',
            'organizer' => 'Bagian Kemahasiswaan',
            'description' => fake()->paragraph(),
            'is_active' => true,
            'created_by' => null,
        ];
    }
}
