<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\OrganizationType;
use App\Models\Campus;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

use function strtoupper;

/**
 * @extends Factory<Organization>
 */
class OrganizationFactory extends Factory {
    /**
     * @return array<string, mixed>
     */
    public function definition(): array {
        return [
            'campus_id' => Campus::factory(),
            'chair_user_id' => User::factory()->organizationChair(),
            'code' => 'ORG-' . strtoupper(fake()->unique()->lexify('????')),
            'name' => 'HIMA ' . fake()->company(),
            'type' => OrganizationType::Hima,
            'is_active' => true,
        ];
    }
}
