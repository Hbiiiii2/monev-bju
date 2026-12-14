<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Organization;
use App\Models\OrganizationAppointment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrganizationAppointment>
 */
class OrganizationAppointmentFactory extends Factory {
    /**
     * @return array<string, mixed>
     */
    public function definition(): array {
        return [
            'organization_id' => Organization::factory(),
            'user_id' => User::factory()->organizationChair(),
            'position_title' => 'Ketua Organisasi',
            'valid_from' => now()->startOfYear()->toDateString(),
            'valid_until' => now()->endOfYear()->toDateString(),
            'is_active' => true,
            'appointed_by' => null,
            'notes' => null,
        ];
    }
}
