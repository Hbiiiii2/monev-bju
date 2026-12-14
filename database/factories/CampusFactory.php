<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Campus;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Campus>
 */
class CampusFactory extends Factory {
    /**
     * @return array<string, mixed>
     */
    public function definition(): array {
        return [
            'code' => fake()->unique()->bothify('KMP-###'),
            'name' => 'Kampus ' . fake()->city(),
            'address' => fake()->address(),
            'is_active' => true,
        ];
    }
}
