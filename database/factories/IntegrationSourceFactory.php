<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\IntegrationDriver;
use App\Models\IntegrationSource;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<IntegrationSource>
 */
class IntegrationSourceFactory extends Factory {
    /**
     * @return array<string, mixed>
     */
    public function definition(): array {
        return [
            'code' => fake()->unique()->bothify('SRC-###'),
            'name' => 'SIAKAD Import CSV',
            'driver' => IntegrationDriver::CsvImport,
            'config' => [],
            'is_active' => true,
            'last_synced_at' => now(),
        ];
    }
}
