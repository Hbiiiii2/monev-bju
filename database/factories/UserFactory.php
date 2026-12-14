<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory {
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'role' => UserRole::Student,
            'campus_id' => null,
            'is_active' => true,
            'dark_mode' => 'auto',
            'remember_token' => Str::random(10),
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ];
    }

    public function superAdmin(): static {
        return $this->state(['role' => UserRole::SuperAdmin]);
    }

    public function campusHead(): static {
        return $this->state(['role' => UserRole::CampusHead]);
    }

    public function scholarshipStaff(): static {
        return $this->state(['role' => UserRole::ScholarshipStaff]);
    }

    public function academicStaff(): static {
        return $this->state(['role' => UserRole::AcademicStaff]);
    }

    public function internshipPic(): static {
        return $this->state(['role' => UserRole::InternshipPic]);
    }

    public function organizationChair(): static {
        return $this->state(['role' => UserRole::OrganizationChair]);
    }

    public function student(): static {
        return $this->state(['role' => UserRole::Student]);
    }

    public function admin(): static {
        return $this->superAdmin();
    }

    public function inactive(): static {
        return $this->state(['is_active' => false]);
    }

    public function unverified(): static {
        return $this->state(fn (array $attributes): array => [
            'email_verified_at' => null,
        ]);
    }

    public function withTwoFactor(): static {
        return $this->state(fn (array $attributes): array => [
            'two_factor_secret' => encrypt('secret'),
            'two_factor_recovery_codes' => encrypt(json_encode(['recovery-code-1'])),
            'two_factor_confirmed_at' => now(),
        ]);
    }
}
