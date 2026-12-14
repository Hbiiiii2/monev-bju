<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\InternshipPartner;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InternshipPartner>
 */
class InternshipPartnerFactory extends Factory {
    /**
     * @return array<string, mixed>
     */
    public function definition(): array {
        return [
            'name' => fake()->company(),
            'address' => fake()->address(),
            'contact_email' => fake()->companyEmail(),
            'contact_phone' => fake()->phoneNumber(),
            'partner_pic_name' => fake()->name(),
            'is_active' => true,
        ];
    }
}
